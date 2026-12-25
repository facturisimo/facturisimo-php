<?php

declare(strict_types=1);

namespace Facturisimo\Tests;

use Facturisimo\DownloadRequester;
use Facturisimo\EfacturaStatus;
use Facturisimo\Exception\ErrorCode;
use Facturisimo\Exception\NotFoundException;
use Facturisimo\Facturisimo;
use Facturisimo\Model\Customer;
use Facturisimo\Model\Invoice;
use Facturisimo\Model\InvoiceEmail;
use Facturisimo\Model\InvoiceLine;
use Facturisimo\Model\InvoiceSummary;
use Facturisimo\Model\Payment;
use Facturisimo\Model\SupplierInvoice;
use Facturisimo\PaymentMethod;
use Facturisimo\PaymentStatus;
use Facturisimo\Tests\Support\Contract;
use Facturisimo\Tests\Support\FakeHttpClient;
use Facturisimo\WebhookEventType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use ReflectionClass;

/**
 * Compares the library with the OpenAPI document of the API: a failure here means that the API has something the
 * library does not cover (see CLAUDE.md, „Când se schimbă API-ul”).
 *
 * @phpstan-type Schema array{properties?: array<string, array<string, mixed>>, enum?: list<string>}
 * @phpstan-type Operation array{parameters?: list<array{name: string, in: string}>}
 */
final class ContractTest extends TestCase
{
    private const ID = Contract::INVOICE_ID;

    public function test_every_operation_is_covered_with_its_parameters(): void
    {
        $called = [];

        foreach (self::calls() as $call) {
            $request = self::requestOf($call);
            $path = str_replace([self::ID, Contract::PAYMENT_ID], ['{id}', '{id}'], $request->getUri()->getPath());
            parse_str($request->getUri()->getQuery(), $query);
            $parameters = array_map(strval(...), array_keys($query));

            if ($request->hasHeader('Idempotency-Key')) {
                $parameters[] = 'Idempotency-Key';
            }

            sort($parameters);
            $called[$request->getMethod().' '.$path] = $parameters;
        }

        $documented = [];

        foreach (self::openApi()['paths'] as $path => $operations) {
            foreach ($operations as $method => $operation) {
                $parameters = array_filter($operation['parameters'] ?? [], static fn (array $parameter): bool => $parameter['in'] !== 'path');
                $names = array_column($parameters, 'name');
                sort($names);
                $documented[strtoupper($method).' /api'.preg_replace('/\{\w+}/', '{id}', $path)] = $names;
            }
        }

        ksort($called);
        ksort($documented);
        self::assertSame($documented, $called);
    }

    /**
     * @param  class-string  $class
     * @param  list<string>  $elsewhere  Fields the class exposes in another way, or that are of no use in PHP.
     */
    #[DataProvider('responses')]
    public function test_every_response_field_has_a_property(string $schema, string $class, array $elsewhere = []): void
    {
        $fields = array_diff(array_keys(self::schema($schema)['properties'] ?? []), $elsewhere);

        self::assertNotEmpty($fields);
        self::assertSame([], self::withoutProperty($fields, $class));
    }

    /**
     * @return iterable<string, array{0: string, 1: class-string, 2?: list<string>}>
     */
    public static function responses(): iterable
    {
        yield 'invoice' => ['InvoiceResource', Invoice::class, ['downloads', 'links']];
        yield 'invoice summary' => ['InvoiceBasicResource', InvoiceSummary::class, ['downloads', 'customer']];
        yield 'line' => ['InvoiceLineResource', InvoiceLine::class];
        yield 'payment' => ['InvoicePaymentResource', Payment::class];
        yield 'email' => ['InvoiceEmailResource', InvoiceEmail::class];
        yield 'supplier invoice' => ['SupplierInvoiceResource', SupplierInvoice::class, ['supplier', 'links']];
    }

