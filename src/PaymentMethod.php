<?php

declare(strict_types=1);

namespace Facturisimo;

/**
 * The values of `payment_method` (invoices) and `method` (payments).
 */
final class PaymentMethod
{
    public const BANK_TRANSFER = 'bank_transfer';

    /** The invoice is paid when issued. */
    public const CARD = 'card';

    public const CASH = 'cash';

    public const OTHER = 'other';
}
