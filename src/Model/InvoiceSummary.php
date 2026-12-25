<?php

declare(strict_types=1);

namespace Facturisimo\Model;

use DateTimeImmutable;
use Facturisimo\Internal\Data;

/**
 * The main fields of an issued invoice, as lists return them. The whole invoice: Invoices::get(), listFull() or allFull().
 * Amounts are decimal strings (`1563.00`), dates are `Y-m-d`.
 */
final class InvoiceSummary
{
    /**
     * @param  string  $id  The uuid used by every other call.
     * @param  string  $fullNumber  `ACO-0042`
     * @param  string  $type  `standard` or `storno`.
     * @param  string|null  $originalInvoiceId  The reversed invoice (storno only).
     * @param  string  $efacturaStatus  An EfacturaStatus value.
     * @param  string  $paymentStatus  A PaymentStatus value.
     * @param  DateTimeImmutable|null  $issuerDownloadedAt  First download of the PDF.
     * @param  DateTimeImmutable|null  $customerDownloadedAt  First download of the PDF.
     * @param  string|null  $customerTaxId  Always null for a person.
     * @param  array<array-key, mixed>  $raw  The object as sent by the API, with the fields this version does not know.
     */
    public function __construct(
        public readonly string $id,
        public readonly string $fullNumber,
        public readonly string $type,
        public readonly ?string $originalInvoiceId,
        public readonly string $issueDate,
        public readonly ?string $dueDate,
        public readonly string $currency,
        public readonly string $subtotal,
        public readonly string $vatTotal,
        public readonly string $total,
        public readonly string $efacturaStatus,
        public readonly string $paymentStatus,
        public readonly ?DateTimeImmutable $issuerDownloadedAt,
        public readonly ?DateTimeImmutable $customerDownloadedAt,
        public readonly ?string $externalUserId,
        public readonly ?string $externalReference,
        public readonly string $customerName,
        public readonly ?string $customerTaxId,
        public readonly ?DateTimeImmutable $updatedAt,
        public readonly array $raw,
    ) {}

    /**
     * @internal
     */
    public static function fromData(Data $data): self
    {
        return new self(
            $data->string('id'),
            $data->string('full_number'),
            $data->string('type'),
            $data->nullableString('original_invoice_id'),
            $data->string('issue_date'),
            $data->nullableString('due_date'),
            $data->string('currency'),
            $data->string('subtotal'),
            $data->string('vat_total'),
            $data->string('total'),
            $data->string('efactura_status'),
            $data->string('payment_status'),
            $data->object('downloads')->nullableDateTime('issuer_downloaded_at'),
            $data->object('downloads')->nullableDateTime('customer_downloaded_at'),
            $data->nullableString('external_user_id'),
            $data->nullableString('external_reference'),
            $data->object('customer')->string('name'),
            $data->object('customer')->nullableString('tax_id'),
            $data->nullableDateTime('updated_at'),
            $data->values,
        );
    }
}
