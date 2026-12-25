<?php

declare(strict_types=1);

namespace Facturisimo\Resource;

use Facturisimo\Http\Transport;
use Facturisimo\Internal\Data;
use Facturisimo\Internal\Uuid;
use Facturisimo\Model\Document;
use Facturisimo\Model\Invoice;
use Facturisimo\Model\InvoiceEmail;
use Facturisimo\Model\InvoiceSummary;
use Facturisimo\Model\Page;
use Generator;

/**
 * Issued invoices. The data arrays have the field names of the API reference (https://www.facturisimo.ro/docs/api);
 * amounts and quantities are strings, never floats.
 *
 * @phpstan-type Customer array{
 *     type: string, name: string, country_code: string, city: string, street: string, county?: string|null,
 *     postal_code?: string|null, tax_id?: string|null, vat_number?: string|null, trade_register_number?: string|null,
 *     email?: string|null, phone?: string|null, save_to_address_book?: bool
 * }
 * @phpstan-type Line array{
 *     name: string, unit_code: string, quantity: string|int, unit_price: string|int, code?: string|null,
 *     description?: string|null, vat_rate_id?: int|null
 * }
 * @phpstan-type NewInvoice array{
 *     issue_date: string, currency: string, customer: Customer, lines: list<Line>, series_code?: string|null,
 *     number?: int|null, due_date?: string|null, exchange_rate?: string|null, payment_method?: string|null,
 *     payment_reference?: string|null, notes?: string|null, language?: string|null, efactura_send_delay?: int|null,
 *     efactura_required?: bool|null, external_user_id?: string|null, external_reference?: string|null,
 *     expected_total?: string|null
 * }
 * @phpstan-type InvoiceChanges array{
 *     issue_date?: string, currency?: string, customer?: array<string, string|bool|null>, lines?: list<Line>,
 *     due_date?: string|null, exchange_rate?: string|null, payment_method?: string|null, notes?: string|null,
 *     language?: string|null, efactura_send_delay?: int|null, efactura_required?: bool|null,
 *     external_user_id?: string|null, external_reference?: string|null, expected_total?: string|null
 * }
 * @phpstan-type InvoiceFilters array{
 *     external_user_id?: string|null, external_reference?: string|null, efactura_status?: string|null,
 *     payment_status?: string|null, issued_from?: string|null, issued_to?: string|null, sort?: string|null,
 *     per_page?: int|null, cursor?: string|null
 * }
 */
final class Invoices
{
    /**
     * @internal
     */
    public function __construct(private readonly Transport $transport) {}

    /**
     * Issues an invoice: it gets its number at once. See Invoice::$warnings.
     *
     * @param  NewInvoice  $data
     * @param  string  $idempotencyKey  Tied to the operation (`order-1907`), never random: the same key and the same data
     *                                  within 24 hours return the invoice already issued instead of a second one.
     */
    public function create(array $data, string $idempotencyKey): Invoice
    {
        return self::invoice(Data::fromResponse($this->transport->post('/invoices', $data, $idempotencyKey)));
    }

    public function get(string $invoiceId): Invoice
    {
        return self::invoice(Data::fromResponse($this->transport->get(self::path($invoiceId))));
    }

    /**
     * One page with the main fields of the invoices; the newest issue date first, unless `sort` says otherwise.
     *
     * @param  InvoiceFilters  $filters  `per_page` up to 500.
     * @return Page<InvoiceSummary>
     */
    public function list(array $filters = []): Page
    {
        return $this->page('basic', $filters, InvoiceSummary::fromData(...));
    }

    /**
     * One page with the whole invoices, as get() returns them.
     *
     * @param  InvoiceFilters  $filters  `per_page` up to 100.
     * @return Page<Invoice>
     */
    public function listFull(array $filters = []): Page
    {
        return $this->page('full', $filters, static fn (Data $item): Invoice => Invoice::fromData($item));
    }

