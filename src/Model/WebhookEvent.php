<?php

declare(strict_types=1);

namespace Facturisimo\Model;

use DateTimeImmutable;
use Facturisimo\Internal\Data;

/**
 * A verified webhook event. The properties that do not belong to its type are null or empty.
 */
final class WebhookEvent
{
    /**
     * @param  string  $id  The same at every attempt: process an id once.
     * @param  string  $type  A WebhookEventType value, or one newer than this version.
     * @param  Invoice|null  $invoice  As it was at the moment of the event (`invoice.*`).
     * @param  Invoice|null  $stornoInvoice  `invoice.stornoed`.
     * @param  bool|null  $partial  `invoice.stornoed`: only a part was reversed.
     * @param  SupplierInvoice|null  $supplierInvoice  `supplier_invoice.received`.
     * @param  string|null  $previousStatus  `invoice.efactura_status_changed`, `invoice.payment_status_changed`.
     * @param  string|null  $status  The new status of the same events.
     * @param  list<string>  $errors  Why eFactura refused the invoice or the sending failed.
     * @param  list<string>  $changedFields  `invoice.updated`.
     * @param  array<array-key, mixed>  $data  The `data` of the payload, as sent.
     */
    public function __construct(
        public readonly string $id,
        public readonly string $type,
        public readonly DateTimeImmutable $createdAt,
        public readonly ?Invoice $invoice,
        public readonly ?Invoice $stornoInvoice,
        public readonly ?bool $partial,
        public readonly ?SupplierInvoice $supplierInvoice,
        public readonly ?string $previousStatus,
        public readonly ?string $status,
        public readonly array $errors,
        public readonly array $changedFields,
        public readonly array $data,
    ) {}

    /**
     * @internal
     */
    public static function fromData(Data $event): self
    {
        $data = $event->object('data');

        return new self(
            $event->string('id'),
            $event->string('type'),
            $event->dateTime('created_at'),
            $data->has('invoice') ? Invoice::fromData($data->object('invoice')) : null,
            $data->has('storno_invoice') ? Invoice::fromData($data->object('storno_invoice')) : null,
            $data->nullableBool('partial'),
            $data->has('supplier_invoice') ? SupplierInvoice::fromData($data->object('supplier_invoice')) : null,
            $data->nullableString('previous_status'),
            $data->nullableString('status'),
            $data->strings('errors'),
            $data->strings('changed_fields'),
            $data->values,
        );
    }
}
