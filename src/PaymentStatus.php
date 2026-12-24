<?php

declare(strict_types=1);

namespace Facturisimo;

/**
 * The values of Invoice::$paymentStatus. New values may appear in the API at any time.
 */
final class PaymentStatus
{
    public const UNPAID = 'unpaid';

    public const PARTIALLY_PAID = 'partially_paid';

    public const PAID = 'paid';

    /** Storno invoices and totals of 0 or less. */
    public const NOT_APPLICABLE = 'not_applicable';
}
