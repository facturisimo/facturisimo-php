<?php

declare(strict_types=1);

namespace Facturisimo\Tests\Support;

use Psr\Http\Client\ClientExceptionInterface;
use RuntimeException;

final class NetworkError extends RuntimeException implements ClientExceptionInterface {}
