<?php

declare(strict_types=1);

namespace Facturisimo\Exception;

/**
 * 422: `expected_total` differs from the total computed by Facturisimo. Nothing was issued.
 */
final class TotalMismatchException extends ValidationException {}
