<?php

declare(strict_types=1);

namespace Facturisimo\Exception;

/**
 * 401: missing, wrong, expired or revoked token, or a deactivated API client.
 */
final class AuthenticationException extends ApiException {}
