<?php

declare(strict_types=1);

namespace Facturisimo\Exception;

use RuntimeException;

/**
 * The webhook request is not from Facturisimo, is too old, or its body cannot be read: answer 400 and ignore it.
 */
final class InvalidWebhookException extends RuntimeException implements FacturisimoException
{
    public function isRetryable(): bool
    {
        return false;
    }
}
