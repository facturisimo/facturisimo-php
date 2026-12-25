<?php

declare(strict_types=1);

namespace Facturisimo\Resource;

use Facturisimo\Http\Transport;
use Facturisimo\Internal\Data;
use Facturisimo\Internal\Uuid;
use Facturisimo\Model\Document;
use Facturisimo\Model\Page;
use Facturisimo\Model\SupplierInvoice;
use Generator;

/**
 * Invoices received from suppliers through eFactura (SPV); the token needs the ability `supplier_invoices:read`.
 *
 * @phpstan-type SupplierInvoiceFilters array{
 *     issued_from?: string|null, issued_to?: string|null, supplier_tax_id?: string|null, received_since?: string|null,
 *     exported?: bool|null, sort?: string|null, per_page?: int|null, cursor?: string|null
 * }
 */
final class SupplierInvoices
{
    /**
     * @internal
     */
    public function __construct(private readonly Transport $transport) {}

    public function get(string $supplierInvoiceId): SupplierInvoice
    {
        return SupplierInvoice::fromData(Data::fromResponse($this->transport->get(self::path($supplierInvoiceId)))->object('data'));
    }

    /**
     * One page; the newest issue date first, unless `sort` says otherwise.
     *
     * @param  SupplierInvoiceFilters  $filters  `per_page` up to 500.
     * @return Page<SupplierInvoice>
     */
    public function list(array $filters = []): Page
    {
        return Page::fromData(Data::fromResponse($this->transport->get('/supplier-invoices', $filters)), SupplierInvoice::fromData(...));
    }

    /**
     * Every invoice that matches, page after page (a request per page).
     *
     * @param  SupplierInvoiceFilters  $filters
     * @return Generator<int, SupplierInvoice, mixed, void>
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
     * The invoice as a PDF, for reading; the legal document is the ZIP.
     */
    public function pdf(string $supplierInvoiceId): Document
    {
        return $this->file($supplierInvoiceId, 'pdf', 'application/pdf, application/json');
    }

    /**
     * The XML of the supplier.
     */
    public function xml(string $supplierInvoiceId): Document
    {
        return $this->file($supplierInvoiceId, 'xml', 'application/xml, application/json');
    }

    /**
     * The archive of ANAF, unchanged: the XML and the signature.
     */
    public function zip(string $supplierInvoiceId): Document
    {
        return $this->file($supplierInvoiceId, 'zip', 'application/zip, application/json');
    }

    private function file(string $supplierInvoiceId, string $type, string $accept): Document
    {
        return Document::fromResponse($this->transport->get(self::path($supplierInvoiceId).'/'.$type, accept: $accept), $supplierInvoiceId.'.'.$type);
    }

    private static function path(string $supplierInvoiceId): string
    {
        return '/supplier-invoices/'.Uuid::check($supplierInvoiceId);
    }
}