    /**
     * The main fields of every invoice that matches, page after page (a request per page).
     *
     * @param  InvoiceFilters  $filters
     * @return Generator<int, InvoiceSummary, mixed, void>
     */
    public function all(array $filters = []): Generator
    {
        $filters['per_page'] ??= 500;

        do {
            $page = $this->list($filters);

            foreach ($page as $invoice) {
                yield $invoice;
            }

            $filters['cursor'] = $page->nextCursor;
        } while ($page->hasMore());
    }

    /**
     * Every invoice that matches, whole, page after page (a request per page).
     *
     * @param  InvoiceFilters  $filters
     * @return Generator<int, Invoice, mixed, void>
     */
    public function allFull(array $filters = []): Generator
    {
        $filters['per_page'] ??= 100;

        do {
            $page = $this->listFull($filters);

            foreach ($page as $invoice) {
                yield $invoice;
            }

            $filters['cursor'] = $page->nextCursor;
        } while ($page->hasMore());
    }

    /**
     * Changes only the fields sent; `lines`, when sent, replace all the lines. Possible until the invoice goes to ANAF, at
     * most 15 days after issue.
     *
     * @param  InvoiceChanges  $changes
     */
    public function update(string $invoiceId, array $changes): Invoice
    {
        return self::invoice(Data::fromResponse($this->transport->patch(self::path($invoiceId), $changes)));
    }

    /**
     * The PDF, generated now. The download is recorded on the invoice.
     *
     * @param  string  $requestedBy  A DownloadRequester value: the customer on the invoice or your staff.
     * @param  string|null  $externalUserId  The user of your application who downloads it.
     */
    public function pdf(string $invoiceId, string $requestedBy, ?string $externalUserId = null): Document
    {
        $response = $this->transport->get(self::path($invoiceId).'/pdf', [
            'requested_by' => $requestedBy,
            'external_user_id' => $externalUserId,
        ], 'application/pdf, application/json');

        return Document::fromResponse($response, $invoiceId.'.pdf');
    }

    /**
     * Sends a waiting invoice to eFactura at the next run (within 10 minutes), without the rest of its delay.
     */
    public function sendToEfacturaNow(string $invoiceId): Invoice
    {
        return self::invoice(Data::fromResponse($this->transport->post(self::path($invoiceId).'/efactura/send-now', null, null)));
    }

    /**
     * Reverses an invoice and returns the new storno invoice. Without `lines`: everything not reversed yet;
     * with them, `line_id` = InvoiceLine::$id and the quantities are positive.
     *
     * @param  string  $idempotencyKey  Tied to the operation, e.g. `storno-1907`.
     * @param  array{lines?: list<array{line_id: string, quantity: string|int}>|null, series_code?: string|null, notes?: string|null, efactura_send_delay?: int|null}  $data
     */
    public function storno(string $invoiceId, string $idempotencyKey, array $data = []): Invoice
    {
        return self::invoice(Data::fromResponse($this->transport->post(self::path($invoiceId).'/storno', $data, $idempotencyKey)));
    }

    /**
     * Sends the invoice by email, with the PDF attached.
     *
     * @param  array{to: list<string>, cc?: list<string>|null, message?: string|null, locale?: string|null}  $data
     * @param  string  $idempotencyKey  Tied to the operation, e.g. `email-1907-1`.
     */
    public function email(string $invoiceId, array $data, string $idempotencyKey): InvoiceEmail
    {
        return InvoiceEmail::fromData(Data::fromResponse($this->transport->post(self::path($invoiceId).'/email', $data, $idempotencyKey))->object('data'));
    }

    /**
     * @template T of object
     *
     * @param  InvoiceFilters  $filters
     * @param  callable(Data): T  $make
     * @return Page<T>
     */
    private function page(string $view, array $filters, callable $make): Page
    {
        return Page::fromData(Data::fromResponse($this->transport->get('/invoices', ['view' => $view] + $filters)), $make);
    }

    private static function path(string $invoiceId): string
    {
        return '/invoices/'.Uuid::check($invoiceId);
    }

    private static function invoice(Data $data): Invoice
    {
        return Invoice::fromData($data->object('data'), $data->strings('warnings'));
    }
}
