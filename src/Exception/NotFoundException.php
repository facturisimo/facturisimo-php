<?php

declare(strict_types=1);

namespace Facturisimo\Exception;

/**
 * 404: no such object in the company of the token (or in the series the token may use).
 */
final class NotFoundException extends ApiException {}
