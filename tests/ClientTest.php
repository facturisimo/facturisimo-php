<?php

declare(strict_types=1);

namespace Facturisimo\Tests;

use Facturisimo\DownloadRequester;
use Facturisimo\EfacturaStatus;
use Facturisimo\Exception\InvalidArgumentException;
use Facturisimo\Exception\UnexpectedResponseException;
use Facturisimo\Facturisimo;
use Facturisimo\PaymentStatus;
use Facturisimo\Tests\Support\Contract;
use Facturisimo\Tests\Support\FakeHttpClient;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ClientTest extends TestCase
{
    public function test_it_issues_an_invoice(): void
    {
        $answer = Contract::json('responses/invoice-issued.json');
        $answer['warnings'] = ['Termen apropiat'];
        $http = new FakeHttpClient(FakeHttpClient::json($answer, 201));

        /** @var array{issue_date: string, currency: string, customer: array{type: string, name: string, country_code: string, city: string, street: string}, lines: list<array{name: string, unit_code: string, quantity: string, unit_price: string}>} $data */
        $data = Contract::json('requests/invoice-company.json');
        $invoice = $this->api($http)->invoices->create($data, 'order-1907');

        $request = $http->requests[0];
        self::assertSame('https://www.facturisimo.ro/api/v1/invoices', (string) $request->getUri());
        self::assertSame('Bearer fct_secret', $request->getHeaderLine('Authorization'));
        self::assertSame('application/json', $request->getHeaderLine('Accept'));
        self::assertSame('order-1907', $request->getHeaderLine('Idempotency-Key'));
        self::assertSame($data, json_decode((string) $request->getBody(), true));

        self::assertSame(Contract::INVOICE_ID, $invoice->id);
        self::assertSame('ACO-0001', $invoice->fullNumber);
        self::assertSame('1563.00', $invoice->total);
        self::assertSame(EfacturaStatus::PENDING, $invoice->efacturaStatus);
        self::assertSame('2026-12-05T10:15:00+02:00', $invoice->efacturaSendAfter->format(DATE_ATOM));
        self::assertSame('Ateliere Prahova SRL', $invoice->customer->name);
        self::assertSame('2.5000', $invoice->lines[1]->quantity);
        self::assertSame('1563.00', $invoice->vatBreakdown[0]->taxableAmount);
        self::assertSame(['Termen apropiat'], $invoice->warnings);
    }

    public function test_unknown_fields_and_values_are_kept(): void
    {
        $answer = Contract::json('responses/invoice.json');
        self::assertIsArray($answer['data']);
        $answer['data']['efactura_status'] = 'something_new';
        $answer['data']['new_field'] = 7;

        $invoice = $this->api(new FakeHttpClient(FakeHttpClient::json($answer)))->invoices->get(Contract::INVOICE_ID);

        self::assertSame('something_new', $invoice->efacturaStatus);
        self::assertSame(7, $invoice->raw['new_field']);
    }

    public function test_it_reads_the_other_documented_answers(): void
    {
        $http = new FakeHttpClient(
            FakeHttpClient::json(Contract::json('responses/invoice-storno.json'), 201),
            FakeHttpClient::json(Contract::json('responses/payment.json'), 201),
            FakeHttpClient::json(['data' => [Contract::json('responses/payment.json')['data']]]),
            FakeHttpClient::json(Contract::json('responses/invoice.json')),
            FakeHttpClient::json(Contract::json('responses/invoice-email.json'), 202),
            FakeHttpClient::json(Contract::json('responses/supplier-invoice.json')),
        );
        $api = $this->api($http);

        self::assertSame('storno', $api->invoices->storno(Contract::INVOICE_ID, 'storno-1')->type);

        $recorded = $api->payments->record(Contract::INVOICE_ID, ['amount' => '500.00', 'paid_at' => '2026-12-04', 'method' => 'cash'], 'payment-1');
        self::assertSame('500.00', $recorded->payment->amount);
        self::assertSame(PaymentStatus::PARTIALLY_PAID, $recorded->invoicePaymentStatus);

        self::assertSame('OP 1234', $api->payments->list(Contract::INVOICE_ID)[0]->reference);
        self::assertNotSame('', $api->payments->delete(Contract::INVOICE_ID, Contract::PAYMENT_ID)->id);
        self::assertSame(['office@example.com'], $api->invoices->email(Contract::INVOICE_ID, ['to' => ['a@example.com']], 'email-1')->cc);

        $supplierInvoice = $api->supplierInvoices->get(Contract::INVOICE_ID);
        self::assertSame('Tipografia Nord SRL', $supplierInvoice->supplierName);
        self::assertSame('1190.00', $supplierInvoice->payableAmount);

        // A total storno has no data: still a JSON object.
        self::assertSame('{}', (string) $http->requests[0]->getBody());
    }

    public function test_all_reads_every_page_of_summaries(): void
    {
        $http = new FakeHttpClient(
            FakeHttpClient::json(Contract::page('responses/invoices-basic.json', 'abc')),
            FakeHttpClient::json(Contract::page('responses/invoices-basic.json')),
        );

        $invoices = iterator_to_array($this->api($http)->invoices->all(['external_user_id' => '4821', 'sort' => null]), false);

        self::assertCount(2, $invoices);
        self::assertSame('ACO-0001', $invoices[0]->fullNumber);
        self::assertNotSame('', $invoices[0]->customerName);
        self::assertSame('view=basic&external_user_id=4821&per_page=500', $http->requests[0]->getUri()->getQuery());
        self::assertSame('view=basic&external_user_id=4821&per_page=500&cursor=abc', $http->requests[1]->getUri()->getQuery());
    }

    public function test_all_full_reads_every_page_of_whole_invoices(): void
    {
        $http = new FakeHttpClient(
            FakeHttpClient::json(Contract::page('responses/invoice.json', 'abc')),
            FakeHttpClient::json(Contract::page('responses/invoice.json')),
        );

        $invoices = iterator_to_array($this->api($http)->invoices->allFull(), false);

        self::assertCount(2, $invoices);
        self::assertNotEmpty($invoices[1]->lines);
        self::assertSame('view=full&per_page=100&cursor=abc', $http->requests[1]->getUri()->getQuery());
    }

    public function test_all_reads_every_page_of_supplier_invoices(): void
    {
        $http = new FakeHttpClient(
            FakeHttpClient::json(Contract::page('responses/supplier-invoice.json', 'abc')),
            FakeHttpClient::json(Contract::page('responses/supplier-invoice.json')),
        );

        self::assertCount(2, iterator_to_array($this->api($http)->supplierInvoices->all(), false));
        self::assertSame('per_page=500&cursor=abc', $http->requests[1]->getUri()->getQuery());
    }

    public function test_it_downloads_a_pdf(): void
    {
        $http = new FakeHttpClient(new Response(200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"Factura ACO-0042.pdf\"; filename*=utf-8''Factur%C4%83%20ACO-0042.pdf",
        ], '%PDF-1.7'));

        $pdf = $this->api($http)->invoices->pdf(Contract::INVOICE_ID, DownloadRequester::CUSTOMER, '4821');

        self::assertSame('%PDF-1.7', $pdf->contents);
        self::assertSame('Factură ACO-0042.pdf', $pdf->filename);
        self::assertSame('requested_by=customer&external_user_id=4821', $http->requests[0]->getUri()->getQuery());
    }

    #[DataProvider('filenames')]
    public function test_the_filename_has_no_folders(string $disposition, string $expected): void
    {
        $http = new FakeHttpClient(new Response(200, ['Content-Disposition' => $disposition], 'x'));

        self::assertSame($expected, $this->api($http)->supplierInvoices->xml(Contract::INVOICE_ID)->filename);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function filenames(): iterable
    {
        yield 'none' => ['attachment', Contract::INVOICE_ID.'.xml'];
        yield 'traversal' => ["attachment; filename*=utf-8''..%2F..%2Fetc%2Fpasswd", '-..-etc-passwd'];
        yield 'unquoted' => ['attachment; filename=a.xml', 'a.xml'];
    }

    public function test_floats_are_refused_before_sending(): void
    {
        $http = new FakeHttpClient;

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('[lines.0.unit_price] is a float');

        // @phpstan-ignore argument.type (the mistake under test)
        $this->api($http)->invoices->create(['lines' => [['unit_price' => 0.1 + 0.2]]], 'order-1');
    }

    #[DataProvider('wrongCalls')]
    public function test_wrong_calls_are_refused_before_sending(callable $call): void
    {
        $http = new FakeHttpClient;

        try {
            $call($this->api($http));
            self::fail('No exception.');
        } catch (InvalidArgumentException) {
            self::assertSame([], $http->requests);
        }
    }

    /**
     * @return iterable<string, array{callable(Facturisimo): mixed}>
     */
    public static function wrongCalls(): iterable
    {
        yield 'empty id' => [static fn (Facturisimo $api) => $api->invoices->get('')];
        yield 'invoice number as id' => [static fn (Facturisimo $api) => $api->invoices->get('ACO-0042')];
        yield 'empty key' => [static fn (Facturisimo $api) => $api->invoices->storno(Contract::INVOICE_ID, '')];
        yield 'key with a newline' => [static fn (Facturisimo $api) => $api->invoices->storno(Contract::INVOICE_ID, "a\n")];
        yield 'long key' => [static fn (Facturisimo $api) => $api->invoices->storno(Contract::INVOICE_ID, str_repeat('a', 256))];
    }

    #[DataProvider('wrongConfigurations')]
    public function test_wrong_configurations_are_refused(string $token, string $baseUrl): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Facturisimo($token, $baseUrl);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function wrongConfigurations(): iterable
    {
        yield 'empty token' => ['', Facturisimo::BASE_URL];
        yield 'token with a newline' => ["fct_a\n", Facturisimo::BASE_URL];
        yield 'not encrypted' => ['fct_a', 'http://www.facturisimo.ro/api/v1'];
        yield 'no scheme' => ['fct_a', 'www.facturisimo.ro/api/v1'];
    }

    public function test_the_token_does_not_show_in_dumps(): void
    {
        self::assertStringNotContainsString('fct_secret', print_r($this->api(new FakeHttpClient), true));
    }

    public function test_an_unreadable_answer_is_reported(): void
    {
        $this->expectException(UnexpectedResponseException::class);
        $this->expectExceptionMessage('[data.full_number]');

        $this->api(new FakeHttpClient(FakeHttpClient::json(['data' => ['id' => 'x']])))->invoices->get(Contract::INVOICE_ID);
    }

    private function api(FakeHttpClient $http): Facturisimo
    {
        return new Facturisimo('fct_secret', httpClient: $http);
    }
}
