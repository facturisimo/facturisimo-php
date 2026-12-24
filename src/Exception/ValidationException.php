<?php

declare(strict_types=1);

namespace Facturisimo\Exception;

/**
 * 422: invalid fields, listed in $errors.
 */
class ValidationException extends ApiException {}
