<?php

declare(strict_types=1);

namespace Facturisimo\Model;

use DateTimeImmutable;
use Facturisimo\Internal\Data;

/**
 * A sending of the invoice by email; the mail leaves shortly after.
 */
final class InvoiceEmail
{
    /**
     * @param  list<string>  $to
     * @param  list<string>  $cc
     * @param  array<array-key, mixed>  $raw  The object as sent by the API, with the fields this version does not know.
     */
    public function __construct(
        public readonly string $id,
        public readonly string $invoiceId,
        public readonly array $to,
        public readonly array $cc,
        public readonly string $locale,
        public readonly string $status,
        public readonly ?DateTimeImmutable $createdAt,
        public readonly array $raw,
    ) {}

    /**
     * @internal
     */
    public static function fromData(Data $data): self
    {
        return new self(
            $data->string('id'),
            $data->string('invoice_id'),
            $data->strings('to'),
            $data->strings('cc'),
            $data->string('locale'),
            $data->string('status'),
            $data->nullableDateTime('created_at'),
            $data->values,
        );
    }
}
