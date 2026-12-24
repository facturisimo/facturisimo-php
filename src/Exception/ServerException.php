<?php

declare(strict_types=1);

namespace Facturisimo\Exception;

/**
 * 5xx: an error of the service, or the PDF cannot be generated right now ($errorCode pdf_unavailable).
 */
final class ServerException extends ApiException {}
