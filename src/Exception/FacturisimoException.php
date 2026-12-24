<?php

declare(strict_types=1);

namespace Facturisimo\Exception;

use Throwable;

/**
 * Every exception thrown by this library.
 */
interface FacturisimoException extends Throwable
{
    /**
     * True: the same request may succeed later (network, 409, 429, 5xx). Repeat it, e.g. from a queue, with the same
     * idempotency key and the same data. False: the request or the configuration must change first.
     */
    public function isRetryable(): bool;
}
