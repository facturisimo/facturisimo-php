<?php

declare(strict_types=1);

namespace Facturisimo\Model;

use Facturisimo\Internal\Data;

/**
 * A line of an invoice.
 */
final class InvoiceLine
{
    /**
     * @param  string  $id  The `line_id` of a partial storno. Changes when the lines are edited.
     * @param  array<array-key, mixed>  $raw  The object as sent by the API, with the fields this version does not know.
     */
    public function __construct(
        public readonly string $id,
        public readonly int $position,
        public readonly ?string $code,
        public readonly string $name,
        public readonly ?string $description,
        public readonly string $unitCode,
        public readonly string $quantity,
        public readonly string $unitPrice,
        public readonly string $lineNet,
        public readonly string $vatCategory,
        public readonly string $vatRate,
        public readonly ?string $vatExemptionCode,
        public readonly ?string $vatExemptionReason,
        public readonly string $vatAmount,
        public readonly string $lineTotal,
        public readonly array $raw,
    ) {}

    /**
     * @internal
     */
    public static function fromData(Data $data): self
    {
        return new self(
            $data->string('id'),
            $data->int('position'),
            $data->nullableString('code'),
            $data->string('name'),
            $data->nullableString('description'),
            $data->string('unit_code'),
            $data->string('quantity'),
            $data->string('unit_price'),
            $data->string('line_net'),
            $data->string('vat_category'),
            $data->string('vat_rate'),
            $data->nullableString('vat_exemption_code'),
            $data->nullableString('vat_exemption_reason'),
            $data->string('vat_amount'),
            $data->string('line_total'),
            $data->values,
        );
    }
}
