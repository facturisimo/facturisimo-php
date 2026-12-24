# facturisimo-php — CLAUDE.md

Clientul PHP oficial pentru API-ul REST Facturisimo (`facturisimo/facturisimo-php`, namespace `Facturisimo\`). E o bibliotecă
**publică**, instalată cu Composer în aplicațiile altora.

## Reguli

- **Totul aici e public** (cod, teste, acest fișier, istoricul git): fără tokenuri sau date reale, fără numele aplicațiilor care o
  folosesc, fără detalii interne ale aplicației Facturisimo.
- **Tokenul nu apare nicăieri în clar:** `SensitiveParameterValue`, fără redirect-uri, doar `https`; `TransportException` nu păstrează excepția
  clientului HTTP, pentru că aceea ține cererea cu tot cu antetul `Authorization`.
- **Sursa de adevăr e API-ul**, prin fișierele din `tests/Fixtures/contract/`. Nu ghici câmpuri sau reguli.
- **PHP 8.2+**: fără sintaxă mai nouă (constante tipate, property hooks, `new X()->y()`, `array_any`). Fără framework și fără
  dependențe de runtime în afara interfețelor PSR; Guzzle e doar sugerat (7.8+ și 8).
- `declare(strict_types=1)`, clase `final`, proprietăți `readonly`, PHPStan `max` fără baseline. Codul și PHPDoc-ul în engleză,
  README-ul în română („tu”).
- Commit, push, tag și publicare: doar utilizatorul.

## Structura

| | |
|---|---|
| `src/Facturisimo.php` | intrarea: configurarea și resursele |
| `src/Resource/` | câte o clasă per resursă a API-ului; câmpurile cererilor sunt array shapes în PHPDoc, cu numele din API |
| `src/Model/` | răspunsurile, ca obiecte `readonly` cu `fromData()`; `raw` = obiectul primit |
| `src/Http/Transport.php` | singurul loc care trimite cereri: autentificare, JSON, reîncercări, erori |
| `src/Webhook.php` | verificarea semnăturii |
| `src/Exception/` | `ApiException::fromResponse()` alege clasa după `code`, apoi după status |
| `src/Internal/` | clase `@internal`, fără promisiune de compatibilitate |

## Decizii care nu se schimbă din greșeală

- **`idempotencyKey` e obligatorie și o dă apelantul.** Niciodată generată de bibliotecă: după o oprire a procesului, o cheie nouă ar
  emite a doua factură.
- **Reîncercări automate** (rețea, 409, 429, 5xx) doar la GET și la POST cu cheie, cu același corp; restul doar la 429, când cererea nu a rulat.
- **Toleranță la noutăți:** câmpurile necunoscute se ignoră (rămân în `raw`), iar stările sunt `string` + constante, nu enum-uri: o valoare
  nouă în API nu are voie să strice aplicațiile deja instalate.
- **Sume și cantități ca string**, `float` refuzat înainte de trimitere. Datele rămân string `Y-m-d`, momentele sunt `DateTimeImmutable`.
- Tokenul nu apare în `var_dump()` sau în mesajele excepțiilor; adresa de bază doar `https` (excepție `localhost`).

## Când se schimbă API-ul

1. Copiază contractul nou din aplicația Facturisimo în `tests/Fixtures/contract/`: `openapi.json`, `webhooks.md`, `requests/`, `responses/`.
2. Rulează testele. `ContractTest` pică pentru: operație sau parametru nou, câmp nou în cereri ori răspunsuri, valoare nouă de stare,
   cod de eroare nou, eveniment webhook nou. **Nu prinde** regulile schimbate fără câmpuri noi (limite, ce e obligatoriu, sensul unui câmp)
   și nici câmpurile noi din `data`-ul unui eveniment webhook: pe acelea le verifici în documentația API.
3. Adaptează resursa / modelul / constantele, testele și README-ul.
4. Compatibilitate: un câmp nou în răspuns e adăugat **nullable** (serverul poate fi mai vechi decât biblioteca). Un parametru nou de
   constructor sau de metodă se adaugă la final, opțional.
5. Spune în raport ce fel de versiune cere schimbarea (patch / minor / major; în `0.x`, o schimbare incompatibilă = minor).
   `Facturisimo::VERSION` se schimbă doar la publicare, odată cu tag-ul.

## Comenzi

PHP rulează în containere, din rădăcina pachetului:

```bash
podman run --rm -v "$PWD":/app -w /app docker.io/library/php:8.2-cli vendor/bin/pint
podman run --rm -v "$PWD":/app -w /app docker.io/library/php:8.2-cli php -d memory_limit=1G vendor/bin/phpstan analyse
podman run --rm -v "$PWD":/app -w /app docker.io/library/php:8.2-cli vendor/bin/phpunit
```

Testele rulează pe cea mai veche versiune acceptată (8.2); înainte de publicare și pe cea mai nouă. Dependențele de dezvoltare se instalează
pentru PHP 8.2, deși containerul Composer are PHP mai nou:

```bash
podman run --rm -v "$PWD":/app -w /app docker.io/library/composer:2 sh -c 'composer config platform.php 8.2.0 && composer update; composer config --unset platform'
```

`composer.lock` nu intră în git (e o bibliotecă). Testele nu fac cereri reale: `Tests\Support\FakeHttpClient`.
