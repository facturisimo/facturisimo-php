<?php

declare(strict_types=1);

namespace Facturisimo\Exception;

/**
 * 429: too many requests, or a limit of the invoice emails was reached ($errorCode email_limit_reached). See $retryAfter.
 */
final class RateLimitException extends ApiException {}