    public function test_the_nested_response_fields_have_a_property(): void
    {
        $invoice = self::schema('InvoiceResource')['properties'] ?? [];
        $summary = self::schema('InvoiceBasicResource')['properties'] ?? [];
        $supplier = self::schema('SupplierInvoiceResource')['properties'] ?? [];

        self::assertSame([], self::withoutProperty(self::fieldsOf($invoice['customer']), Customer::class));
        self::assertSame([], self::withoutProperty(self::fieldsOf($invoice['downloads']), Invoice::class));
        self::assertSame([], self::withoutProperty(self::fieldsOf($summary['downloads']), InvoiceSummary::class));
        self::assertSame(['name', 'tax_id'], self::fieldsOf($summary['customer']));
        self::assertSame(['name', 'tax_id', 'city'], self::fieldsOf($supplier['supplier']));
    }

    #[DataProvider('requests')]
    public function test_every_request_field_is_in_the_phpdoc(string $schema, string $file): void
    {
        $source = (string) file_get_contents(dirname(__DIR__).'/src/Resource/'.$file);
        $missing = [];

        foreach (self::schema($schema)['properties'] ?? [] as $field => $definition) {
            foreach ([$field, ...self::fieldsOf($definition)] as $name) {
                if (preg_match('/\b'.$name.'\??: /', $source) !== 1) {
                    $missing[] = $name;
                }
            }
        }

        self::assertSame([], $missing);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function requests(): iterable
    {
        yield 'create' => ['StoreInvoiceRequest', 'Invoices.php'];
        yield 'update' => ['UpdateInvoiceRequest', 'Invoices.php'];
        yield 'storno' => ['StornoInvoiceRequest', 'Invoices.php'];
        yield 'email' => ['SendInvoiceEmailRequest', 'Invoices.php'];
        yield 'payment' => ['StorePaymentRequest', 'Payments.php'];
    }

    /**
     * @param  class-string  $class
     */
    #[DataProvider('constants')]
    public function test_the_constants_match_the_documented_values(string $schema, string $class): void
    {
        self::assertEqualsCanonicalizing(self::schema($schema)['enum'] ?? [], self::constantsOf($class));
    }

    /**
     * @return iterable<string, array{string, class-string}>
     */
    public static function constants(): iterable
    {
        yield 'eFactura status' => ['EfacturaStatus', EfacturaStatus::class];
        yield 'payment status' => ['PaymentStatus', PaymentStatus::class];
        yield 'payment method' => ['PaymentMethod', PaymentMethod::class];
        yield 'download requester' => ['DownloadRequester', DownloadRequester::class];
    }

    public function test_every_documented_error_code_is_known(): void
    {
        $codes = [];
        $document = Contract::json('openapi.json');
        array_walk_recursive($document, static function (mixed $value, int|string $key) use (&$codes): void {
            if ($key === 'code' && is_string($value) && preg_match('/^[a-z]+(_[a-z]+)*$/D', $value) === 1) {
                $codes[$value] = $value;
            }
        });

        self::assertContains('total_mismatch', $codes);
        self::assertSame([], array_values(array_diff($codes, self::constantsOf(ErrorCode::class))));
    }

    public function test_the_webhook_events_match_the_documentation(): void
    {
        preg_match_all('/^\| `([a-z_]+\.[a-z_]+)` \|/m', Contract::read('webhooks.md'), $matches);

        self::assertEqualsCanonicalizing($matches[1], self::constantsOf(WebhookEventType::class));
    }

    /**
     * Every method, with every documented query parameter.
     *
     * @return list<callable(Facturisimo): mixed>
     */
    private static function calls(): array
    {
        $dates = ['issued_from' => '2026-12-01', 'issued_to' => '2026-12-31', 'per_page' => 10, 'cursor' => 'abc', 'sort' => 'issue_date'];

        return [
            static fn (Facturisimo $api) => $api->invoices->list($dates + [
                'external_user_id' => '1', 'external_reference' => '2', 'efactura_status' => 'pending', 'payment_status' => 'paid',
            ]),
            static fn (Facturisimo $api) => $api->invoices->create([
                'issue_date' => '2026-12-04', 'currency' => 'RON', 'lines' => [],
                'customer' => ['type' => 'person', 'name' => 'Ion Popescu', 'country_code' => 'RO', 'city' => 'Ploiești', 'street' => 'Str. Lungă 1'],
            ], 'order-1'),
            static fn (Facturisimo $api) => $api->invoices->get(self::ID),
            static fn (Facturisimo $api) => $api->invoices->update(self::ID, ['notes' => 'x']),
            static fn (Facturisimo $api) => $api->invoices->pdf(self::ID, DownloadRequester::CUSTOMER, '1'),
            static fn (Facturisimo $api) => $api->invoices->sendToEfacturaNow(self::ID),
            static fn (Facturisimo $api) => $api->invoices->storno(self::ID, 'storno-1'),
            static fn (Facturisimo $api) => $api->invoices->email(self::ID, ['to' => ['a@example.com']], 'email-1'),
            static fn (Facturisimo $api) => $api->payments->list(self::ID),
            static fn (Facturisimo $api) => $api->payments->record(self::ID, ['amount' => '1', 'paid_at' => '2026-12-04', 'method' => 'cash'], 'payment-1'),
            static fn (Facturisimo $api) => $api->payments->delete(self::ID, Contract::PAYMENT_ID),
            static fn (Facturisimo $api) => $api->supplierInvoices->list($dates + [
                'supplier_tax_id' => 'RO14399840', 'received_since' => '2026-12-01T00:00:00+02:00', 'exported' => false,
            ]),
            static fn (Facturisimo $api) => $api->supplierInvoices->get(self::ID),
            static fn (Facturisimo $api) => $api->supplierInvoices->pdf(self::ID),
            static fn (Facturisimo $api) => $api->supplierInvoices->xml(self::ID),
            static fn (Facturisimo $api) => $api->supplierInvoices->zip(self::ID),
        ];
    }

    /**
     * The request a call sends; the answer (an error) does not matter here.
     *
     * @param  callable(Facturisimo): mixed  $call
     */
    private static function requestOf(callable $call): RequestInterface
    {
        $http = new FakeHttpClient(FakeHttpClient::error(404, 'not_found'));

        try {
            $call(new Facturisimo('fct_test', httpClient: $http));
        } catch (NotFoundException) {
        }

        return $http->requests[0];
    }

    /**
     * @return array{paths: array<string, array<string, Operation>>, components: array{schemas: array<string, Schema>}}
     */
    private static function openApi(): array
    {
        /** @var array{paths: array<string, array<string, Operation>>, components: array{schemas: array<string, Schema>}} */
        return Contract::json('openapi.json');
    }

    /**
     * @return Schema
     */
    private static function schema(string $name): array
    {
        return self::openApi()['components']['schemas'][$name] ?? self::fail("The schema [{$name}] is no longer in the OpenAPI document.");
    }

    /**
     * The fields of an object, or of the objects of a list.
     *
     * @param  array<string, mixed>  $schema
     * @return list<string>
     */
    private static function fieldsOf(array $schema): array
    {
        $items = $schema['items'] ?? null;
        $properties = $schema['properties'] ?? (is_array($items) ? $items['properties'] ?? null : null);

        return is_array($properties) ? array_map(strval(...), array_keys($properties)) : [];
    }

    /**
     * @param  array<int, string>  $fields
     * @param  class-string  $class
     * @return list<string>
     */
    private static function withoutProperty(array $fields, string $class): array
    {
        return array_values(array_filter(
            $fields,
            static fn (string $field): bool => ! property_exists($class, lcfirst(str_replace('_', '', ucwords($field, '_')))),
        ));
    }

    /**
     * @param  class-string  $class
     * @return list<string>
     */
    private static function constantsOf(string $class): array
    {
        return array_values(array_filter((new ReflectionClass($class))->getConstants(), is_string(...)));
    }
}
