<?php

declare(strict_types=1);

namespace Facturisimo\Resource;

use Facturisimo\Http\Transport;
use Facturisimo\Internal\Data;
use Facturisimo\Internal\Uuid;
use Facturisimo\Model\Invoice;
use Facturisimo\Model\Payment;
use Facturisimo\Model\RecordedPayment;

/**
 * The payments of an invoice. An invoice issued with `payment_method` = `card` already has its payment.
 */
final class Payments
{
    /**
     * @internal
     */
    public function __construct(private readonly Transport $transport) {}

    /**
     * @return list<Payment>
     */
    public function list(string $invoiceId): array
    {
        return array_map(Payment::fromData(...), Data::fromResponse($this->transport->get(self::path($invoiceId)))->objects('data'));
    }

    /**
     * `method` = a PaymentMethod value.
     *
     * @param  array{amount: string|int, paid_at: string, method: string, reference?: string|null, notes?: string|null}  $data
     * @param  string  $idempotencyKey  Tied to the operation, e.g. `payment-311`.
     */
    public function record(string $invoiceId, array $data, string $idempotencyKey): RecordedPayment
    {
        return RecordedPayment::fromData(Data::fromResponse($this->transport->post(self::path($invoiceId), $data, $idempotencyKey)));
    }

    /**
     * Only the payments recorded by the same API client. Returns the invoice without the payment.
     */
    public function delete(string $invoiceId, string $paymentId): Invoice
    {
        return Invoice::fromData(Data::fromResponse($this->transport->delete(self::path($invoiceId).'/'.Uuid::check($paymentId)))->object('data'));
    }

    private static function path(string $invoiceId): string
    {
        return '/invoices/'.Uuid::check($invoiceId).'/payments';
    }
}
