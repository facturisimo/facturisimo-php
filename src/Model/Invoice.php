<?php

declare(strict_types=1);

namespace Facturisimo\Model;

use DateTimeImmutable;
use Facturisimo\Internal\Data;

/**
 * An issued invoice. Amounts are decimal strings (`1563.00`), dates are `Y-m-d`.
 */
final class Invoice
{
    /**
     * @param  string  $id  The uuid used by every other call: keep it on the order.
     * @param  string  $fullNumber  `ACO-0042`
     * @param  string  $type  `standard` or `storno`.
     * @param  string|null  $originalInvoiceId  The reversed invoice (storno only).
     * @param  string  $paymentMethod  A PaymentMethod value.
     * @param  string  $efacturaStatus  An EfacturaStatus value.
     * @param  bool|null  $efacturaRequired  The answer given at issue; null = decided by Facturisimo.
     * @param  string  $paymentStatus  A PaymentStatus value.
     * @param  list<Payment>  $payments
     * @param  DateTimeImmutable|null  $issuerDownloadedAt  First download of the PDF.
     * @param  DateTimeImmutable|null  $customerDownloadedAt  First download of the PDF.
     * @param  list<InvoiceLine>  $lines
     * @param  list<VatBreakdown>  $vatBreakdown
     * @param  list<string>  $warnings  Only after create, update and storno: show them to the operator.
     * @param  array<array-key, mixed>  $raw  The object as sent by the API, with the fields this version does not know.
     */
    public function __construct(
        public readonly string $id,
        public readonly string $fullNumber,
        public readonly string $seriesCode,
        public readonly int $number,
        public readonly string $type,
        public readonly ?string $originalInvoiceId,
        public readonly string $issueDate,
        public readonly ?string $dueDate,
        public readonly string $currency,
        public readonly ?string $exchangeRate,
        public readonly ?string $exchangeRateDate,
        public readonly string $paymentMethod,
        public readonly string $language,
        public readonly ?string $notes,
        public readonly string $subtotal,
        public readonly string $vatTotal,
        public readonly string $total,
        public readonly string $efacturaStatus,
        public readonly ?bool $efacturaRequired,
        public readonly ?string $efacturaReason,
        public readonly int $efacturaSendDelay,
        public readonly DateTimeImmutable $efacturaSendAfter,
        public readonly string $paymentStatus,
        public readonly ?string $paidAt,
        public readonly array $payments,
        public readonly ?DateTimeImmutable $issuerDownloadedAt,
        public readonly ?DateTimeImmutable $customerDownloadedAt,
        public readonly ?string $externalUserId,
        public readonly ?string $externalReference,
        public readonly Customer $customer,
        public readonly array $lines,
        public readonly array $vatBreakdown,
        public readonly DateTimeImmutable $issuedAt,
        public readonly ?DateTimeImmutable $createdAt,
        public readonly ?DateTimeImmutable $updatedAt,
        public readonly array $warnings,
        public readonly array $raw,
    ) {}

    /**
     * @param  list<string>  $warnings
     *
     * @internal
     */
    public static function fromData(Data $data, array $warnings = []): self
    {
        return new self(
            $data->string('id'),
            $data->string('full_number'),
            $data->string('series_code'),
            $data->int('number'),
            $data->string('type'),
            $data->nullableString('original_invoice_id'),
            $data->string('issue_date'),
            $data->nullableString('due_date'),
            $data->string('currency'),
            $data->nullableString('exchange_rate'),
            $data->nullableString('exchange_rate_date'),
            $data->string('payment_method'),
            $data->string('language'),
            $data->nullableString('notes'),
            $data->string('subtotal'),
            $data->string('vat_total'),
            $data->string('total'),
            $data->string('efactura_status'),
            $data->nullableBool('efactura_required'),
            $data->nullableString('efactura_reason'),
            $data->int('efactura_send_delay'),
            $data->dateTime('efactura_send_after'),
            $data->string('payment_status'),
            $data->nullableString('paid_at'),
            array_map(Payment::fromData(...), $data->objects('payments')),
            $data->object('downloads')->nullableDateTime('issuer_downloaded_at'),
            $data->object('downloads')->nullableDateTime('customer_downloaded_at'),
            $data->nullableString('external_user_id'),
            $data->nullableString('external_reference'),
            Customer::fromData($data->object('customer')),
            array_map(InvoiceLine::fromData(...), $data->objects('lines')),
            array_map(VatBreakdown::fromData(...), $data->objects('vat_breakdown')),
            $data->dateTime('issued_at'),
            $data->nullableDateTime('created_at'),
            $data->nullableDateTime('updated_at'),
            $warnings,
            $data->values,
        );
    }
}
