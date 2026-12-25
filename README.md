# Facturisimo pentru PHP

Clientul PHP oficial pentru API-ul [Facturisimo](https://www.facturisimo.ro): emiți facturi din aplicația ta, iar Facturisimo le
numerotează, le trimite în eFactura (ANAF) și generează PDF-ul.

- [Ghidul de integrare](https://www.facturisimo.ro/docs/api/guide): fluxuri și reguli
- [Referința API](https://www.facturisimo.ro/docs/api): toate câmpurile
- [Webhooks](https://www.facturisimo.ro/docs/api/webhooks)

Folosești Laravel? Instalează [facturisimo-laravel](https://github.com/facturisimo/facturisimo-laravel), care include acest client.

> Versiunile `0.x` pot schimba interfața bibliotecii de la o versiune minoră la alta.

## Instalare

PHP 8.2 sau mai nou.

```bash
composer require facturisimo/facturisimo-php guzzlehttp/guzzle
```

Guzzle (7.8+ sau 8) e clientul HTTP implicit. Poți folosi orice alt client PSR-18, vezi [Configurare](#configurare).

## Prima factură

Tokenul (`fct_…`) îl creează Owner-ul firmei în Facturisimo, din **Integrări → Clienți API**. Păstrează-l ca secret pe server.

```php
use Facturisimo\Facturisimo;
use Facturisimo\PaymentMethod;

$facturisimo = new Facturisimo(getenv('FACTURISIMO_TOKEN'));

$invoice = $facturisimo->invoices->create([
    'issue_date' => '2026-12-04',
    'due_date' => '2026-12-18',
    'currency' => 'RON',
    'payment_method' => PaymentMethod::BANK_TRANSFER,
    'customer' => [
        'type' => 'company',
        'name' => 'Ateliere Prahova SRL',
        'tax_id' => '12345674',
        'country_code' => 'RO',
        'county' => 'Prahova',
        'city' => 'Ploiești',
        'street' => 'Str. Gheorghe Doja nr. 10',
    ],
    'lines' => [
        ['name' => 'Abonament Pro - 12 luni', 'unit_code' => 'H87', 'quantity' => '1', 'unit_price' => '1188.00'],
    ],
    'external_reference' => '1907',
    'expected_total' => '1188.00',
], idempotencyKey: 'order-1907');

$invoice->id;         // uuid-ul, folosit la toate celelalte apeluri: salvează-l pe comandă
$invoice->fullNumber; // ACO-0042
$invoice->warnings;   // nu blochează emiterea; arată-le operatorului
```

> Facturile emise prin API sunt reale și pot pleca în eFactura. Nu rula exemplul neschimbat: pune datele tale.

Firma plătitoare de TVA trimite și `vat_rate_id` pe fiecare linie (lista e în ghid). Sumele și cantitățile sunt
**string-uri**: un `float` e refuzat înainte de trimitere, pentru că `0.1 + 0.2` ar ajunge `0.30000000000000004`.

## Cheia de idempotență

Emiterea, stornarea, încasarea și emailul cer o cheie. Leag-o de operația din aplicația ta (`order-1907`, `storno-1907`), **nu o
genera aleator**: aceeași cheie cu aceleași date întoarce factura deja emisă, în loc să emită încă una.

Facturisimo ține cheia **24 de ore**. Dacă reiei o comandă mai târziu, verifică întâi dacă factura există:

```php
$page = $facturisimo->invoices->list(['external_reference' => '1907']);
$invoice = $page->items[0] ?? null;
```

## Ce poți face

```php
$facturisimo->invoices->get($id);
$facturisimo->invoices->list(['external_user_id' => '4821', 'per_page' => 50]);  // o pagină, cu câmpurile principale
$facturisimo->invoices->all(['issued_from' => '2026-12-01']);                    // toate, pagină cu pagină
$facturisimo->invoices->allFull(['issued_from' => '2026-12-01']);                // toate, cu linii, TVA și încasări; listFull() = o pagină
$facturisimo->invoices->update($id, ['due_date' => '2026-12-31']);               // până ajunge la ANAF
$facturisimo->invoices->sendToEfacturaNow($id);
$facturisimo->invoices->email($id, ['to' => ['client@example.com']], idempotencyKey: 'email-1907-1');

// Stornare totală
$facturisimo->invoices->storno($id, idempotencyKey: 'storno-1907');

// Stornare parțială; line_id = $invoice->lines[0]->id
$facturisimo->invoices->storno($id, idempotencyKey: 'storno-1907-1', data: [
    'lines' => [['line_id' => $lineId, 'quantity' => '1']],
]);

$facturisimo->payments->list($id);
$facturisimo->payments->record($id, [
    'amount' => '500.00', 'paid_at' => '2026-12-04', 'method' => PaymentMethod::BANK_TRANSFER,
], idempotencyKey: 'payment-311');
$facturisimo->payments->delete($id, $paymentId);

// Facturi primite de la furnizori (abilitatea supplier_invoices:read)
$facturisimo->supplierInvoices->all(['received_since' => $lastReceivedAt, 'sort' => 'received_at']);
$facturisimo->supplierInvoices->get($supplierInvoiceId);
$facturisimo->supplierInvoices->pdf($supplierInvoiceId); // și xml(), zip()
```

XML-ul și textele unei facturi primite vin de la furnizor: citește XML-ul fără entități externe (fără `LIBXML_NOENT`) și escapează textele
înainte să le afișezi.

Obiectele primite au proprietăți tipate (`$invoice->efacturaStatus`, `$invoice->customer->name`) și `raw`, cu tot ce a trimis API-ul.
`list()` întoarce o pagină; următoarea se cere cu `['cursor' => $page->nextCursor]` și aceleași filtre, cât timp `$page->hasMore()`.

Stările se compară cu constantele din `EfacturaStatus` și `PaymentStatus`; pot apărea și valori noi.

### PDF-ul, pentru utilizatorul tău

Verifică întâi că factura e a utilizatorului, apoi trimite-i fișierul de pe serverul tău:

```php
use Facturisimo\DownloadRequester;

$pdf = $facturisimo->invoices->pdf($invoiceId, DownloadRequester::CUSTOMER, externalUserId: '4821');

header('Content-Type: application/pdf');
header("Content-Disposition: attachment; filename*=UTF-8''".rawurlencode($pdf->filename));
echo $pdf->contents;
```

## Erori

Toate excepțiile implementează `Facturisimo\Exception\FacturisimoException`.

| Excepție | Când |
|---|---|
| `ValidationException` | câmpuri invalide: `$e->errors` = câmp → mesaje |
| `TotalMismatchException` | `expected_total` diferă de totalul calculat |
| `EfacturaDecisionRequiredException` | datele nu spun dacă factura merge în eFactura: trimite `efactura_required` |
| `BusinessRuleException` | o regulă refuză acțiunea (`$e->errorCode`, constantele `ErrorCode`) |
| `AuthenticationException`, `PermissionException`, `NotFoundException` | 401, 403, 404 |
| `ConflictException` | cheia a fost folosită pentru altă cerere sau prima cerere încă rulează |
| `RateLimitException` | prea multe cereri; `$e->retryAfter` = secunde |
| `ServerException`, `TransportException` | eroare a serviciului; rețea sau timeout |
| `UnexpectedResponseException` | răspuns reușit pe care biblioteca nu îl poate citi |
| `InvalidArgumentException` | apel greșit, nu s-a trimis nimic |

```php
use Facturisimo\Exception\FacturisimoException;

try {
    $invoice = $facturisimo->invoices->create($data, idempotencyKey: "order-{$orderId}");
} catch (FacturisimoException $e) {
    if ($e->isRetryable()) {
        // Reia mai târziu, dintr-o coadă, cu ACEEAȘI cheie și ACELEAȘI date.
    } else {
        // Datele sau configurarea trebuie schimbate: anunță administratorul.
    }
}
```

La erori de rețea, 409, 429 și 5xx, biblioteca reîncearcă singură, de cel mult 2 ori, citirile și cererile cu cheie de idempotență.
Celelalte (editare, ștergerea unei încasări, trimitere acum) se reiau singure doar la 429.

## Webhooks

```php
use Facturisimo\EfacturaStatus;
use Facturisimo\Exception\InvalidWebhookException;
use Facturisimo\Webhook;
use Facturisimo\WebhookEventType;

try {
    $event = Webhook::verify(
        file_get_contents('php://input'), // corpul brut; în Laravel: $request->getContent()
        $_SERVER['HTTP_FACTURISIMO_SIGNATURE'] ?? '',
        getenv('FACTURISIMO_WEBHOOK_SECRET'),
    );
} catch (InvalidWebhookException) {
    http_response_code(400);
    exit;
}

if ($event->type === WebhookEventType::EFACTURA_STATUS_CHANGED && $event->status === EfacturaStatus::REJECTED) {
    // $event->invoice->id, $event->errors
}

http_response_code(204);
```

Un eveniment poate ajunge de două ori sau în altă ordine: ține minte `$event->id` și compară `$event->createdAt`. Răspunde în cel mult
10 secunde; ce durează mai mult pui într-o coadă.

## Configurare

```php
$facturisimo = new Facturisimo(
    token: $token,
    maxRetries: 0,              // implicit 2
    maxRetryDelay: 5.0,         // cea mai lungă pauză înaintea unei reîncercări, secunde (implicit 10)
    httpClient: $psr18Client,   // implicit Guzzle, cu timeout de 30 s; al tău: cu timeout, fără redirect-uri
    requestFactory: $psr17Factory,
    streamFactory: $psr17Factory,
);
```

În teste, dă un client PSR-18 fals ca `httpClient`: nu pleacă nicio cerere reală.

## Securitate

Ai găsit o vulnerabilitate? Vezi [SECURITY.md](SECURITY.md).

## Licență

[MIT](LICENSE)
