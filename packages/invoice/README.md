![Moox Invoice](https://github.com/mooxphp/moox/raw/main/art/banner/record.jpg)

# Moox Invoice

Structured e-invoice entity for Laravel (ZUGFeRD/XRechnung-ready), with header/line allowances and charges.

## Features

-   EN 16931-ready structured invoice entity (header, lines, allowances/charges)
-   JSON party snapshots on the invoice (`seller`, `buyer`, `delivery`, `payment_means`) cast to typed value objects
-   Line-level delivery party snapshot (`delivery` JSON on `InvoiceLine`: name + address)
-   `InvoiceBuilder` with readonly draft objects for transactional persistence
-   Morph-linked `InvoiceAllowanceCharge` rows on invoice header and individual lines
-   UUID primary keys and soft deletes on `Invoice` and `InvoiceLine`
-   Host apps can swap model classes via config

This package is a pure entity layer — no Filament UI or admin screens. Billing workflows and the Filament resource live in [`moox/e-billing`](../e-billing).

## Requirements

See [Requirements](https://github.com/mooxphp/moox/blob/main/docs/Requirements.md).

## Installation

```bash
composer require moox/invoice
php artisan moox:install
```

Curious what the install command does? See [Installation](https://github.com/mooxphp/moox/blob/main/docs/Installation.md).

## Usage

Build a draft, then persist it with `InvoiceBuilder::build()` in a single database transaction:

```php
use Moox\Invoice\Support\ChargeDraft;
use Moox\Invoice\Support\En16931\Party;
use Moox\Invoice\Support\InvoiceBuilder;
use Moox\Invoice\Support\InvoiceDraft;
use Moox\Invoice\Support\InvoiceLineDraft;

$seller = Party::fromArray([
    'name' => 'Seller GmbH',
    'vat_id' => 'DE123456789',
    'address' => [
        'line1' => 'Hauptstr. 1',
        'city' => 'Berlin',
        'postal_code' => '10115',
        'country_code' => 'DE',
    ],
]);

$draft = new InvoiceDraft(
    invoice_number: 'INV-2026-001',
    invoice_date: '2026-06-01',
    document_type: '380',
    due_date: '2026-06-15',
    currency: 'EUR',
    customer_number: null,
    customer_reference: null,
    order_number: null,
    order_date: null,
    delivery_date: null,
    payment_terms: null,
    shipping_method: null,
    delivery_terms: null,
    net_total: 100.0,
    vat_rate: 19.0,
    vat_amount: 19.0,
    gross_total: 119.0,
    seller: $seller,
    buyer: null,
    delivery: null,
    payment_means: null,
    lines: [
        new InvoiceLineDraft(
            position: 1,
            unit: 'Stück',
            quantity: 1.0,
            description: 'Widget A',
            description_detail: null,
            article_number: 'ART-1',
            customs_tariff_number: null,
            unit_price: 100.0,
            line_total: 100.0,
            is_non_goods: false, // true for a line that bills or credits an amount, not an article
            delivery_date: null,
            delivery_note_number: null,
            deliveries: [], // list of ['date' => 'Y-m-d', 'delivery_note' => '...', 'quantity' => 1.0]
            order_number: null,
            order_date: null,
            delivery: null,
            charges: [],
        ),
    ],
    headerCharges: [
        new ChargeDraft(
            is_charge: false,
            amount: 10.0,
            reason_text: 'Header discount',
        ),
    ],
);

$invoice = (new InvoiceBuilder)->build($draft);
```

`InvoiceBuilder` creates the invoice, its lines, and all header/line allowance-charge rows. If the caller already has an active database transaction, it participates in that transaction instead of opening a nested one.

## EN 16931 value objects

Structured party, address, contact, and payment-means data for EN 16931 (ZUGFeRD/XRechnung) lives under `Moox\Invoice\Support\En16931\*` (e.g. `Party`, `Address`, `PaymentMeans`). The sub-namespace keeps short class names while preserving the standard as context; other standards can be added alongside later (e.g. a future `Peppol\` namespace).

All value objects are `readonly` and expose `fromArray(array $data): self` and `toArray(): array` for serialization. `Address::fromArray()` requires a country code (ready to emit / BR-57). `Party::fromArray()` reads its address as from a document (`Address::fromDocumentArray()`), so a stored buyer or seller party without a country can be read back; the country is enforced when the document is emitted. `Address::fromDocumentArray()` keeps an address as read, including an empty country; `hasCountry()` and `isEmpty()` describe that stored shape. `Address::normalizeCountryCode(string): string` trims and upper-cases a country code; `fromDocumentArray()` (so also `fromArray()`) and `toArray()` use it, so address country codes (BT-40, BT-55, BT-80) are read and stored upper case, also when parsed or corrected in lower case.

### `Address`

```php
public function __construct(
    public string $line1,
    public ?string $line2,
    public string $city,
    public string $postal_code,
    public ?string $subdivision,
    public string $country_code,
)
```

### `Contact`

```php
public function __construct(
    public string $name,
    public ?string $phone,
    public ?string $email,
)
```

### `Party`

```php
public function __construct(
    public string $name,
    public ?string $vat_id,
    public ?string $tax_number,
    public Address $address,
    public ?Contact $contact,
    public ?string $legal_registration_id = null,
    public ?string $additional_legal_information = null,
    public ?string $electronic_address = null,
)
```

`legal_registration_id` (seller BT-30, e.g. the commercial register number) and `additional_legal_information` (seller BT-33, e.g. register court and managing directors) are optional. `toArray()` includes them only when set; a delivery party never carries them.

`electronic_address` (seller BT-34, the e-mail address for the document, e.g. a shared mailbox) is optional and separate from the contact e-mail (BT-43). `toArray()` includes it only when set, so stored parties keep their shape; a delivery party never carries it.

### `BankAccount`

```php
public function __construct(
    public string $iban,
    public ?string $bic,
    public ?string $bank_name,
    public ?string $account_holder,
)
```

### `PaymentMeans`

```php
public function __construct(
    public ?string $payment_means_code,
    public array $bank_accounts, // list<BankAccount>
)
```

Also exposes `bankAccounts(): array` returning the bank-account list.

JSON columns on the models are cast via `PartyCast`, `DeliveryPartyCast`, `AddressCast`, and `PaymentMeansCast` in `Support\En16931\Casts\`.

## The Invoice Model

The `Invoice` model (`Moox\Invoice\Models\Invoice`) stores the invoice header. It extends `BaseItemModel`, uses UUID primary keys (`HasUuids`), and soft deletes.

### Attributes

-   `id` (uuid) - Primary key
-   `invoice_number` (string, indexed) - Invoice identifier
-   `invoice_date` (string) - Issue date
-   `document_type` (string) - EN 16931 document type code (e.g. `380` for invoice)
-   `due_date` (string, nullable) - Payment due date
-   `currency` (string, default: `EUR`) - ISO 4217 currency code
-   `customer_number` (string, nullable, indexed) - Buyer identifier assigned by the seller (EN 16931 **BT-46**); stored verbatim from the document
-   `supplier_number` (string, nullable, indexed) - Seller identifier (EN 16931 **BT-29**, printed Lieferanten-Nr.); stored verbatim from the document
-   `customer_reference` (string, nullable) - Reference the buyer asked to see on the document (EN 16931 **BT-10**); distinct from `customer_number`
-   `order_number` (string, nullable) - Associated order number
-   `order_date` (string, nullable) - Associated order date
-   `project_reference` (string, nullable) - The buyer's project identifier (EN 16931 **BT-11**)
-   `project_name` (string, nullable) - Name of that project
-   `delivery_date` (string, nullable) - Actual delivery date for the document (EN 16931 **BT-72**)
-   `delivery_note_number` (string, nullable) - Delivery note of the whole document (EN 16931 **BT-16**, despatch advice reference). Migration stub `add_delivery_note_number_to_invoices_table` (hosts must publish/run it). `InvoiceBuilder` writes it only when set
-   `payment_terms` (text, nullable) - Payment terms free text (EN 16931 **BT-20**)
-   `shipping_method` (string, nullable) - Shipping / delivery method as shown on the document
-   `delivery_terms` (string, nullable) - Delivery terms / freight bearer (e.g. ex works; free text; serialized as note in e-billing / ZUGFeRD layer; not payment terms)
-   `preceding_invoices` (json, nullable) - Preceding invoice references (EN 16931 **BG-3**: list of `{number, date}`, BT-25/BT-26)
-   `payment_discounts` (json, nullable) - Early-payment discount tiers (list of `{days, percent, base_amount, amount}`; `amount` is the printed discount amount, used for validation only and never transmitted)
-   `notes` (json, nullable) - Free-text notes (EN 16931 **BT-22**): list of `{text, subject_code}`, `subject_code` (BT-21, UNTDID 4451) is `null` when none. Cast by `InvoiceNotesCast`, which also reads rows that still hold plain strings. Migration stub `convert_invoice_notes_to_objects` (host: publish and run) rewrites stored string notes.
-   `seller` (json, nullable) - Seller party snapshot; cast to `Party` via `PartyCast`
-   `buyer` (json, nullable) - Buyer party snapshot; cast to `Party` via `PartyCast`
-   `delivery` (json, nullable) - Consignee party (name + address); cast to `Party` via `DeliveryPartyCast`. VAT identifier, tax number, and contact are not stored. A stored consignee may lack `country_code`; BR-57 is enforced at emission.
-   `payment_means` (json, nullable) - Payment instructions; cast to `PaymentMeans` via `PaymentMeansCast`
-   `net_total` (decimal 12,2, default: `0`) - Sum of line net amounts
-   `vat_rate` (decimal 5,2, default: `19.00`) - VAT rate percentage
-   `vat_amount` (decimal 12,2, default: `0`) - VAT amount
-   `gross_total` (decimal 12,2, default: `0`) - Gross total including VAT
-   `paid_amount` (decimal 12,2, nullable) - Amount already paid in advance (EN 16931 **BT-113**); the amount due (BT-115) is `gross_total - paid_amount`. Migration stub `add_paid_amount_to_invoices_table` (hosts must publish and run it). `InvoiceDraft::$paid_amount` (`?float`) fills it; `InvoiceBuilder` writes the column only when the draft sets it, so hosts without the column keep working. It can also be set on the stored invoice. Audited by default
-   `created_at` (datetime) - Creation timestamp
-   `updated_at` (datetime) - Last update timestamp
-   `deleted_at` (datetime, nullable) - Soft-delete timestamp
-   `scope` (string, nullable, indexed) - Moox scope column from `BaseItemModel`

### Relationships

-   `lines()` - `HasMany` `InvoiceLine`
-   `allowanceCharges()` - `MorphMany` `InvoiceAllowanceCharge` (`chargeable`)

## The InvoiceLine Model

The `InvoiceLine` model (`Moox\Invoice\Models\InvoiceLine`) stores a single invoice line item. It extends `BaseItemModel`, uses UUID primary keys (`HasUuids`), and soft deletes.

### Attributes

-   `id` (uuid) - Primary key
-   `invoice_id` (foreignUuid) - Parent invoice (`cascadeOnDelete`)
-   `position` (integer, default: `0`) - Line position / sequence
-   `unit` (string) - Unit of measure label (BT-130)
-   `unit_code` (string, nullable) - UN/ECE Rec 20 unit code (BT-130)
-   `quantity` (decimal 12,3, default: `0`) - Quantity
-   `description` (text, nullable) - Short line description
-   `description_detail` (text, nullable) - Extended line description
-   `article_number` (string, nullable) - Seller article / SKU (BT-155)
-   `buyer_article_number` (string, nullable) - Buyer article number (BT-156). Migration stub `add_buyer_article_number_to_invoice_lines_table` (hosts must publish/run it). `InvoiceBuilder` writes it only when set, so a host without the column keeps working.
-   `origin_country` (string 2, nullable) - Country of origin as ISO 3166-1 alpha-2 code (EN 16931 **BT-159**). Migration stub `add_origin_country_to_invoice_lines_table` (hosts must publish/run it). `InvoiceBuilder` writes it only when set. The model stores it trimmed and upper case (`InvoiceLine::originCountry()` set-mutator), an empty value as `null`, also for review corrections (`cn` → `CN`)
-   `customs_tariff_number` (string, nullable) - Customs tariff number
-   `unit_price` (decimal 12,2, default: `0`) - Net unit price
-   `line_total` (decimal 12,2, default: `0`) - Net line total
-   `is_non_goods` (boolean, default: `false`) - Line bills or credits an amount, not an article (for example refunded packaging or a lump sum). Set explicitly, never derived. Migration stub `add_is_non_goods_to_invoice_lines_table` (hosts must publish/run it).
-   `delivery` (json, nullable) - Line consignee party (name + address); cast to `Party` via `DeliveryPartyCast`. VAT identifier, tax number, and contact are not stored. A stored consignee may lack `country_code`; BR-57 is enforced at emission.
-   `delivery_date` (string, nullable) - Delivery date
-   `delivery_note_number` (string, nullable) - Delivery note reference
-   `deliveries` (json, nullable) - Partial deliveries of the line: list of `{date, delivery_note, quantity}` (`date` as `Y-m-d`); `null` when the line was delivered at once. Cast as `array`. Migration stub `add_deliveries_to_invoice_lines_table` (hosts must publish/run it).
-   `order_number` (string, nullable) - Line order number
-   `order_date` (string, nullable) - Line order date
-   `created_at` (datetime) - Creation timestamp
-   `updated_at` (datetime) - Last update timestamp
-   `deleted_at` (datetime, nullable) - Soft-delete timestamp
-   `scope` (string, nullable, indexed) - Moox scope column from `BaseItemModel`

### Relationships

-   `invoice()` - `BelongsTo` `Invoice`
-   `allowanceCharges()` - `MorphMany` `InvoiceAllowanceCharge` (`chargeable`)

## The InvoiceAllowanceCharge Model

The `InvoiceAllowanceCharge` model (`Moox\Invoice\Models\InvoiceAllowanceCharge`) stores a document-level or line-level allowance or charge. It extends plain `Illuminate\Database\Eloquent\Model` with an auto-incrementing bigInteger primary key — appropriate for a child morph row rather than a top-level entity. No UUIDs, no soft deletes.

### Attributes

-   `id` (bigInteger) - Auto-increment primary key
-   `chargeable_type` (uuid morph) - Parent model class (`Invoice` or `InvoiceLine`)
-   `chargeable_id` (uuid morph) - Parent model primary key
-   `is_charge` (boolean) - `true` for a charge, `false` for an allowance (discount)
-   `amount` (decimal 12,2) - Allowance/charge amount
-   `reason_code` (string, nullable) - EN 16931 reason code
-   `reason_text` (string, nullable) - Human-readable reason
-   `base_amount` (decimal 12,2, nullable) - Base amount for percentage calculation
-   `percentage` (decimal 5,2, nullable) - Percentage rate
-   `created_at` (datetime) - Creation timestamp
-   `updated_at` (datetime) - Last update timestamp
-   `scope` (string, nullable, indexed) - Moox scope column

### Relationships

-   `chargeable()` - `MorphTo` parent (`Invoice` or `InvoiceLine`)

## Configuration

Published config: `config/invoice.php`.

| Key | Default class |
|-----|---------------|
| `models.invoice` | `Moox\Invoice\Models\Invoice` |
| `models.invoice_line` | `Moox\Invoice\Models\InvoiceLine` |
| `models.invoice_allowance_charge` | `Moox\Invoice\Models\InvoiceAllowanceCharge` |

Override these entries to swap in custom model implementations; `InvoiceModels` and `InvoiceBuilder` resolve classes from this map.

### Audit

moox/audit is optional (a composer `suggest`). When it is installed, `InvoiceServiceProvider` registers the invoice, its lines and its allowances and charges with it at boot, using log name `invoice`. Invoice lines and allowances/charges are audited too.

| Key | Default | Description |
|-----|---------|-------------|
| `audit.enabled` | `true` | Register the models with moox/audit. Auditing is also off when moox/audit's own `audit.enabled` is `false`. |
| `audit.models` | Invoice, InvoiceLine, InvoiceAllowanceCharge | Per package model: `log_name` and the audited `attributes`. |

The keys of `audit.models` are the package models; when `models.*` points to a subclass, the subclass is audited in its place. Override per model in the host's `config/audit.php`.

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Security

Please review [our security policy](https://github.com/mooxphp/moox/security/policy) on how to report security vulnerabilities.

## Credits

Thanks to so many [people for their contributions](https://github.com/mooxphp/moox#contributors) to this package.

## License

The MIT License (MIT). Please see [our license and copyright information](https://github.com/mooxphp/moox/blob/main/LICENSE.md) for more information.
