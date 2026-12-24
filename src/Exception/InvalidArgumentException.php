<?php

declare(strict_types=1);

namespace Facturisimo\Exception;

/**
 * The call is wrong; no request was sent.
 */
final class InvalidArgumentException extends \InvalidArgumentException implements FacturisimoException
{
    public function isRetryable(): bool
    {
        return false;
    }
}
