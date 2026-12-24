<?php

declare(strict_types=1);

namespace Facturisimo\Tests;

use Facturisimo\Exception\ApiException;
use Facturisimo\Exception\AuthenticationException;
use Facturisimo\Exception\BusinessRuleException;
use Facturisimo\Exception\ConflictException;
use Facturisimo\Exception\EfacturaDecisionRequiredException;
use Facturisimo\Exception\ErrorCode;
use Facturisimo\Exception\NotFoundException;
use Facturisimo\Exception\PermissionException;
use Facturisimo\Exception\RateLimitException;
use Facturisimo\Exception\ServerException;
use Facturisimo\Exception\TotalMismatchException;
use Facturisimo\Exception\TransportException;
use Facturisimo\Exception\ValidationException;
use Facturisimo\Facturisimo;
use Facturisimo\Tests\Support\Contract;
use Facturisimo\Tests\Support\FakeHttpClient;
use Facturisimo\Tests\Support\NetworkError;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final class ErrorsAndRetriesTest extends TestCase
{
    /**
     * @param  class-string<ApiException>  $class
     */
    #[DataProvider('errors')]
    public function test_errors_become_exceptions(int $status, ?string $code, string $class, bool $retryable): void
    {
        try {
            $this->api(new FakeHttpClient(FakeHttpClient::error($status, $code)), 0)->invoices->get(Contract::INVOICE_ID);
            self::fail('No exception.');
        } catch (ApiException $exception) {
            self::assertSame($class, $exception::class);
            self::assertSame([$status, $code, 'Mesaj'], [$exception->statusCode, $exception->errorCode, $exception->getMessage()]);
            self::assertSame($retryable, $exception->isRetryable());
        }
    }

    /**
     * @return iterable<string, array{int, string|null, class-string<ApiException>, bool}>
     */
    public static function errors(): iterable
    {
        yield '400' => [400, ErrorCode::IDEMPOTENCY_KEY_REQUIRED, ApiException::class, false];
        yield '401' => [401, ErrorCode::UNAUTHENTICATED, AuthenticationException::class, false];
        yield '403' => [403, ErrorCode::FORBIDDEN, PermissionException::class, false];
        yield '404' => [404, ErrorCode::NOT_FOUND, NotFoundException::class, false];
        yield '409' => [409, ErrorCode::IDEMPOTENCY_CONFLICT, ConflictException::class, true];
        yield 'validation' => [422, ErrorCode::VALIDATION_FAILED, ValidationException::class, false];
        yield 'total' => [422, ErrorCode::TOTAL_MISMATCH, TotalMismatchException::class, false];
        yield 'eFactura question' => [422, ErrorCode::EFACTURA_DECISION_REQUIRED, EfacturaDecisionRequiredException::class, false];
        yield 'business rule' => [422, ErrorCode::INVOICE_NOT_EDITABLE, BusinessRuleException::class, false];
        yield 'unknown 422' => [422, 'something_new', BusinessRuleException::class, false];
        yield '429' => [429, ErrorCode::EMAIL_LIMIT_REACHED, RateLimitException::class, true];
        yield '503' => [503, ErrorCode::PDF_UNAVAILABLE, ServerException::class, true];
    }

    public function test_the_field_errors_are_available(): void
    {
        $answer = FakeHttpClient::json(['message' => 'M', 'code' => 'validation_failed', 'errors' => ['customer.name' => ['Lipsă']]], 422);

        try {
            $this->api(new FakeHttpClient($answer))->invoices->get(Contract::INVOICE_ID);
            self::fail('No exception.');
        } catch (ValidationException $exception) {
            self::assertSame(['customer.name' => ['Lipsă']], $exception->errors);
        }
    }

    public function test_an_answer_that_is_not_json_is_still_an_api_exception(): void
    {
        try {
            $this->api(new FakeHttpClient(new Response(502, [], '<html>Bad gateway</html>')), 0)->invoices->get(Contract::INVOICE_ID);
            self::fail('No exception.');
        } catch (ServerException $exception) {
            self::assertNull($exception->errorCode);
            self::assertStringContainsString('502', $exception->getMessage());
        }
    }

    public function test_a_timeout_is_retried_with_the_same_key_and_body(): void
    {
        $http = new FakeHttpClient(new NetworkError('timeout'), FakeHttpClient::json(Contract::json('responses/invoice-storno.json'), 201));

        $this->api($http)->invoices->storno(Contract::INVOICE_ID, 'storno-1', ['notes' => 'Anulată']);

        self::assertCount(2, $http->requests);
        self::assertSame('storno-1', $http->requests[1]->getHeaderLine('Idempotency-Key'));
        self::assertSame('{"notes":"Anulată"}', (string) $http->requests[1]->getBody());
        self::assertSame((string) $http->requests[0]->getBody(), (string) $http->requests[1]->getBody());
    }

    /**
     * @param  callable(Facturisimo): mixed  $call
     */
    #[DataProvider('retries')]
    public function test_only_safe_requests_are_retried(callable $call, ResponseInterface|ClientExceptionInterface $answer, int $expectedRequests): void
    {
        $http = new FakeHttpClient($answer, $answer, $answer);

        try {
            $call($this->api($http, 1));
            self::fail('No exception.');
        } catch (ApiException|TransportException) {
            self::assertCount($expectedRequests, $http->requests);
        }
    }

    /**
     * @return iterable<string, array{callable(Facturisimo): mixed, ResponseInterface|ClientExceptionInterface, int}>
     */
    public static function retries(): iterable
    {
        $get = static fn (Facturisimo $api) => $api->invoices->get(Contract::INVOICE_ID);
        $storno = static fn (Facturisimo $api) => $api->invoices->storno(Contract::INVOICE_ID, 'storno-1');
        $update = static fn (Facturisimo $api) => $api->invoices->update(Contract::INVOICE_ID, ['notes' => 'x']);
        $delete = static fn (Facturisimo $api) => $api->payments->delete(Contract::INVOICE_ID, Contract::PAYMENT_ID);
        $sendNow = static fn (Facturisimo $api) => $api->invoices->sendToEfacturaNow(Contract::INVOICE_ID);
        $now = ['Retry-After' => '0'];

        yield 'get, 500' => [$get, FakeHttpClient::error(500, 'server_error', $now), 2];
        yield 'storno, 409' => [$storno, FakeHttpClient::error(409, 'idempotency_conflict', $now), 2];
        yield 'storno, 422' => [$storno, FakeHttpClient::error(422, 'invoice_rule_violation', $now), 1];
        yield 'update, network' => [$update, new NetworkError, 1];
        yield 'update, 500' => [$update, FakeHttpClient::error(500, 'server_error', $now), 1];
        yield 'update, 429' => [$update, FakeHttpClient::error(429, 'too_many_requests', $now), 2];
        yield 'delete, network' => [$delete, new NetworkError, 1];
        yield 'send now, 500' => [$sendNow, FakeHttpClient::error(500, 'server_error', $now), 1];
    }

    public function test_the_token_is_not_in_the_exception_of_a_network_error(): void
    {
        $guzzle = new Client(['handler' => new MockHandler([static fn (RequestInterface $request): ConnectException => new ConnectException('Down.', $request)])]);

        try {
            (new Facturisimo('fct_hidden', maxRetries: 0, httpClient: $guzzle))->invoices->get(Contract::INVOICE_ID);
            self::fail('No exception.');
        } catch (TransportException $exception) {
            self::assertStringContainsString('Down.', $exception->getMessage());
            self::assertStringNotContainsString('fct_hidden', print_r($exception, true));
        }
    }

    public function test_a_long_retry_after_is_left_to_the_caller(): void
    {
        $http = new FakeHttpClient(FakeHttpClient::error(429, 'too_many_requests', ['Retry-After' => '45']));

        try {
            $this->api($http)->invoices->get(Contract::INVOICE_ID);
            self::fail('No exception.');
        } catch (RateLimitException $exception) {
            self::assertSame(45, $exception->retryAfter);
            self::assertCount(1, $http->requests);
        }
    }

    private function api(FakeHttpClient $http, int $maxRetries = 2): Facturisimo
    {
        return new Facturisimo('fct_secret', maxRetries: $maxRetries, httpClient: $http);
    }
}
