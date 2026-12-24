<?php

declare(strict_types=1);

namespace Facturisimo\Model;

use Facturisimo\Internal\Data;

/**
 * The VAT of one category and rate.
 */
final class VatBreakdown
{
    /**
     * @param  array<array-key, mixed>  $raw  The object as sent by the API, with the fields this version does not know.
     */
    public function __construct(
        public readonly string $vatCategory,
        public readonly string $vatRate,
        public readonly string $taxableAmount,
        public readonly string $vatAmount,
        public readonly ?string $vatExemptionCode,
        public readonly ?string $vatExemptionReason,
        public readonly array $raw,
    ) {}

    /**
     * @internal
     */
    public static function fromData(Data $data): self
    {
        return new self(
            $data->string('vat_category'),
            $data->string('vat_rate'),
            $data->string('taxable_amount'),
            $data->string('vat_amount'),
            $data->nullableString('vat_exemption_code'),
            $data->nullableString('vat_exemption_reason'),
            $data->values,
        );
    }
}
