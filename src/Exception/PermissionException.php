<?php

declare(strict_types=1);

namespace Facturisimo\Exception;

/**
 * 403: the token lacks the ability of the endpoint, or the company is archived.
 */
final class PermissionException extends ApiException {}
