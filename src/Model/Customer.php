<?php

declare(strict_types=1);

namespace Facturisimo\Model;

use Facturisimo\Internal\Data;

/**
 * The customer, as written on the invoice.
 */
final class Customer
{
    /**
     * @param  string  $type  `company` or `person`.
     * @param  string|null  $countyCode  ANAF code (`RO-PH`).
     * @param  array<array-key, mixed>  $raw  The object as sent by the API, with the fields this version does not know.
     */
    public function __construct(
        public readonly string $type,
        public readonly string $name,
        public readonly ?string $taxId,
        public readonly ?string $vatNumber,
        public readonly ?string $tradeRegisterNumber,
        public readonly string $countryCode,
        public readonly ?string $county,
        public readonly ?string $countyCode,
        public readonly ?string $city,
        public readonly ?string $street,
        public readonly ?string $postalCode,
        public readonly ?string $email,
        public readonly ?string $phone,
        public readonly array $raw,
    ) {}

    /**
     * @internal
     */
    public static function fromData(Data $data): self
    {
        return new self(
            $data->string('type'),
            $data->string('name'),
            $data->nullableString('tax_id'),
            $data->nullableString('vat_number'),
            $data->nullableString('trade_register_number'),
            $data->string('country_code'),
            $data->nullableString('county'),
            $data->nullableString('county_code'),
            $data->nullableString('city'),
            $data->nullableString('street'),
            $data->nullableString('postal_code'),
            $data->nullableString('email'),
            $data->nullableString('phone'),
            $data->values,
        );
    }
}
