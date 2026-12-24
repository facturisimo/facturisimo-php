<?php

declare(strict_types=1);

namespace Facturisimo\Exception;

use RuntimeException;

/**
 * A successful answer that this version of the library cannot read.
 */
final class UnexpectedResponseException extends RuntimeException implements FacturisimoException
{
    public function isRetryable(): bool
    {
        return false;
    }
}
