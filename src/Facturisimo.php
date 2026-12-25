<?php

declare(strict_types=1);

namespace Facturisimo;

use Facturisimo\Http\Transport;
use Facturisimo\Resource\Invoices;
use Facturisimo\Resource\Payments;
use Facturisimo\Resource\SupplierInvoices;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use SensitiveParameter;

/**
 * The Facturisimo API client. One instance = one API token = one company.
 *
 *     $facturisimo = new Facturisimo($token);
 *     $invoice = $facturisimo->invoices->create([...], idempotencyKey: 'order-1907');
 */
final class Facturisimo
{
    public const VERSION = '0.2.0';

    public const BASE_URL = 'https://www.facturisimo.ro/api/v1';

    public readonly Invoices $invoices;

    public readonly Payments $payments;

    public readonly SupplierInvoices $supplierInvoices;

    /**
     * @param  string  $token  The API token (`fct_…`).
     * @param  int  $maxRetries  Automatic retries of the requests that are safe to repeat (0 = none).
     * @param  float  $maxRetryDelay  The longest pause before a retry, seconds; when the API asks for a longer one
     *                                (`Retry-After`), the exception is thrown at once.
     * @param  ClientInterface|null  $httpClient  Any PSR-18 client, with its own timeouts; null = Guzzle (30 s).
     * @param  RequestFactoryInterface|null  $requestFactory  PSR-17; null = the one of guzzlehttp/psr7.
     * @param  StreamFactoryInterface|null  $streamFactory  PSR-17; null = the one of guzzlehttp/psr7.
     */
    public function __construct(
        #[SensitiveParameter]
        string $token,
        string $baseUrl = self::BASE_URL,
        int $maxRetries = 2,
        float $maxRetryDelay = 10.0,
        ?ClientInterface $httpClient = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
    ) {
        $transport = new Transport($token, $baseUrl, $maxRetries, $maxRetryDelay, $httpClient, $requestFactory, $streamFactory);

        $this->invoices = new Invoices($transport);
        $this->payments = new Payments($transport);
        $this->supplierInvoices = new SupplierInvoices($transport);
    }
}
