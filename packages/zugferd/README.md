![Moox Zugferd](https://github.com/mooxphp/moox/raw/main/art/banner/record.jpg)

# Moox Zugferd

Moox Zugferd converts invoice data implementing `ZugferdInvoice` into valid ZUGFeRD / XRechnung XML (EN 16931) and can embed that XML into invoice PDFs as PDF/A-3 ZUGFeRD documents. It builds on [horstoeko/zugferd](https://github.com/horstoeko/zugferd). For a visual check of generated XML, see [horstoeko/zugferdvisualizer](https://github.com/horstoeko/zugferdvisualizer).

## Features

<!--features-->

- `ZugferdConverter::convert()` — XML string from any `ZugferdInvoice` implementor
- `convertToFile()` — writes `{output_path}/{invoiceNumber}.xml`
- `mergePdfWithXml()` — PDF/A-3 binary with embedded XML; optional `qpdf` decrypt (output is unencrypted); PDF Title via `config('zugferd.pdf_title_template')` / `pdf_title_templates` (default `Seller : Invoice {id}`)
- `extractXmlFromPdf()` — read embedded XML from a hybrid PDF for validation
- Contract interfaces for invoices, lines, addresses, bank accounts, and allowance/charges
- Concrete `AllowanceCharge` DTO for tests and simple consumers
- Required profile key on convert: MINIMUM, BASIC, EN16931, EXTENDED, XRECHNUNG (unknown keys throw)
- Optional `deliveryDate` on invoice (BT-72 via `setDocumentSupplyChainEvent`) and on lines (line billing period with start=end for non-EXTENDED profiles, line actual delivery for EXTENDED); profile key selects the line-date carrier; no header invoicing period (BG-14) is derived from delivery dates
- Optional `supplierNumber` (BT-29; emit via `addDocumentSellerId` when non-empty, omit when empty/whitespace), `shipToName` / `shipToAddress` on invoice and lines (BG-13 via `setDocumentShipTo` / `setDocumentShipToAddress`); address is omitted when country is empty; ship-to tax registration and contact are never emitted
- Omit duplicate ShipTo when name + postal fingerprint equals buyer (street, street2, postal code, country; city excluded; keep BT-72); VAT **K** still emits BG-15 (buyer postal OK). Promote shared distinct line ship-to when header empty; else BT-127 notes. Line `itemAttributes` / `itemClassifications` → BG-32 / BT-158; trade refs BT-13 / BT-16 (common line DN fallback) / BT-132 (`purchaseOrderLineReference`); line allowance/charges. `purchaseOrderDate` is never OrderReference IssueDate (UBL-CR-018)
- Optional `precedingInvoices` on invoice (BG-3): one `ram:InvoiceReferencedDocument` per entry (IssuerAssignedID + optional FormattedIssueDateTime)
- Optional `projectReference` / `projectName` on invoice: BT-11 project reference as `SpecifiedProcuringProject`; without a name the CII-required `Name` is `Project Reference`
- Optional `paymentDiscounts` on invoice (early-payment discount tiers): on the XRECHNUNG profile one `#SKONTO#TAGE=…#PROZENT=…#[BASISBETRAG=…#]` line per tier in BT-20, ahead of the free-text payment terms; other profiles write the payment terms text as given; XRECHNUNG requires payment terms text; a payment terms line starting with `#` loses its leading `#` on every profile
- `customerEmail` on invoice (BT-49, buyer electronic address, `schemeID="EM"`): an e-mail address; without one BT-49 is left out (XRECHNUNG then fails KoSIT rule PEPPOL-EN16931-R010, there is no fallback value)
- Payment reference (BT-83) is always the invoice number (BT-1, as given); buyer reference (BT-10) is `customerReference`, else `customerNumber`; the buyer identifier (BT-46) is `customerNumber` whenever it is non-empty, and only on XRECHNUNG padded with `N/A` (BR-DE-15), otherwise left out when empty

<!--/features-->

## Responsibility Boundaries

- `moox/zugferd` owns XML generation and PDF/A-3 embedding from `ZugferdInvoice` contracts.
- `moox/e-billing` orchestrates the pipeline and adapts `moox/invoice` models via `ZugferdInvoiceAdapter` (`GenerateArtifactJob`).
- `moox/kosit-validator` validates XML produced here; validation does not live in this package.
- `moox/pdf-parser` extracts PDF text upstream; this package does not parse PDF text.
- **Composer does not require `moox/e-billing`** — only `moox/core` and `horstoeko/zugferd`. E-billing is an optional peer at runtime.

## Requirements

| Package / tool | Purpose |
|----------------|---------|
| `moox/core` | Moox service provider |
| `horstoeko/zugferd` | Document builder and PDF merger |
| `qpdf` (optional) | Decrypt input PDFs when `mail-inbox.zugferd.pdf_password` is set |
| Invoice DTO implementor | e.g. `Moox\EBilling\Adapters\ZugferdInvoiceAdapter` or test fixtures |

See [Requirements](https://github.com/mooxphp/moox/blob/main/docs/Requirements.md).

## Installation

```bash
composer require moox/zugferd
php artisan moox:install
```

Curious what the install command does? See [Installation](https://github.com/mooxphp/moox/blob/main/docs/Installation.md).

Optionally publish configuration:

```bash
php artisan vendor:publish --tag=zugferd-config
```


## Screenshot

![Moox Zugferd](https://github.com/mooxphp/moox/raw/main/art/screenshots/record.jpg)

## Usage

Resolve `Moox\Zugferd\ZugferdConverter` from the container.

### Generate XML

```php
use Moox\Zugferd\ZugferdConverter;

$xml = app(ZugferdConverter::class)->convert($invoice, 'EN16931');
```

`$invoice` must implement `Moox\Zugferd\Contracts\ZugferdInvoice`.

### E-billing adapter

```php
use Moox\EBilling\Adapters\ZugferdInvoiceAdapter;

$xml = app(ZugferdConverter::class)->convert(new ZugferdInvoiceAdapter($invoiceModel), 'EN16931');
```

`GenerateArtifactJob` calls the e-billing gateway, which delegates to `ZugferdConverter` with this adapter.

### Write XML to disk

```php
$path = app(ZugferdConverter::class)->convertToFile($invoice, 'EN16931');
// Default directory: config('zugferd.output_path')
```

### Merge into a ZUGFeRD PDF

```php
$pdfBinary = app(ZugferdConverter::class)->mergePdfWithXml('/path/to/invoice.pdf', $xml, '380');
```

`GenerateArtifactJob` uses this during hybrid artifact generation (before KOSIT validation).

**Password-protected PDFs:** reads `config('mail-inbox.zugferd.pdf_password')`. When set, runs `qpdf --decrypt` before merge. The merged deliverable is **not** re-encrypted (PDF/A-3 requirement).

## Contract interfaces

All contracts use PHP 8.4 property hooks (`public type $name { get; }`). Implementors expose the required properties.

### `ZugferdInvoice`

Header, parties, totals, `lines`, `bankAccounts`, and `allowanceCharges`.

**Required for conversion (throws `IncompleteInvoiceException` when missing):**

- Non-null `supplierAddress` and `customerAddress`
- Non-empty trimmed `supplierEmail` (seller contact e-mail, BT-43; also the BT-34 fallback)
- Non-empty seller country (`supplierAddress` country, BT-40); otherwise `Missing required field: supplierAddress country (BT-40).`
- Non-empty buyer country (`customerAddress` country, BT-55); otherwise `Missing required field: customerAddress country (BT-55).`
- Consistent tax figures: for VAT category `S` with a rate above 0 and a non-zero net total the `vatAmount` must not be 0, and `grossTotal` must equal `netTotal + vatAmount` (tolerance below 0.005); otherwise `Inconsistent VAT: ...` / `Inconsistent totals: ...`
- Non-empty `bankAccounts` with non-empty IBAN on each account

**Other notable fields:** `documentType` (credit note when value contains `gutschrift` → type code `381`, else `380`), `paymentMeansCode` (default `58`), `dueDate` / `paymentTerms`, `supplierNumber` (BT-29; emit via `addDocumentSellerId` when non-empty), `supplierLegalRegistrationId` (BT-30; `SpecifiedLegalOrganization/ID`, e.g. the commercial register number), `supplierAdditionalLegalInformation` (BT-33; `SellerTradeParty/Description`, e.g. register court and managing directors; BT-30 and BT-33 are not emitted when null or blank), `deliveryDate` (BT-72), `documentNotes` (BT-22; each entry is a string or `{text, subject_code}`, where `subject_code` is written as BT-21 and must be a UNTDID 4451 code, otherwise the converter throws `InvalidArgumentException`), `purchaseOrderReference` (BT-13), `despatchAdviceReference` (BT-16; when empty, the converter may fill it from a delivery note shared by all lines), `supplierElectronicAddress` (BT-34, scheme `EM`; when empty, `supplierEmail` is used), `supplierPhone` (BT-42), `agent` (BT-41), `purchaseOrderDate` (unstructured notes only — never OrderReference IssueDate), `shipToName` / `shipToAddress` (BG-13; address requires a country; omitted when equal to buyer unless VAT **K**), `precedingInvoices` (BG-3: `list<array{number, date}>`, BT-25/BT-26 — one `InvoiceReferencedDocument` per entry), `paymentDiscounts` (`list<array{days: int, percent: float, base_amount: ?float}>`; one `#SKONTO#` line per tier in BT-20 on the XRECHNUNG profile only, `BASISBETRAG` only when `base_amount` is set; tiers need a non-empty `paymentTerms` on every profile, otherwise `IncompleteInvoiceException`), `customerEmail` (BT-49, e-mail address written with `schemeID="EM"`; omitted when null or blank; **required for a document to pass KoSIT on XRECHNUNG**), `customerReference` / `customerNumber` (BT-10, see above), `vatCategoryCode`, `vatRate`, `netTotal`, `vatAmount`, `grossTotal`, `paidAmount` (BT-113, amount already paid in advance, `?float`; written as `TotalPrepaidAmount`, and the amount due BT-115 becomes `grossTotal - paidAmount` per BR-CO-16; null or 0 is not emitted and BT-115 is the gross total).

### `ZugferdInvoiceLine`

`position`, `description`, `descriptionDetail`, `articleNumber` (BT-155), `buyerArticleNumber` (BT-156, `BuyerAssignedID`; not emitted when null or blank), `unitPrice`, `quantity`, `unit` / `unitCode`, `lineTotal`, `deliveryDate`, `originCountry` (BT-159, ISO 3166-1 alpha-2, `OriginTradeCountry/ID`; not emitted when null or blank), `shipToName` / `shipToAddress`, `purchaseOrderLineReference` (BT-132), `orderDocumentReference` (divergent PO document → BT-127), `deliveryNoteNumber`, `partialDeliveries` (`list<array{date, delivery_note, quantity}>`; empty for a line delivered at once), `purchaseOrderDate` (line note only), `itemAttributes` (BG-32), `itemClassifications` (BT-158), `allowanceCharges`.

### `ZugferdAddress`

`street`, `addressLine2`, `addressLine3`, `zip`, `city`, `country` — mapped to horstoeko address lines via `buildAddressLines()`.

### `ZugferdBankAccount`

`iban` (required), `bic`, `bankName` (unused by converter), `accountHolder` (falls back to `supplierName`).

### `ZugferdAllowanceCharge`

`isCharge`, `amount`, `reasonCode`, `reasonText`. `basisAmount` and `percentage` are on the contract but ignored by the converter. Items with `amount` 0 are skipped; negative amounts are emitted with their sign.

### `AllowanceCharge` data class

`Moox\Zugferd\Data\AllowanceCharge` is a readonly concrete implementor for tests and simple use cases.

## The ZugferdConverter Service

Class: `Moox\Zugferd\ZugferdConverter` (singleton in `ZugferdServiceProvider`).

| Method | Returns | Description |
|--------|---------|-------------|
| `convert(ZugferdInvoice $invoice, string $profileKey): string` | XML string | Builds horstoeko document; required `$profileKey` selects how line `deliveryDate` is emitted (line period vs line actual delivery); `getContentSafely()` mitigates stream-resource warnings |
| `convertToFile(ZugferdInvoice $invoice, string $profileKey, ?string $outputPath = null): string` | File path | Writes `{outputPath}/{invoiceNumber}.xml` |
| `mergePdfWithXml(string $pdfPath, string $xml, ?string $documentTypeCode = null): string` | PDF binary | Optional qpdf decrypt → merge (unencrypted output); Title from `resolvePdfTitleTemplate($documentTypeCode)` |
| `__construct(ZugferdNoteLabels $noteLabels = new EnglishNoteLabels)` | — | Optional BT-127 line-note label source; defaults to `Support\EnglishNoteLabels` |
| `resolvePdfTitleTemplate(?string $documentTypeCode = null): string` | Title sprintf template | `pdf_title_templates[$code]` or `pdf_title_template` / `PDF_TITLE_TEMPLATE` |
| `extractXmlFromPdf(string $absolutePdfPath): string` | XML string | Embedded XML from hybrid PDF |

### Profile map

| Config value | horstoeko constant |
|--------------|-------------------|
| `MINIMUM` | `PROFILE_MINIMUM` |
| `BASIC` | `PROFILE_BASIC` |
| `EN16931` | `PROFILE_EN16931` |
| `EXTENDED` | `PROFILE_EXTENDED` |
| `XRECHNUNG` | `PROFILE_XRECHNUNG_3` |

Callers must pass an explicit profile key (`MINIMUM`, `BASIC`, `EN16931`, `EXTENDED`, `XRECHNUNG`); unknown keys throw. Pipeline defaults live in `e-billing.default.profile` when using `moox/e-billing`.

BT-23 (business process): left to horstoeko profile defaults — Peppol URI on `XRECHNUNG` (`PROFILE_XRECHNUNG_3`); omitted for `EN16931` hybrids. The converter does not force Peppol BT-23 on every profile.

### Unit codes (`mapUnitCode`)

| Input | UN/ECE |
|-------|--------|
| `Stück` | `C62` |
| `Meter` | `MTR` |
| `Liter` | `LTR` |
| `kg` | `KGM` |
| `Satz` | `SET` |
| `Pauschal` | `LS` |
| default | `C62` |

## Exceptions

| Class | When |
|-------|------|
| `Moox\Zugferd\Exceptions\IncompleteInvoiceException` | Missing supplier/customer address, supplier email, or valid bank accounts |
| `\RuntimeException` | Failed to read merged temp PDF |

## Configuration
File: `config/zugferd.php`

| Key | Env | Default | Notes |
|---|---|---|---|
| `output_path` | — | `storage/app/private/zugferd` | `convertToFile()` only |
| `pdf_title_template` | — | `%3$s : %2$s %1$s` | Default PDF Title sprintf template (horstoeko: `%1$s` invoice id, `%2$s` doc type name, `%3$s` seller, `%4$s` date) |
| `pdf_title_templates` | — | `[]` | Optional map of UN/CEFACT document type code → Title template; selected when `mergePdfWithXml(..., $documentTypeCode)` is passed |

`ZugferdConverter::resolvePdfTitleTemplate(?string $documentTypeCode)` picks the map entry or falls back to `pdf_title_template` / `PDF_TITLE_TEMPLATE`.

### Note labels (BT-127)

Line notes (purchase order, order date, despatch advice, consignee) carry a text label, and the order date is written in the note text. The converter takes both from `Moox\Zugferd\Contracts\ZugferdNoteLabels` (`date()` writes a Y-m-d date and `quantity(float)` writes a quantity; the default returns the date unchanged and writes a quantity with up to three decimals, no trailing zeros, and `.` as separator). The default, `Support\EnglishNoteLabels`, keeps the previous English strings and is bound with `bindIf` in `ZugferdServiceProvider`. Bind your own implementation to emit these labels in the invoice language:

```php
$this->app->bind(\Moox\Zugferd\Contracts\ZugferdNoteLabels::class, MyNoteLabels::class);
```

`legalRegistration()` returns the label in front of the seller's legal registration ID (BT-30) in the `REG` note (BT-22 with subject code BT-21 `REG`); the default returns `Commercial register number`. The converter adds neither `REG` note when the document already has a note with subject code `REG`.

**Partial deliveries.** A line with `partialDeliveries` gets a line period (BG-26) from the earliest to the latest date among the line `deliveryDate` and the partial dates. Its BT-127 note lists each part as `<despatch advice label>: <note> (<date>, <quantity> <unit>)`, joined by `; `, instead of the single despatch advice fragment. The header despatch advice (BT-16, common line delivery note) also considers the partial delivery notes, so it is omitted when they differ.

**Cross-package config:** `mail-inbox.zugferd.pdf_password` — read in `mergePdfWithXml()` only.

## Running tests

From the monorepo root:

```bash
php vendor/bin/pest packages/zugferd/tests
```

Unit tests cover `resolvePdfTitleTemplate()` (default vs per-code map vs fallback) and `ShipToPartyEquality`. Delivery-date, omit-duplicate ShipTo, promote/BT-127, BG-32/BT-158, and trade-ref XML coverage lives in `moox/e-billing` (`ZugferdOmitDuplicateConsigneeXmlTest` and related adapter tests). Full `mergePdfWithXml()` / `convertToFile()` PDF round-trips are not covered in this package.

## See also

- [Moox EBilling](../e-billing/README.md) — `ZugferdInvoiceAdapter`, `GenerateArtifactJob`
- [Moox KositValidator](../kosit-validator/README.md) — validates generated XML
- [Moox PdfParser](../pdf-parser/README.md) — upstream PDF text extraction
- [Moox documentation](https://moox.org/docs/zugferd)
- [Architecture](docs/ARCHITECTURE.md)

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Security

Please review [our security policy](https://github.com/mooxphp/moox/security/policy) on how to report security vulnerabilities.

## Credits

Thanks to so many [people for their contributions](https://github.com/mooxphp/moox#contributors) to this package.

## License

The MIT License (MIT). Please see [our license and copyright information](https://github.com/mooxphp/moox/blob/main/LICENSE.md) for more information.
