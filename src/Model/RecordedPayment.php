<?php

declare(strict_types=1);

namespace Facturisimo\Model;

use Facturisimo\Internal\Data;

/**
 * A payment just recorded and what it changed on its invoice.
 */
final class RecordedPayment
{
    /**
     * @param  string  $invoicePaymentStatus  A PaymentStatus value.
     * @param  string|null  $invoicePaidAt  `Y-m-d`, once the invoice is paid.
     */
    public function __construct(
        public readonly Payment $payment,
        public readonly string $invoiceId,
        public readonly string $invoicePaymentStatus,
        public readonly ?string $invoicePaidAt,
    ) {}

    /**
     * @internal
     */
    public static function fromData(Data $data): self
    {
        $invoice = $data->object('invoice');

        return new self(
            Payment::fromData($data->object('data')),
            $invoice->string('id'),
            $invoice->string('payment_status'),
            $invoice->nullableString('paid_at'),
        );
    }
}
