<?php

declare(strict_types=1);

namespace Facturisimo\Http;

use Facturisimo\Exception\ApiException;
use Facturisimo\Exception\InvalidArgumentException;
use Facturisimo\Exception\TransportException;
use Facturisimo\Facturisimo;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Psr7\HttpFactory;
use JsonException;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use SensitiveParameter;
use SensitiveParameterValue;

/**
 * Sends the requests: authentication, JSON, retries, errors as exceptions.
 *
 * Retried on network errors, 409, 429 and 5xx: GET, and POST with an Idempotency-Key (always the same key and the same
 * body). The other requests are retried only on 429, when the API did not run them.
 *
 * @internal
 */
final class Transport
{
    private const TIMEOUT = 30;

    private const CONNECT_TIMEOUT = 10;

    private const FIRST_RETRY_DELAY = 0.5;

    /** Hidden from var_dump() and stack traces. */
    private readonly SensitiveParameterValue $token;

    private readonly string $baseUrl;

    private readonly ClientInterface $httpClient;

    private readonly RequestFactoryInterface $requestFactory;

    private readonly StreamFactoryInterface $streamFactory;

    public function __construct(
        #[SensitiveParameter]
        string $token,
        string $baseUrl,
        private readonly int $maxRetries,
        private readonly float $maxRetryDelay,
        ?ClientInterface $httpClient,
        ?RequestFactoryInterface $requestFactory,
        ?StreamFactoryInterface $streamFactory,
    ) {
        if (preg_match('/^[\x21-\x7E]+$/D', $token) !== 1) {
            throw new InvalidArgumentException('The API token is empty or contains invalid characters.');
        }

        $this->token = new SensitiveParameterValue($token);
        $this->baseUrl = self::checkedBaseUrl($baseUrl);
        $this->httpClient = $httpClient ?? self::defaultHttpClient();
        $this->requestFactory = $requestFactory ?? self::defaultFactory();
        $this->streamFactory = $streamFactory ?? self::defaultFactory();
    }

    /**
     * @param  array<string, string|int|bool|null>  $query  Null values are left out.
     */
    public function get(string $path, array $query = [], string $accept = 'application/json'): ResponseInterface
    {
        $query = array_filter($query, static fn (string|int|bool|null $value): bool => $value !== null);
        $uri = $query === [] ? $path : $path.'?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986);

        return $this->send('GET', $uri, accept: $accept, repeatable: true);
    }

    /**
     * @param  array<array-key, mixed>|null  $body
     * @param  string|null  $idempotencyKey  Null only for the endpoints that do not take one.
     */
    public function post(string $path, ?array $body, #[SensitiveParameter] ?string $idempotencyKey): ResponseInterface
    {
        // Visible ASCII, 1–255 characters: the rule of the API.
        if ($idempotencyKey !== null && preg_match('/^[\x21-\x7E]{1,255}$/D', $idempotencyKey) !== 1) {
            throw new InvalidArgumentException('The idempotency key must have 1 to 255 visible ASCII characters, without spaces.');
        }

        return $this->send('POST', $path, $body, $idempotencyKey, repeatable: $idempotencyKey !== null);
    }

    /**
     * @param  array<array-key, mixed>  $body
     */
    public function patch(string $path, array $body): ResponseInterface
    {
        return $this->send('PATCH', $path, $body);
    }

    public function delete(string $path): ResponseInterface
    {
        return $this->send('DELETE', $path);
    }

    /**
     * @param  array<array-key, mixed>|null  $body
     */
    private function send(
        string $method,
        string $path,
        ?array $body = null,
        ?string $idempotencyKey = null,
        string $accept = 'application/json',
        bool $repeatable = false,
    ): ResponseInterface {
        $json = $body === null ? null : self::encode($body);

        for ($attempt = 0; ; $attempt++) {
            try {
                $response = $this->attempt($method, $path, $json, $idempotencyKey, $accept);

                if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
                    return $response;
                }

                $exception = ApiException::fromResponse($response);
                $retry = $exception->isRetryable() && ($repeatable || $exception->statusCode === 429);
                $retryAfter = $exception->retryAfter;
            } catch (ClientExceptionInterface $clientException) {
                // Without the previous exception: it holds the request, so the token would show in a dump or an error report.
                $exception = new TransportException('The request to Facturisimo failed: '.$clientException->getMessage());
                $retry = $repeatable;
                $retryAfter = null;
            }

            $delay = $retryAfter ?? self::FIRST_RETRY_DELAY * 2 ** $attempt;

            if (! $retry || $attempt >= $this->maxRetries || $delay > $this->maxRetryDelay) {
                throw $exception;
            }

            // Up to 25% more, so that parallel workers do not come back at the same moment.
            usleep((int) ($delay * 1_000_000 * (1 + random_int(0, 250) / 1000)));
        }
    }

