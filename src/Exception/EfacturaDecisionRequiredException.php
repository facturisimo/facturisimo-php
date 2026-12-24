<?php

declare(strict_types=1);

namespace Facturisimo\Exception;

/**
 * 422: the data does not show whether the invoice goes to eFactura. Nothing was issued: ask the operator and send the request
 * again with `efactura_required` true or false; the same idempotency key may be used.
 */
final class EfacturaDecisionRequiredException extends ValidationException {}
