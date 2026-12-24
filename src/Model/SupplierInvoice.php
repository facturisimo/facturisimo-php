<?php

declare(strict_types=1);

namespace Facturisimo\Model;

use DateTimeImmutable;
use Facturisimo\Internal\Data;

/**
 * An invoice received from a supplier through eFactura (SPV).
 */
final class SupplierInvoice
{
    /**
     * @param  string|null  $typeCode  UNCL1001: `380` invoice, `381` credit note, …
     * @param  string  $readStatus  `read` or `incompatible`.
     * @param  array<array-key, mixed>  $raw  The object as sent by the API, with the fields this version does not know.
     */
    public function __construct(
        public readonly string $id,
        public readonly ?string $supplierName,
        public readonly ?string $supplierTaxId,
        public readonly ?string $supplierCity,
        public readonly ?string $number,
        public readonly ?string $typeCode,
        public readonly ?string $issueDate,
        public readonly ?string $dueDate,
        public readonly ?string $currency,
        public readonly ?string $payableAmount,
        public readonly string $readStatus,
        public readonly bool $possibleDuplicate,
        public readonly ?DateTimeImmutable $spvRegisteredAt,
        public readonly ?DateTimeImmutable $receivedAt,
        public readonly string $anafDownloadId,
        public readonly ?string $anafUploadIndex,
        public readonly ?DateTimeImmutable $firstExportedAt,
        public readonly array $raw,
    ) {}

    /**
     * @internal
     */
    public static function fromData(Data $data): self
    {
        return new self(
            $data->string('id'),
            $data->object('supplier')->nullableString('name'),
            $data->object('supplier')->nullableString('tax_id'),
            $data->object('supplier')->nullableString('city'),
            $data->nullableString('number'),
            $data->nullableString('type_code'),
            $data->nullableString('issue_date'),
            $data->nullableString('due_date'),
            $data->nullableString('currency'),
            $data->nullableString('payable_amount'),
            $data->string('read_status'),
            $data->bool('possible_duplicate'),
            $data->nullableDateTime('spv_registered_at'),
            $data->nullableDateTime('received_at'),
            $data->string('anaf_download_id'),
            $data->nullableString('anaf_upload_index'),
            $data->nullableDateTime('first_exported_at'),
            $data->values,
        );
    }
}