    private function attempt(string $method, string $path, ?string $json, ?string $idempotencyKey, string $accept): ResponseInterface
    {
        $request = $this->requestFactory->createRequest($method, $this->baseUrl.$path)
            ->withHeader('Authorization', 'Bearer '.$this->token->getValue())
            ->withHeader('Accept', $accept)
            ->withHeader('User-Agent', 'facturisimo-php/'.Facturisimo::VERSION.' PHP/'.PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION);

        if ($json !== null) {
            $request = $request->withHeader('Content-Type', 'application/json')->withBody($this->streamFactory->createStream($json));
        }

        if ($idempotencyKey !== null) {
            $request = $request->withHeader('Idempotency-Key', $idempotencyKey);
        }

        return $this->httpClient->sendRequest($request);
    }

    /**
     * @param  array<array-key, mixed>  $body
     */
    private static function encode(array $body): string
    {
        self::refuseFloats($body);

        try {
            return json_encode($body === [] ? (object) [] : $body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (JsonException $exception) {
            throw new InvalidArgumentException('The data cannot be encoded as JSON: '.$exception->getMessage(), 0, $exception);
        }
    }

    /**
     * An amount computed with floats may arrive as 0.30000000000000004.
     *
     * @param  array<array-key, mixed>  $data
     */
    private static function refuseFloats(array $data, string $prefix = ''): void
    {
        foreach ($data as $key => $value) {
            if (is_float($value)) {
                throw new InvalidArgumentException("[{$prefix}{$key}] is a float: send amounts and quantities as strings, e.g. '49.90'.");
            }

            if (is_array($value)) {
                self::refuseFloats($value, $prefix.$key.'.');
            }
        }
    }

    private static function checkedBaseUrl(string $baseUrl): string
    {
        $scheme = parse_url($baseUrl, PHP_URL_SCHEME);
        $host = parse_url($baseUrl, PHP_URL_HOST);

        // The token must not travel unencrypted.
        if (! is_string($host) || ($scheme !== 'https' && ! ($scheme === 'http' && in_array($host, ['localhost', '127.0.0.1'], true)))) {
            throw new InvalidArgumentException('The base URL must be an https:// address, e.g. '.Facturisimo::BASE_URL.'.');
        }

        return rtrim($baseUrl, '/');
    }

    private static function defaultHttpClient(): ClientInterface
    {
        if (! class_exists(GuzzleClient::class)) {
            throw new InvalidArgumentException('No HTTP client: run "composer require guzzlehttp/guzzle" or pass a PSR-18 client as $httpClient.');
        }

        return new GuzzleClient(['timeout' => self::TIMEOUT, 'connect_timeout' => self::CONNECT_TIMEOUT]);
    }

    private static function defaultFactory(): HttpFactory
    {
        if (! class_exists(HttpFactory::class)) {
            throw new InvalidArgumentException('No PSR-17 factory: run "composer require guzzlehttp/psr7" or pass $requestFactory and $streamFactory.');
        }

        return new HttpFactory;
    }
}
