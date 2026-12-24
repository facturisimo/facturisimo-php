<?php

declare(strict_types=1);

namespace Facturisimo\Exception;

use Psr\Http\Message\ResponseInterface;
use RuntimeException;

/**
 * The API refused the request. The message is in Romanian and may be shown to people; decide by class or $errorCode.
 */
class ApiException extends RuntimeException implements FacturisimoException
{
    /**
     * @param  int  $statusCode  The HTTP status.
     * @param  string|null  $errorCode  The stable code of the error (constants of ErrorCode); null when the answer did not
     *                                  come from the API itself (a proxy, a maintenance page).
     * @param  array<string, list<string>>  $errors  Field (`customer.name`, `lines.0.quantity`) => messages.
     * @param  int|null  $retryAfter  Seconds to wait, when the API says so.
     */
    final public function __construct(
        string $message,
        public readonly int $statusCode,
        public readonly ?string $errorCode = null,
        public readonly array $errors = [],
        public readonly ?int $retryAfter = null,
    ) {
        parent::__construct($message, $statusCode);
    }

    public static function fromResponse(ResponseInterface $response): self
    {
        $status = $response->getStatusCode();
        $body = json_decode((string) $response->getBody(), true);
        $body = is_array($body) ? $body : [];

        $message = $body['message'] ?? null;
        $code = $body['code'] ?? null;
        $code = is_string($code) ? $code : null;
        $retryAfter = $response->getHeaderLine('Retry-After');

        $class = match (true) {
            $code === ErrorCode::TOTAL_MISMATCH => TotalMismatchException::class,
            $code === ErrorCode::EFACTURA_DECISION_REQUIRED => EfacturaDecisionRequiredException::class,
            $code === ErrorCode::VALIDATION_FAILED => ValidationException::class,
            $status === 401 => AuthenticationException::class,
            $status === 403 => PermissionException::class,
            $status === 404 => NotFoundException::class,
            $status === 409 => ConflictException::class,
            $status === 422 => BusinessRuleException::class,
            $status === 429 => RateLimitException::class,
            $status >= 500 => ServerException::class,
            default => self::class,
        };

        return new $class(
            is_string($message) && $message !== '' ? $message : "Facturisimo answered with HTTP {$status}.",
            $status,
            $code,
            self::fieldErrors($body['errors'] ?? null),
            ctype_digit($retryAfter) ? (int) $retryAfter : null,
        );
    }

    public function isRetryable(): bool
    {
        return $this->statusCode === 409 || $this->statusCode === 429 || $this->statusCode >= 500;
    }

    /**
     * @return array<string, list<string>>
     */
    private static function fieldErrors(mixed $errors): array
    {
        $result = [];

        foreach (is_array($errors) ? $errors : [] as $field => $messages) {
            $result[(string) $field] = array_values(array_filter(is_array($messages) ? $messages : [$messages], is_string(...)));
        }

        return $result;
    }
}
