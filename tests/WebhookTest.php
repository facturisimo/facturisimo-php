<?php

declare(strict_types=1);

namespace Facturisimo\Tests;

use Facturisimo\EfacturaStatus;
use Facturisimo\Exception\InvalidArgumentException;
use Facturisimo\Exception\InvalidWebhookException;
use Facturisimo\Model\WebhookEvent;
use Facturisimo\Tests\Support\Contract;
use Facturisimo\Webhook;
use Facturisimo\WebhookEventType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class WebhookTest extends TestCase
{
    private const SECRET = 'whsec_test';

    private const NOW = 1764770400;

    public function test_it_reads_a_signed_event(): void
    {
        $payload = self::payload('invoice.efactura_status_changed', [
            'invoice' => Contract::json('responses/invoice.json')['data'],
            'previous_status' => 'uploaded',
            'status' => 'rejected',
            'errors' => ['E: [BR-RO-110]'],
        ]);

        $event = Webhook::verify($payload, self::sign($payload), self::SECRET, now: self::NOW);

        self::assertSame('event-1', $event->id);
        self::assertSame(WebhookEventType::EFACTURA_STATUS_CHANGED, $event->type);
        self::assertSame(EfacturaStatus::REJECTED, $event->status);
        self::assertSame(['E: [BR-RO-110]'], $event->errors);
        self::assertNotNull($event->invoice);
        self::assertNull($event->supplierInvoice);
    }

    public function test_it_reads_the_other_events(): void
    {
        $invoice = Contract::json('responses/invoice.json')['data'];

        $stornoed = $this->verified('invoice.stornoed', ['invoice' => $invoice, 'partial' => true, 'storno_invoice' => Contract::json('responses/invoice-storno.json')['data']]);
        self::assertTrue($stornoed->partial);
        self::assertSame('storno', $stornoed->stornoInvoice?->type);

        self::assertSame(['notes'], $this->verified('invoice.updated', ['invoice' => $invoice, 'changed_fields' => ['notes']])->changedFields);
        self::assertSame([], $this->verified('invoice.efactura_status_changed', ['invoice' => $invoice, 'errors' => null])->errors);
        self::assertSame('TN 2026/0187', $this->verified('supplier_invoice.received', ['supplier_invoice' => Contract::json('responses/supplier-invoice.json')['data']])->supplierInvoice?->number);
        self::assertSame(['x' => 1], $this->verified('something.new', ['x' => 1])->data);
    }

    #[DataProvider('refused')]
    public function test_it_refuses_a_request_that_is_not_authentic(string $payload, string $header, int $now = self::NOW): void
    {
        $this->expectException(InvalidWebhookException::class);

        Webhook::verify($payload, $header, self::SECRET, now: $now);
    }

    /**
     * @return iterable<string, array{0: string, 1: string, 2?: int}>
     */
    public static function refused(): iterable
    {
        $payload = self::payload('webhook.test', []);

        yield 'no header' => [$payload, ''];
        yield 'no signature' => [$payload, 't='.self::NOW];
        yield 'empty signature' => [$payload, 't='.self::NOW.',v1='];
        yield 'changed body' => [$payload.' ', self::sign($payload)];
        yield 'another secret' => [$payload, self::sign($payload, 'whsec_other')];
        yield 'changed timestamp' => [$payload, str_replace((string) self::NOW, (string) (self::NOW + 1), self::sign($payload))];
        yield 'too old' => [$payload, self::sign($payload), self::NOW + 301];
        yield 'from the future' => [$payload, self::sign($payload), self::NOW - 301];
        yield 'not JSON' => ['x', self::sign('x')];
    }

    public function test_an_empty_secret_is_a_configuration_error(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Webhook::verify('{}', self::sign('{}', ''), '', now: self::NOW);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function verified(string $type, array $data): WebhookEvent
    {
        $payload = self::payload($type, $data);

        return Webhook::verify($payload, self::sign($payload), self::SECRET, now: self::NOW);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function payload(string $type, array $data): string
    {
        return json_encode(['id' => 'event-1', 'type' => $type, 'created_at' => '2025-12-03T16:00:00+02:00', 'data' => $data], JSON_THROW_ON_ERROR);
    }

    private static function sign(string $payload, string $secret = self::SECRET): string
    {
        return 't='.self::NOW.',v1='.hash_hmac('sha256', self::NOW.'.'.$payload, $secret);
    }
}
