<?php

declare(strict_types=1);

namespace Facturisimo\Exception;

/**
 * 409: the idempotency key was used for another request, or the first request with it is still running.
 */
final class ConflictException extends ApiException {}
