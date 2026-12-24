<?php

declare(strict_types=1);

namespace Facturisimo\Model;

use DateTimeImmutable;
use Facturisimo\Internal\Data;

/**
 * A payment recorded on an invoice.
 */
final class Payment
{
    /**
     * @param  string  $paidAt  `Y-m-d`.
     * @param  string  $method  A PaymentMethod value.
     * @param  string  $source  `ui` or `api`.
     * @param  array<array-key, mixed>  $raw  The object as sent by the API, with the fields this version does not know.
     */
    public function __construct(
        public readonly string $id,
        public readonly string $amount,
        public readonly string $paidAt,
        public readonly string $method,
        public readonly ?string $reference,
        public readonly ?string $notes,
        public readonly string $source,
        public readonly ?string $apiClientId,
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
            $data->string('amount'),
            $data->string('paid_at'),
            $data->string('method'),
            $data->nullableString('reference'),
            $data->nullableString('notes'),
            $data->string('source'),
            $data->nullableString('api_client_id'),
            $data->nullableDateTime('created_at'),
            $data->values,
        );
    }
}
