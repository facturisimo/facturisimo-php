<?php

declare(strict_types=1);

namespace Facturisimo\Exception;

use RuntimeException;

/**
 * No answer: network error or timeout. The request may have reached Facturisimo, so an invoice may have been issued:
 * repeat it with the same idempotency key and the same data.
 */
final class TransportException extends RuntimeException implements FacturisimoException
{
    public function isRetryable(): bool
    {
        return true;
    }
}
