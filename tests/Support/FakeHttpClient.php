<?php

declare(strict_types=1);

namespace Facturisimo\Tests\Support;

use GuzzleHttp\Psr7\Response;
use LogicException;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Answers with the queued responses, in order, and keeps the requests.
 */
final class FakeHttpClient implements ClientInterface
{
    /** @var list<RequestInterface> */
    public array $requests = [];

    /** @var list<ResponseInterface|ClientExceptionInterface> */
    private array $answers;

    public function __construct(ResponseInterface|ClientExceptionInterface ...$answers)
    {
        $this->answers = array_values($answers);
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->requests[] = $request;
        $answer = array_shift($this->answers) ?? throw new LogicException('Unexpected request: '.$request->getMethod().' '.$request->getUri());

        return $answer instanceof ResponseInterface ? $answer : throw $answer;
    }

    /**
     * @param  array<string, string>  $headers
     */
    public static function json(mixed $body, int $status = 200, array $headers = []): Response
    {
        return new Response($status, $headers + ['Content-Type' => 'application/json'], json_encode($body, JSON_THROW_ON_ERROR));
    }

    /**
     * @param  array<string, string>  $headers
     */
    public static function error(int $status, ?string $code, array $headers = []): Response
    {
        return self::json(['message' => 'Mesaj', 'code' => $code], $status, $headers);
    }
}
