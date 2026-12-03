<?php

use Moox\EBilling\Models\EbillingAttribution;
use Moox\EBilling\Models\EbillingDeliveryAttempt;
use Moox\EBilling\Models\EbillingDocument;
use Moox\EBilling\Models\EbillingSetting;
use Moox\EBilling\Resources\CreditNoteResource;
use Moox\EBilling\Resources\InvoiceResource;
use Moox\EBilling\Support\EbillingActivityAttributeLabels;
use Moox\EBilling\Support\InvoiceActivitySubjectLabel;
use Moox\Invoice\Models\Invoice;
use Moox\KositValidator\Models\KositValidatable;
use Moox\KositValidator\Models\KositValidation;
use Moox\KositValidator\Resources\KositValidationResource;
use Moox\VeraPdf\Models\VeraPdfValidatable;
use Moox\VeraPdf\Models\VeraPdfValidation;
use Moox\VeraPdf\Resources\VeraPdfValidationResource;

/*
|--------------------------------------------------------------------------
| Moox Configuration
|--------------------------------------------------------------------------
|
| This configuration file uses translatable strings. If you want to
| translate the strings, you can do so in the language files
| published from moox_core. Example:
|
| 'trans//core::core.all',
| loads from common.php
| outputs 'All'
|
*/

return [

    /*
    |--------------------------------------------------------------------------
    | Invoice parser
    |--------------------------------------------------------------------------
    |
    | The PDF → Invoice DTO parser. The package ships none because the layout is
    | host-specific; set this to a class implementing
    | Moox\EBilling\Contracts\InvoiceParserInterface. When null, the parser is left
    | unbound and resolving the EBilling service fails fast with a clear error.
    |
    */

    'parser' => null,

    /*
    |--------------------------------------------------------------------------
    | Default format + hybrid profile
    |--------------------------------------------------------------------------
    |
    | Single default preference when the recipient port returns null.
    | - format: FormatRegistry key (xrechnung|zugferd|factur-x)
    | - profile: library profile baked into zugferd/factur-x definitions
    |   (must be listed in allowed_profiles). XRechnung always uses XRECHNUNG
    |   and ignores profile here.
    | The document freezes format + profile at generation (when xml_storage_path is set).
    |
    */

    'default' => [
        'format' => 'zugferd',
        'profile' => 'EN16931',
    ],

    /*
    |--------------------------------------------------------------------------
    | Allowed hybrid profiles
    |--------------------------------------------------------------------------
    |
    | EN 16931 conformance levels a recipient preference may request for
    | zugferd / factur-x. XRechnung never takes a preference profile (registry
    | bakes in XRECHNUNG). EXTENDED / MINIMUM / BASIC are refused until a later
    | ticket expands this list. Effective profile = preference.profile
    | ?? FormatDefinition.profile (from default.profile for hybrids).
    |
    */

    'allowed_profiles' => ['EN16931'],

    /*
    |--------------------------------------------------------------------------
    | Identical-content duplicate notifications
    |--------------------------------------------------------------------------
    |
    | Mail ingest has no logged-in user. Database notifications go to
    | notify_emails when set. Empty list = every user who can access the
    | panel. panel_id null uses Filament's default panel.
    |
    */

    'identical_duplicate' => [
        'panel_id' => env('EBILLING_IDENTICAL_DUPLICATE_PANEL'),
        'notify_emails' => [
            // 'ops@example.com',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Duplicate document-number comparison scope
    |--------------------------------------------------------------------------
    |
    | Controls when two documents with the same invoice_number + document_type
    | count as a collision (review / identical-content discard).
    |
    | global (default) — collide across the whole installation. Use when you
    | have a single issuing party (one seller VAT) or number ranges never
    | overlap between sellers.
    |
    | issuer — also require the same seller VAT id (BT-31). Switch to this when
    | several suppliers can reuse the same number for different issuers; then
    | seller A's "2024-001" does not collide with seller B's "2024-001". Blank /
    | missing VAT ids only collide with other blank / missing VAT ids.
    |
    */

    'duplicate_number' => [
        'scope' => env('EBILLING_DUPLICATE_NUMBER_SCOPE', 'global'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Manual uploads
    |--------------------------------------------------------------------------
    |
    | Internal admin uploads for documents that never enter the mailbox flow.
    | Enabled per resource via resources.*.manual_upload.enabled. The bulk
    | upload (several files in one act, each its own document) is enabled per
    | resource via resources.*.manual_upload.bulk_enabled and needs the single
    | upload of that resource.
    |
    */

    'manual_upload' => [
        'source_disk' => env('EBILLING_MANUAL_SOURCE_DISK', 'local'),
        'source_path' => env('EBILLING_MANUAL_SOURCE_PATH', 'ebilling/manual-uploads/source'),
        'max_size_kb' => (int) env('EBILLING_MANUAL_MAX_SIZE_KB', 20480),
        'bulk_max_files' => (int) env('EBILLING_MANUAL_UPLOAD_BULK_MAX_FILES', 50),
    ],

    'letterhead' => [
        'default' => [
            'label' => 'Default letterhead',
            'pdf_path' => env('EBILLING_MANUAL_DEFAULT_LETTERHEAD_PDF', ''),
            'offset_x_mm' => (float) env('EBILLING_LETTERHEAD_OFFSET_X_MM', 0),
            'offset_y_mm' => (float) env('EBILLING_LETTERHEAD_OFFSET_Y_MM', 0),
        ],
        'by_seller' => [
            // '655371' => [
            //     'label' => 'HECO seller-specific letterhead',
            //     'pdf_path' => env('EBILLING_MANUAL_LETTERHEAD_655371_PDF', ''),
            //     'offset_x_mm' => (float) env('EBILLING_LETTERHEAD_655371_OFFSET_X_MM', 0),
            //     'offset_y_mm' => (float) env('EBILLING_LETTERHEAD_655371_OFFSET_Y_MM', 0),
            // ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | qpdf binary (letterhead overlay preprocessing)
    |--------------------------------------------------------------------------
    |
    | Used to rewrite encrypted or FPDI-unreadable PDFs before underlay merge.
    | Leave empty to rely on qpdf on PATH (Homebrew: /opt/homebrew/bin/qpdf).
    |
    */

    'qpdf' => [
        'binary_path' => env('EBILLING_QPDF_PATH', env('QPDF_PATH', '')),
    ],

    /*
    |--------------------------------------------------------------------------
    | Send visual copy with XRechnung mail
    |--------------------------------------------------------------------------
    |
    | When true (default), the human-readable copy PDF is attached alongside the
    | XRechnung XML. The copy is always produced and downloadable in the portal;
    | this flag only gates the mail attachment. Overridable per recipient via
    | `RecipientPreferences::$sendVisualCopy` (RecipientPreferenceResolver port);
    | without a preference this config default applies.
    |
    */

    'send_visual_copy' => true,

    /*
    |--------------------------------------------------------------------------
    | XRechnung copy PDF marking (§14c)
    |--------------------------------------------------------------------------
    |
    | Always produced for XRechnung. send_visual_copy only gates outbound mail.
    | `term` is stamped as a single soft diagonal watermark when the copy PDF is generated.
    | `notice` is kept for config compatibility and is not rendered on the PDF.
    |
    */

    'copy_pdf' => [
        'term' => env('EBILLING_COPY_PDF_TERM', 'Kopie'),
        'notice' => env(
            'EBILLING_COPY_PDF_NOTICE',
            'Die elektronische XRechnung (XML) ist das maßgebliche Original. Dieses PDF ist nur eine bildliche Kopie und keine weitere Rechnung.',
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Allowed BT-3 document type codes (UNTDID 1001)
    |--------------------------------------------------------------------------
    |
    | DocumentTypeCodeResolver only accepts these codes. Anything else throws
    | UnresolvedCodelistLabelException (routes to needs-review). Defaults cover
    | commercial invoice (380), credit note (381) and corrected invoice (384).
    |
    */

    'allowed_document_type_codes' => ['380', '381', '384'],

    /*
    |--------------------------------------------------------------------------
    | Default payment means + VAT category (UNTDID)
    |--------------------------------------------------------------------------
    |
    | Stamped onto every mapped invoice when the DTO does not override.
    | ConfiguredEn16931CodeResolver fail-fast validates against moox/data
    | static_payment_means (4461) and static_vat_categories (5305).
    |
    */

    'payment_means_code' => env('EBILLING_PAYMENT_MEANS_CODE', '58'),
    'vat_category_code' => env('EBILLING_VAT_CATEGORY_CODE', 'S'),

    /*
    |--------------------------------------------------------------------------
    | Allowance and charge reason codes (ADR 0014)
    |--------------------------------------------------------------------------
    |
    | The reason code (BT-98 / BT-105) every payload-derived allowance and charge
    | receives, keyed by payload field. Charges are checked against moox/data
    | static_charge_reasons (UNCL 7161), the discount against
    | static_allowance_reasons (UNCL 5189); an unknown code fails generation.
    | null means "reason text only, on purpose": customs_cost, because UNCL 7161
    | ABW is outside the EN 16931 subset (BR-CL-20). Every other allowance or
    | charge without a valid code is a blocking finding.
    |
    */

    'allowance_charge_reason_codes' => [
        'header' => [
            'shipping_cost' => 'SAA',
            'freight_flat_rate' => 'FC',
            'packaging_cost' => 'PC',
            'minimum_quantity_surcharge' => 'DAN',
            'certificate_cost' => 'CAE',
            'customs_cost' => null,
            'discount_amount' => '95',
        ],
        'line' => [
            'surcharge_amount' => 'PRV',
            'material_test_certificate_price' => 'CAE',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Preferred piece unit code (UN/ECE Rec 20)
    |--------------------------------------------------------------------------
    |
    | When a label resolves to any code listed in piece_unit_codes, the resolver
    | and artifact adapter emit this code instead (default H87 for piece counts).
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Document emission locale
    |--------------------------------------------------------------------------
    |
    | Language for EN 16931 free-text emission labels (BG-32 BT-160 names and
    | CAE reason_text fallbacks). Independent of Filament / App UI locale.
    | Applies to newly built artifacts only (forward-only).
    |
    */

    'document_locale' => env('EBILLING_DOCUMENT_LOCALE', 'en'),

    /*
    |--------------------------------------------------------------------------
    | Credit note payment terms (BT-20)
    |--------------------------------------------------------------------------
    |
    | BR-CO-25: a positive amount due (BT-115) needs BT-9 or BT-20. Credit
    | notes (381) carry positive amounts and usually print neither, so this
    | text is emitted as BT-20 when both are empty. null = no fallback.
    |
    */

    'credit_note_payment_terms' => null,

    'preferred_piece_unit_code' => env('EBILLING_PREFERRED_PIECE_UNIT_CODE', 'H87'),

    'piece_unit_codes' => ['C62', 'H87'],

    /*
    |--------------------------------------------------------------------------
    | Filament: Invoices (InvoiceResource)
    |--------------------------------------------------------------------------
    */

    'resources' => [
        'invoices' => [
            'enabled' => true,
            'label' => 'trans//e-billing::ebilling.invoice',
            'plural_label' => 'trans//e-billing::ebilling.invoices',
            'navigation_group' => 'trans//e-billing::ebilling.navigation_group',
            'navigation_icon' => 'heroicon-o-document-text',
            'navigation_sort' => 1,
            'navigation_count_badge' => true,
            'document_types' => ['380'],
            /*
            |--------------------------------------------------------------------------
            | Soft Delete Tab Key
            |--------------------------------------------------------------------------
            |
            | This key must match a tab key under 'tabs.invoices'. It tells our custom
            | applySoftDeleteQuery() which tab to treat as the trash view.
            |
            | IMPORTANT: Moox Core's SingleSoftDeleteInResource::getHardDeleteBulkAction()
            | still hardcodes 'deleted' and 'trash' for visibility. If you rename this
            | key to something else, the hard-delete bulk action from the vendor trait
            | may not appear on the correct tab. This is a known limitation.
            |
            | @see https://github.com/mooxphp/core — open an issue if this needs
            |      to be configurable in the trait.
            |
            */
            'soft_delete_tab_key' => 'deleted',
            'resource' => InvoiceResource::class,
            'manual_upload' => [
                'enabled' => false,
                'label' => 'Manual upload',
                'scope' => 'invoices',
                'requires_letterhead_overlay' => false,
                'bulk_enabled' => (bool) env('EBILLING_INVOICES_MANUAL_UPLOAD_BULK_ENABLED', false),
            ],
        ],
        'credit_notes' => [
            'enabled' => true,
            'label' => 'trans//e-billing::ebilling.credit_note',
            'plural_label' => 'trans//e-billing::ebilling.credit_notes',
            'navigation_group' => 'trans//e-billing::ebilling.navigation_group',
            'navigation_icon' => 'heroicon-o-receipt-refund',
            'navigation_sort' => 2,
            'navigation_count_badge' => true,
            'document_types' => ['381', '384'],
            'soft_delete_tab_key' => 'deleted',
            'resource' => CreditNoteResource::class,
            'manual_upload' => [
                'enabled' => true,
                'label' => 'Upload credit note',
                'scope' => 'credit-notes',
                'requires_letterhead_overlay' => true,
                // Codes the uploader chooses from (required, no preselection). One code = fixed, [] = the
                // parser decides. Must be document_types, document_classification types and allowed codes.
                'document_types' => ['381', '384'],
                'bulk_enabled' => (bool) env('EBILLING_CREDIT_NOTES_MANUAL_UPLOAD_BULK_ENABLED', false),
            ],
        ],
        // Read-only list of documents the gateway ignored (foreign, before cutoff, identical file).
        'ignored_documents' => [
            'enabled' => true,
            'label' => 'trans//e-billing::ebilling.ignored_document',
            'plural_label' => 'trans//e-billing::ebilling.ignored_documents',
            'navigation_group' => 'trans//e-billing::ebilling.navigation_group',
            'navigation_icon' => 'heroicon-o-eye-slash',
            'navigation_sort' => 3,
        ],
    ],

    'tabs' => [
        'invoices' => [
            'all' => [
                'label' => 'trans//e-billing::fields.tab_all',
                'icon' => 'gmdi-filter-list',
                'query' => [
                    [
                        'field' => 'deleted_at',
                        'operator' => '=',
                        'value' => null,
                    ],
                ],
            ],
            'gateway_failed' => [
                'label' => 'trans//e-billing::fields.tab_gateway_failed',
                'icon' => 'gmdi-error',
                'query' => [
                    [
                        'field' => 'gateway_status',
                        'operator' => 'in',
                        'value' => ['generation_failed', 'validation_failed', 'validator_error'],
                    ],
                    [
                        'field' => 'deleted_at',
                        'operator' => '=',
                        'value' => null,
                    ],
                ],
            ],
            'processing' => [
                'label' => 'trans//e-billing::fields.tab_processing',
                'icon' => 'gmdi-hourglass-empty',
                'query' => [
                    [
                        'field' => 'gateway_status',
                        'operator' => 'in',
                        'value' => ['generating', 'validating'],
                    ],
                    [
                        'field' => 'deleted_at',
                        'operator' => '=',
                        'value' => null,
                    ],
                ],
            ],
            'needs_review' => [
                'label' => 'trans//e-billing::fields.tab_needs_review',
                'icon' => 'gmdi-warning',
                'query' => [
                    [
                        'field' => 'review_status',
                        'operator' => 'in',
                        'value' => ['parser_created', 'db_validated'],
                    ],
                    [
                        'field' => 'master_data_recheck',
                        'operator' => '=',
                        'value' => false,
                    ],
                    [
                        'field' => 'deleted_at',
                        'operator' => '=',
                        'value' => null,
                    ],
                ],
            ],
            'master_data_recheck' => [
                'label' => 'trans//e-billing::fields.tab_master_data_recheck',
                'icon' => 'gmdi-update',
                'query' => [
                    [
                        'field' => 'master_data_recheck',
                        'operator' => '=',
                        'value' => true,
                    ],
                    [
                        'field' => 'deleted_at',
                        'operator' => '=',
                        'value' => null,
                    ],
                ],
            ],
            'confirmed' => [
                'label' => 'trans//e-billing::fields.tab_confirmed',
                'icon' => 'gmdi-check-circle',
                'query' => [
                    [
                        'field' => 'review_status',
                        'operator' => 'in',
                        'value' => ['human_confirmed', 'validated'],
                    ],
                    [
                        'field' => 'deleted_at',
                        'operator' => '=',
                        'value' => null,
                    ],
                ],
            ],
            'awaiting_approval' => [
                'label' => 'trans//e-billing::fields.tab_awaiting_approval',
                'icon' => 'gmdi-pending-actions',
                'query' => [
                    [
                        'field' => 'approval_status',
                        'operator' => 'in',
                        'value' => ['pending'],
                    ],
                    [
                        'field' => 'deleted_at',
                        'operator' => '=',
                        'value' => null,
                    ],
                ],
            ],
            'sent' => [
                'label' => 'trans//e-billing::fields.tab_sent',
                'icon' => 'gmdi-send',
                'query' => [
                    [
                        'field' => 'delivered',
                        'operator' => '=',
                        'value' => true,
                    ],
                    [
                        'field' => 'deleted_at',
                        'operator' => '=',
                        'value' => null,
                    ],
                ],
            ],
            'deleted' => [
                'label' => 'trans//e-billing::fields.tab_deleted',
                'icon' => 'gmdi-delete',
                'query' => [
                    [
                        'field' => 'deleted_at',
                        'operator' => '!=',
                        'value' => null,
                    ],
                ],
            ],
        ],
        // Every tab is limited to ignored documents; `relay_failed` = latest source-PDF relay attempt failed.
        'ignored_documents' => [
            'all' => [
                'label' => 'trans//e-billing::fields.tab_all',
                'icon' => 'gmdi-filter-list',
                'query' => [
                    [
                        'field' => 'gateway_status',
                        'operator' => 'in',
                        'value' => ['ignored_foreign', 'ignored_before_cutoff', 'ignored_identical_duplicate'],
                    ],
                ],
            ],
            'foreign' => [
                'label' => 'trans//e-billing::fields.tab_ignored_foreign',
                'icon' => 'gmdi-public',
                'query' => [
                    [
                        'field' => 'gateway_status',
                        'operator' => 'in',
                        'value' => ['ignored_foreign'],
                    ],
                ],
            ],
            'before_cutoff' => [
                'label' => 'trans//e-billing::fields.tab_ignored_before_cutoff',
                'icon' => 'gmdi-event-busy',
                'query' => [
                    [
                        'field' => 'gateway_status',
                        'operator' => 'in',
                        'value' => ['ignored_before_cutoff'],
                    ],
                ],
            ],
            'identical_duplicate' => [
                'label' => 'trans//e-billing::fields.tab_ignored_identical_duplicate',
                'icon' => 'gmdi-content-copy',
                'query' => [
                    [
                        'field' => 'gateway_status',
                        'operator' => 'in',
                        'value' => ['ignored_identical_duplicate'],
                    ],
                ],
            ],
            'relay_failed' => [
                'label' => 'trans//e-billing::fields.tab_relay_failed',
                'icon' => 'gmdi-forward-to-inbox',
                'query' => [
                    [
                        'field' => 'relay_failed',
                        'operator' => '=',
                        'value' => true,
                    ],
                ],
            ],
        ],
        'credit_notes' => [
            'all' => [
                'label' => 'trans//e-billing::fields.tab_all',
                'icon' => 'gmdi-filter-list',
                'query' => [
                    [
                        'field' => 'deleted_at',
                        'operator' => '=',
                        'value' => null,
                    ],
                ],
            ],
            'credit_notes' => [
                'label' => 'trans//e-billing::fields.tab_credit_notes',
                'icon' => 'gmdi-receipt',
                'query' => [
                    [
                        'field' => 'document_type',
                        'operator' => 'in',
                        'value' => ['381'],
                    ],
                    [
                        'field' => 'deleted_at',
                        'operator' => '=',
                        'value' => null,
                    ],
                ],
            ],
            'corrected_invoices' => [
                'label' => 'trans//e-billing::fields.tab_corrected_invoices',
                'icon' => 'gmdi-edit-note',
                'query' => [
                    [
                        'field' => 'document_type',
                        'operator' => 'in',
                        'value' => ['384'],
                    ],
                    [
                        'field' => 'deleted_at',
                        'operator' => '=',
                        'value' => null,
                    ],
                ],
            ],
            'gateway_failed' => [
                'label' => 'trans//e-billing::fields.tab_gateway_failed',
                'icon' => 'gmdi-error',
                'query' => [
                    [
                        'field' => 'gateway_status',
                        'operator' => 'in',
                        'value' => ['generation_failed', 'validation_failed', 'validator_error'],
                    ],
                    [
                        'field' => 'deleted_at',
                        'operator' => '=',
                        'value' => null,
                    ],
                ],
            ],
            'processing' => [
                'label' => 'trans//e-billing::fields.tab_processing',
                'icon' => 'gmdi-hourglass-empty',
                'query' => [
                    [
                        'field' => 'gateway_status',
                        'operator' => 'in',
                        'value' => ['generating', 'validating'],
                    ],
                    [
                        'field' => 'deleted_at',
                        'operator' => '=',
                        'value' => null,
                    ],
                ],
            ],
            'needs_review' => [
                'label' => 'trans//e-billing::fields.tab_needs_review',
                'icon' => 'gmdi-warning',
                'query' => [
                    [
                        'field' => 'review_status',
                        'operator' => 'in',
                        'value' => ['parser_created', 'db_validated'],
                    ],
                    [
                        'field' => 'master_data_recheck',
                        'operator' => '=',
                        'value' => false,
                    ],
                    [
                        'field' => 'deleted_at',
                        'operator' => '=',
                        'value' => null,
                    ],
                ],
            ],
            'master_data_recheck' => [
                'label' => 'trans//e-billing::fields.tab_master_data_recheck',
                'icon' => 'gmdi-update',
                'query' => [
                    [
                        'field' => 'master_data_recheck',
                        'operator' => '=',
                        'value' => true,
                    ],
                    [
                        'field' => 'deleted_at',
                        'operator' => '=',
                        'value' => null,
                    ],
                ],
            ],
            'confirmed' => [
                'label' => 'trans//e-billing::fields.tab_confirmed',
                'icon' => 'gmdi-check-circle',
                'query' => [
                    [
                        'field' => 'review_status',
                        'operator' => 'in',
                        'value' => ['human_confirmed', 'validated'],
                    ],
                    [
                        'field' => 'deleted_at',
                        'operator' => '=',
                        'value' => null,
                    ],
                ],
            ],
            'awaiting_approval' => [
                'label' => 'trans//e-billing::fields.tab_awaiting_approval',
                'icon' => 'gmdi-pending-actions',
                'query' => [
                    [
                        'field' => 'approval_status',
                        'operator' => 'in',
                        'value' => ['pending'],
                    ],
                    [
                        'field' => 'deleted_at',
                        'operator' => '=',
                        'value' => null,
                    ],
                ],
            ],
            'sent' => [
                'label' => 'trans//e-billing::fields.tab_sent',
                'icon' => 'gmdi-send',
                'query' => [
                    [
                        'field' => 'delivered',
                        'operator' => '=',
                        'value' => true,
                    ],
                    [
                        'field' => 'deleted_at',
                        'operator' => '=',
                        'value' => null,
                    ],
                ],
            ],
            'deleted' => [
                'label' => 'trans//e-billing::fields.tab_deleted',
                'icon' => 'gmdi-delete',
                'query' => [
                    [
                        'field' => 'deleted_at',
                        'operator' => '!=',
                        'value' => null,
                    ],
                ],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | ZUGFeRD storage (filesystem disk `zugferd`)
    |--------------------------------------------------------------------------
    |
    | Relative paths on this disk follow `{scope}/{Y-m}/{invoiceNumber}_{date}.xml|.pdf`.
    | When `storage_root` is null, it defaults to `storage/app/private/{mail-inbox.zugferd.path}`.
    |
    */

    'zugferd' => [
        'storage_disk' => 'zugferd',
        'storage_root' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Default customer country (TRANSITIONAL)
    |--------------------------------------------------------------------------
    |
    | Fallback buyer/delivery country when the parser derives none (domestic
    | addresses without a country line). Removed by the master-data phase
    | (Company/Address lookup). Foreign invoices are still detected via
    | BILLING_COUNTRY_MAP and filtered before XML.
    |
    */

    'default_customer_country' => 'DE',

    /*
    |--------------------------------------------------------------------------
    | Supplier (master data)
    |--------------------------------------------------------------------------
    |
    | Central supplier data for invoices.
    | Copied onto the invoice as a snapshot when the invoice is created.
    |
    */

    // Example supplier data — override in your application's config/e-billing.php
    // or set via environment variables.
    'supplier' => [
        'name' => 'Acme Stainless GmbH',
        'vat_id' => 'DE123456789',
        'tax_number' => '12345/67890',
        'address' => [
            'company' => 'Acme Stainless GmbH',
            'street' => 'Musterstraße 1',
            'zip' => '12345',
            'city' => 'Musterstadt',
            'country' => 'DE',
        ],
        'country_code' => 'DE',
        'phone' => '+49 (0)1234 567890',
        'email' => 'billing@example.com',

        /*
        |--------------------------------------------------------------------------
        | Bank accounts
        |--------------------------------------------------------------------------
        |
        | Multiple accounts allowed (e.g. different banks / currencies).
        |
        */

        'bank_accounts' => [

            [
                'bank_name' => 'Example Bank eG',
                'iban' => 'DE00100000000000001234',
                'bic' => 'EXMPDEDB',
            ],

            [
                'bank_name' => 'Muster Sparkasse',
                'iban' => 'DE00200000000000005678',
                'bic' => 'MSPKDEDB',
            ],

        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Buyer master data
    |--------------------------------------------------------------------------
    |
    | Generation never depends on master data (ADR 0020). The buyer is looked up
    | through a Moox\EBilling\Contracts\BuyerMasterDataResolver; the package
    | ships only a null resolver (always "unavailable"). Point `resolver` at your
    | own class to plug in any source: your models, an external API, nothing.
    | A resolver that throws is logged and treated as unavailable.
    |
    | when_unavailable:
    | - review (default): the parsed buyer fields (customer number, name,
    |   address, VAT id, country) need review with reason
    |   master_data_unavailable, so the document is never auto-approved.
    | - trust_parsed: the parsed buyer values are accepted; auto-approval is
    |   possible.
    |
    | consignee_corroboration (ADR 0023): a separate consignee must match one of
    | the buyer's addresses of `address_roles` (delivery, billing) and pass the
    | name check against the name on that address (`address`) or the buyer's
    | names (`buyer`); `names: []` checks the address alone. A miss needs
    | review (`on_miss: review`) or is a hint only (`info`).
    |
    | Recheck (ADR 0023): master data synchronised from another system can lag
    | behind the invoices. When field validation leaves a master-data finding
    | (`needs_review` on one of `recheck_fields`, header or line), the document
    | is regenerated after `recheck_after_minutes`, at most `recheck_attempts`
    | times. Meanwhile it waits in its own tab and reviewers are not notified.
    | 0 minutes or 0 attempts turns the recheck off.
    |
    */

    'master_data' => [
        'resolver' => null,
        'when_unavailable' => env('EBILLING_MASTER_DATA_WHEN_UNAVAILABLE', 'review'),
        'consignee_corroboration' => [
            'address_roles' => ['delivery'],
            'names' => ['address', 'buyer'],
            'on_miss' => env('EBILLING_MASTER_DATA_CONSIGNEE_ON_MISS', 'review'),
        ],
        'recheck_after_minutes' => (int) env('EBILLING_MASTER_DATA_RECHECK_AFTER_MINUTES', 0),
        'recheck_attempts' => (int) env('EBILLING_MASTER_DATA_RECHECK_ATTEMPTS', 1),
        'recheck_fields' => [
            'customer_number',
            'customer_name',
            'customer_vat_id',
            'country',
            'customer_address',
            'delivery_address',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Attribution corroboration
    |--------------------------------------------------------------------------
    |
    | After the buyer resolver matched, name / VAT / country / address are
    | checked against the returned master data. Divergences only flag
    | needs_review; they never clear or rewrite the customer attribution.
    |
    */

    'corroboration' => [

        /*
        | Minimum length for a name token to count as significant (after
        | lowercase + diacritic fold + punctuation strip). If either name has
        | no significant token (e.g. "ABC GmbH"), the full names must be equal
        | instead (printed order, trailing legal-form words removed, first word
        | kept; short-name fallback, mooxphp/e-billing#108).
        */
        'name_min_token_length' => 4,

        /*
        | Legal-form words ignored during name token corroboration.
        */
        'name_legal_form_stop_words' => [
            'gmbh',
            'ag',
            'kg',
            'ohg',
            'ug',
            'se',
            'eg',
            'ev',
            'ltd',
            'limited',
            'inc',
            'incorporated',
            'corp',
            'corporation',
            'co',
            'plc',
            'llc',
            'llp',
            'sarl',
            'sa',
            'bv',
            'nv',
            'ab',
            'oy',
            'as',
            'spa',
            'srl',
            'sas',
        ],

        /*
        | Last words that cannot end a buyer name: a name ending in one of them
        | (or in a hyphen) broke off and needs review, whatever master data
        | holds. Matched case-insensitively against the last word.
        */
        'name_incomplete_endings' => ['and', 'of', 'for', 'the', '&', '+'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Field validation (MoSCoW)
    |--------------------------------------------------------------------------
    */

    'field_validation' => [

        /*
        |--------------------------------------------------------------------------
        | MoSCoW Priority per Field
        |--------------------------------------------------------------------------
        |
        | Determines how the InvoiceFieldValidator treats each field:
        | - must:   Missing/invalid → blocks transition to validated, forces human review
        | - should: Missing/invalid → warning, ideally reviewed but not blocking
        | - could:  Missing/invalid → info only, auto-accepted
        |
        | Fields not listed here are treated as 'could' by default.
        |
        */

        /*
        |--------------------------------------------------------------------------
        | Profile per document type (ADR 0009)
        |--------------------------------------------------------------------------
        |
        | document_type (BT-3) => key prefix. A mapped type is validated against
        | the {prefix}_fields / {prefix}_line_fields / contextual lists below and
        | the invoice_ui.{prefix}_*_hidden denylists; a missing key falls back to
        | the invoice_* key. Unmapped types use the invoice_* maps.
        |
        */

        'document_type_profiles' => [
            '381' => 'credit_note',        // Credit note
            '384' => 'corrected_invoice',  // Corrected invoice
        ],

        'invoice_fields' => [
            // Document identification — MUST
            'invoice_number' => 'must',    // BT-1
            'invoice_date' => 'must',    // BT-2
            'document_type' => 'must',    // BT-3
            'due_date' => 'should',  // BT-9
            'currency' => 'must',    // BT-5

            // Buyer — MUST (core identification)
            'customer_number' => 'must',    // BT-46
            'customer_name' => 'must',    // BT-44
            'customer_address' => 'must',    // BG-8
            'country' => 'could',    // BT-55
            'customer_vat_id' => 'should',  // BT-48
            'customer_tax_number' => 'could',  // no EN 16931 term; buyer FC registration
            // Delivery recipient (not EN 16931): reviewer-set buyer.contact.email, else inbox To when mail-sourced.
            'buyer_email' => 'must',

            // Buyer reference
            'customer_reference' => 'could', // BT-10
            'delivery_note_number' => 'could', // BT-16 (head delivery note; lines carry their own)
            'order_number' => 'should',  // BT-13
            'order_date' => 'could',   // [GAP] no EN 16931 BT; not BT-13

            // Delivery
            'delivery_address' => 'must',    // BG-15
            'delivery_date' => 'should',  // BT-72 (header ActualDeliverySupplyChainEvent)

            // Seller — MUST (own company data, from system settings later)
            'supplier_name' => 'must',    // BT-27
            'supplier_number' => 'could', // BT-29
            'supplier_legal_registration_id' => 'could', // BT-30
            'supplier_additional_legal_information' => 'could', // BT-33
            'supplier_vat_id' => 'must',    // BT-31
            'supplier_tax_number' => 'should', // BT-32
            'supplier_address' => 'must',    // BG-5
            'supplier_bank_accounts' => 'should', // BG-16 / BG-17 (BT-84 IBAN)
            'supplier_email' => 'should', // BT-34 / BT-43
            'supplier_phone' => 'should', // BT-42
            'payment_means' => 'must', // BT-81
            'vat_category' => 'must', // BT-118

            // Agent & terms
            'agent' => 'could',  // BT-41
            'payment_terms' => 'should',  // BT-20
            'delivery_terms' => 'could',  // BT-22 (invoice note)
            'shipping_method' => 'could',  // BT-22 (invoice note)
            'notes' => 'could',  // BT-22 (parser free-text notes)

            // Amounts — MUST
            'net_total' => 'must',    // BT-109
            'totals_reconciliation' => 'must',  // BR-CO-13: Σ BT-131 + charges − allowances = BT-109
            'vat_rate' => 'must',    // BT-119
            'vat_amount' => 'must',    // BT-110
            'gross_total' => 'must',    // BT-112
            'paid_amount' => 'could',  // BT-113 (amount due BT-115 = BT-112 − BT-113)

            // Optional amounts
            'discount_percent' => 'could',  // BG-20 / BT-94
            'discount_amount' => 'could',  // BG-20 / BT-92
            'discount_reason' => 'could',  // BG-20 / BT-97
            'shipping_cost' => 'could',  // BG-21 / BT-99
            'minimum_quantity_surcharge' => 'could',  // BG-21 / BT-99
            'freight_flat_rate' => 'could',  // BG-21 / BT-99
            'certificate_cost' => 'could',  // BG-21 / BT-99
            'customs_cost' => 'could',  // BG-21 / BT-99
            'packaging_cost' => 'could',  // BG-21 / BT-99
        ],

        'invoice_line_fields' => [
            'position' => 'must',  // BT-126
            'description' => 'must',    // BT-153
            'quantity' => 'must',    // BT-129
            'unit' => 'must',    // BT-130
            'unit_price' => 'must',    // BT-146
            'line_total' => 'must',    // BT-131
            'vat_category' => 'must', // BT-151 (inherits header stamp)

            'article_number' => 'should',  // BT-155
            'buyer_article_number' => 'could',  // BT-156
            'material' => 'should',  // BG-32 / BT-160–161 (host-specific)
            'customs_tariff_number' => 'could', // BT-158
            'origin_country' => 'could', // BT-159

            'description_detail' => 'could',  // BT-154
            'material_test_certificate' => 'could',  // BG-32 / BT-160–161
            'material_test_certificate_price' => 'could',  // BG-28 line charge
            'weight_kg_total' => 'could',
            'weight_kg_net' => 'could',
            'surcharge_amount' => 'could',
            'surcharge_description' => 'could',
            'delivery_date' => 'should',  // BG-26 / BT-134 (BillingSpecifiedPeriod in XML)
            'delivery_note_number' => 'could', // BT-16
            'order_number' => 'could',   // BT-132 (item-level override)
            'order_date' => 'could',  // [GAP] no EN 16931 BT; not BT-13
            'delivery_address' => 'could',
        ],

        /*
        |--------------------------------------------------------------------------
        | Contextual Rules (should-priority fields)
        |--------------------------------------------------------------------------
        |
        | When a 'should' field is empty: if it appears in the contextual list below,
        | status is 'missing'; otherwise 'not_applicable'. Fields not listed default
        | to 'not_applicable' when empty.
        |
        */

        'invoice_contextual_should' => [
            'customer_vat_id',
            'payment_terms',
            'supplier_tax_number',
            'supplier_bank_accounts',
            'supplier_email',
            'supplier_phone',
            'delivery_date',
        ],

        'invoice_line_contextual_should' => [
            'article_number',
            'material',
            'delivery_date',
        ],

        /*
        |--------------------------------------------------------------------------
        | Header Fields Satisfied by Lines
        |--------------------------------------------------------------------------
        |
        | An empty header field listed here validates as parsed (source 'lines')
        | when every invoice line carries its own value — e.g. order_number /
        | order_date on an invoice that bills several orders. Each field is judged
        | on its own. Profiles (credit_note_*, corrected_invoice_*) fall back to
        | this list unless they define their own, which may be empty.
        |
        */

        'invoice_fields_satisfied_by_lines' => [],

        /*
        |--------------------------------------------------------------------------
        | Header Fields Required One Of
        |--------------------------------------------------------------------------
        |
        | Groups of header fields of which one value is enough, e.g.
        | [['customer_vat_id', 'customer_tax_number']]. Once one member has a
        | value, the empty members validate as not_applicable (source 'one_of');
        | with none, each keeps the finding of its own priority. Profiles fall
        | back to this list unless they define their own (ADR 0015).
        |
        */

        'invoice_fields_required_one_of' => [],

        /*
        |--------------------------------------------------------------------------
        | Non-goods Lines (ADR 0017)
        |--------------------------------------------------------------------------
        |
        | Goods-identity line fields (article number, material, weight, …) that are
        | not_applicable when empty on a line marked as a non-goods line
        | (`is_non_goods`). One list for all document types. Every other line field
        | keeps its profile priority; an unmarked line is validated as usual.
        |
        */

        'non_goods_line_fields_not_applicable' => [],

        /*
        |--------------------------------------------------------------------------
        | Credit notes (ADR 0009)
        |--------------------------------------------------------------------------
        |
        | Documents with document_type 381 are validated against the credit_note_*
        | maps below instead of the invoice_* maps. Package default: same as the
        | invoice maps, plus the preceding invoice reference (BG-3). A host that
        | omits a credit_note_* key falls back to the matching invoice_* key.
        |
        */

        'credit_note_fields' => [
            // Document identification — MUST
            'invoice_number' => 'must',    // BT-1
            'invoice_date' => 'must',    // BT-2
            'document_type' => 'must',    // BT-3
            'due_date' => 'should',  // BT-9
            'currency' => 'must',    // BT-5

            // Preceding invoice reference
            'preceding_invoice_number' => 'could', // BG-3 / BT-25
            'preceding_invoice_date' => 'could',   // BG-3 / BT-26

            // Buyer — MUST (core identification)
            'customer_number' => 'must',    // BT-46
            'customer_name' => 'must',    // BT-44
            'customer_address' => 'must',    // BG-8
            'country' => 'could',    // BT-55
            'customer_vat_id' => 'should',  // BT-48
            'customer_tax_number' => 'could',  // no EN 16931 term; buyer FC registration
            // Delivery recipient (not EN 16931): reviewer-set buyer.contact.email, else inbox To when mail-sourced.
            'buyer_email' => 'must',

            // Buyer reference
            'customer_reference' => 'could', // BT-10
            'delivery_note_number' => 'could', // BT-16 (head delivery note; lines carry their own)
            'order_number' => 'should',  // BT-13
            'order_date' => 'could',   // [GAP] no EN 16931 BT; not BT-13

            // Delivery
            'delivery_address' => 'must',    // BG-15
            'delivery_date' => 'should',  // BT-72 (header ActualDeliverySupplyChainEvent)

            // Seller — MUST (own company data, from system settings later)
            'supplier_name' => 'must',    // BT-27
            'supplier_number' => 'could', // BT-29
            'supplier_legal_registration_id' => 'could', // BT-30
            'supplier_additional_legal_information' => 'could', // BT-33
            'supplier_vat_id' => 'must',    // BT-31
            'supplier_tax_number' => 'should', // BT-32
            'supplier_address' => 'must',    // BG-5
            'supplier_bank_accounts' => 'should', // BG-16 / BG-17 (BT-84 IBAN)
            'supplier_email' => 'should', // BT-34 / BT-43
            'supplier_phone' => 'should', // BT-42
            'payment_means' => 'must', // BT-81
            'vat_category' => 'must', // BT-118

            // Agent & terms
            'agent' => 'could',  // BT-41
            'payment_terms' => 'should',  // BT-20
            'delivery_terms' => 'could',  // BT-22 (invoice note)
            'shipping_method' => 'could',  // BT-22 (invoice note)
            'notes' => 'could',  // BT-22 (parser free-text notes)

            // Amounts — MUST
            'net_total' => 'must',    // BT-109
            'totals_reconciliation' => 'must',  // BR-CO-13: Σ BT-131 + charges − allowances = BT-109
            'vat_rate' => 'must',    // BT-119
            'vat_amount' => 'must',    // BT-110
            'gross_total' => 'must',    // BT-112

            // Optional amounts
            'discount_percent' => 'could',  // BG-20 / BT-94
            'discount_amount' => 'could',  // BG-20 / BT-92
            'discount_reason' => 'could',  // BG-20 / BT-97
            'shipping_cost' => 'could',  // BG-21 / BT-99
            'minimum_quantity_surcharge' => 'could',  // BG-21 / BT-99
            'freight_flat_rate' => 'could',  // BG-21 / BT-99
            'certificate_cost' => 'could',  // BG-21 / BT-99
            'customs_cost' => 'could',  // BG-21 / BT-99
            'packaging_cost' => 'could',  // BG-21 / BT-99
        ],

        'credit_note_line_fields' => [
            'position' => 'must',  // BT-126
            'description' => 'must',    // BT-153
            'quantity' => 'must',    // BT-129
            'unit' => 'must',    // BT-130
            'unit_price' => 'must',    // BT-146
            'line_total' => 'must',    // BT-131
            'vat_category' => 'must', // BT-151 (inherits header stamp)

            'article_number' => 'should',  // BT-155
            'buyer_article_number' => 'could',  // BT-156
            'material' => 'should',  // BG-32 / BT-160–161 (host-specific)
            'customs_tariff_number' => 'could', // BT-158
            'origin_country' => 'could', // BT-159

            'description_detail' => 'could',  // BT-154
            'material_test_certificate' => 'could',  // BG-32 / BT-160–161
            'material_test_certificate_price' => 'could',  // BG-28 line charge
            'weight_kg_total' => 'could',
            'weight_kg_net' => 'could',
            'surcharge_amount' => 'could',
            'surcharge_description' => 'could',
            'delivery_date' => 'should',  // BG-26 / BT-134 (BillingSpecifiedPeriod in XML)
            'delivery_note_number' => 'could', // BT-16
            'order_number' => 'could',   // BT-132 (item-level override)
            'order_date' => 'could',  // [GAP] no EN 16931 BT; not BT-13
            'delivery_address' => 'could',
        ],

        'credit_note_contextual_should' => [
            'customer_vat_id',
            'payment_terms',
            'supplier_tax_number',
            'supplier_bank_accounts',
            'supplier_email',
            'supplier_phone',
            'delivery_date',
        ],

        'credit_note_line_contextual_should' => [
            'article_number',
            'material',
            'delivery_date',
        ],

        /*
        |--------------------------------------------------------------------------
        | Corrected invoices (ADR 0009, ADR 0011)
        |--------------------------------------------------------------------------
        |
        | Documents with document_type 384 correct or cancel an earlier invoice and
        | should reference it (BG-3). Payment terms stay optional: a reducing
        | correction has a negative amount due, and an increasing one without BT-9
        | or BT-20 is rejected by BR-CO-25 at artifact validation anyway.
        |
        */

        'corrected_invoice_fields' => [
            // Document identification — MUST
            'invoice_number' => 'must',    // BT-1
            'invoice_date' => 'must',    // BT-2
            'document_type' => 'must',    // BT-3
            'due_date' => 'could',  // BT-9
            'currency' => 'must',    // BT-5

            // Preceding invoice reference (the corrected invoice)
            'preceding_invoice_number' => 'should', // BG-3 / BT-25
            'preceding_invoice_date' => 'should',   // BG-3 / BT-26

            // Buyer — MUST (core identification)
            'customer_number' => 'must',    // BT-46
            'customer_name' => 'must',    // BT-44
            'customer_address' => 'must',    // BG-8
            'country' => 'could',    // BT-55
            'customer_vat_id' => 'should',  // BT-48
            'customer_tax_number' => 'could',  // no EN 16931 term; buyer FC registration
            // Delivery recipient (not EN 16931): reviewer-set buyer.contact.email, else inbox To when mail-sourced.
            'buyer_email' => 'must',

            // Buyer reference
            'customer_reference' => 'could', // BT-10
            'delivery_note_number' => 'could', // BT-16 (head delivery note; lines carry their own)
            'order_number' => 'should',  // BT-13
            'order_date' => 'could',   // [GAP] no EN 16931 BT; not BT-13

            // Delivery
            'delivery_address' => 'must',    // BG-15
            'delivery_date' => 'should',  // BT-72 (header ActualDeliverySupplyChainEvent)

            // Seller — MUST (own company data, from system settings later)
            'supplier_name' => 'must',    // BT-27
            'supplier_number' => 'could', // BT-29
            'supplier_legal_registration_id' => 'could', // BT-30
            'supplier_additional_legal_information' => 'could', // BT-33
            'supplier_vat_id' => 'must',    // BT-31
            'supplier_tax_number' => 'should', // BT-32
            'supplier_address' => 'must',    // BG-5
            'supplier_bank_accounts' => 'should', // BG-16 / BG-17 (BT-84 IBAN)
            'supplier_email' => 'should', // BT-34 / BT-43
            'supplier_phone' => 'should', // BT-42
            'payment_means' => 'must', // BT-81
            'vat_category' => 'must', // BT-118

            // Agent & terms
            'agent' => 'could',  // BT-41
            'payment_terms' => 'could',  // BT-20
            'delivery_terms' => 'could',  // BT-22 (invoice note)
            'shipping_method' => 'could',  // BT-22 (invoice note)
            'notes' => 'could',  // BT-22 (parser free-text notes)

            // Amounts — MUST
            'net_total' => 'must',    // BT-109
            'totals_reconciliation' => 'must',  // BR-CO-13: Σ BT-131 + charges − allowances = BT-109
            'vat_rate' => 'must',    // BT-119
            'vat_amount' => 'must',    // BT-110
            'gross_total' => 'must',    // BT-112

            // Optional amounts
            'discount_percent' => 'could',  // BG-20 / BT-94
            'discount_amount' => 'could',  // BG-20 / BT-92
            'discount_reason' => 'could',  // BG-20 / BT-97
            'shipping_cost' => 'could',  // BG-21 / BT-99
            'minimum_quantity_surcharge' => 'could',  // BG-21 / BT-99
            'freight_flat_rate' => 'could',  // BG-21 / BT-99
            'certificate_cost' => 'could',  // BG-21 / BT-99
            'customs_cost' => 'could',  // BG-21 / BT-99
            'packaging_cost' => 'could',  // BG-21 / BT-99
        ],

        'corrected_invoice_line_fields' => [
            'position' => 'must',  // BT-126
            'description' => 'must',    // BT-153
            'quantity' => 'must',    // BT-129
            'unit' => 'must',    // BT-130
            'unit_price' => 'must',    // BT-146
            'line_total' => 'must',    // BT-131
            'vat_category' => 'must', // BT-151 (inherits header stamp)

            'article_number' => 'should',  // BT-155
            'buyer_article_number' => 'could',  // BT-156
            'material' => 'should',  // BG-32 / BT-160–161 (host-specific)
            'customs_tariff_number' => 'could', // BT-158
            'origin_country' => 'could', // BT-159

            'description_detail' => 'could',  // BT-154
            'material_test_certificate' => 'could',  // BG-32 / BT-160–161
            'material_test_certificate_price' => 'could',  // BG-28 line charge
            'weight_kg_total' => 'could',
            'weight_kg_net' => 'could',
            'surcharge_amount' => 'could',
            'surcharge_description' => 'could',
            'delivery_date' => 'should',  // BG-26 / BT-134 (BillingSpecifiedPeriod in XML)
            'delivery_note_number' => 'could', // BT-16
            'order_number' => 'could',   // BT-132 (item-level override)
            'order_date' => 'could',  // [GAP] no EN 16931 BT; not BT-13
            'delivery_address' => 'could',
        ],

        'corrected_invoice_contextual_should' => [
            'customer_vat_id',
            'supplier_tax_number',
            'supplier_bank_accounts',
            'supplier_email',
            'supplier_phone',
            'delivery_date',
            'preceding_invoice_number',
            'preceding_invoice_date',
        ],

        'corrected_invoice_line_contextual_should' => [
            'article_number',
            'material',
            'delivery_date',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Document classification (ADR 0011)
    |--------------------------------------------------------------------------
    |
    | Document types a reviewer or uploader chooses between before approval,
    | with the sign their amounts carry: a credit note (381) states the credit
    | with positive amounts; a corrected invoice (384) issued as a credit (the
    | delta) carries negative amounts. A host that issues corrected invoices as
    | full, positive restatements sets '384' => 'positive'. Switching between
    | different signs negates all document and line amounts. The choice is
    | audited as a `document_classified` activity, never a value correction.
    | These types also count as one type for duplicate detection.
    |
    */

    'document_classification' => [
        'types' => [
            '381' => 'positive',
            '384' => 'negative',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Value correction (mooxphp/e-billing#45)
    |--------------------------------------------------------------------------
    |
    | Fields a reviewer may correct to what the source document says, before
    | approval. Patterns match the normalised field: `buyer.vat_id`,
    | `lines.quantity`, `allowance_charges.amount`,
    | `lines.allowance_charges.amount`; `*` is a wildcard. Only attributes
    | audited by moox/audit can be corrected, since the parsed value is read
    | from the audit history. Default: every audited field.
    |
    */

    'value_correction' => [
        'fields' => ['*'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Cross-checked fields (mooxphp/e-billing#46 / #47, ADR 0004)
    |--------------------------------------------------------------------------
    |
    | The one catalogue of fields checked against master data: the review
    | workspace offers these as pickers scoped to the attributed customer, and
    | the divergence report (#46) derives from the same mapping. The options
    | come from what the buyer master-data resolver returns for the attributed
    | customer, the same data field validation corroborates against. Each
    | field names a `value` (`customer_number`, `name`, `vat_id`) or
    | `addresses` (`buyer` for the billing addresses, `delivery` for the
    | delivery then the billing addresses). Review never writes master data.
    |
    | strict: false = picker plus free text on the document (default);
    | true = select-only for these fields.
    |
    */

    'cross_checked' => [
        'strict' => (bool) env('EBILLING_CROSS_CHECKED_STRICT', false),
        'fields' => [
            'customer_number' => ['value' => 'customer_number'],
            'customer_name' => ['value' => 'name'],
            'customer_vat_id' => ['value' => 'vat_id'],
            'customer_address' => ['addresses' => 'buyer'],
            'delivery_address' => ['addresses' => 'delivery'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Dispatch approval gate
    |--------------------------------------------------------------------------
    |
    | When required, documents must reach approval_status=approved before the
    | dispatch path accepts them. auto_approve_enabled is independent: when
    | false, clean documents stay pending until a human approves.
    |
    */

    'approval' => [
        'required' => (bool) env('EBILLING_APPROVAL_REQUIRED', true),
        'auto_approve_enabled' => (bool) env('EBILLING_APPROVAL_AUTO_APPROVE', true),
        // When true, manually uploaded PDFs stay pending until a human approves (auto-approve only).
        'manual_upload_requires_human_approval' => (bool) env('EBILLING_APPROVAL_MANUAL_UPLOAD_REQUIRES_HUMAN', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Invoice ViewInvoice UI (ADR 0007)
    |--------------------------------------------------------------------------
    |
    | Denylist + collapsible field-group defaults. Presentation only — does not
    | change MoSCoW validation under field_validation.
    |
    */

    'invoice_ui' => [
        'invoice_fields_hidden' => [
            // Preceding invoice reference (BG-3) is credit-note only (ADR 0009).
            'preceding_invoice_number',
            'preceding_invoice_date',
        ],
        'invoice_line_fields_hidden' => [],
        // Profiles from field_validation.document_type_profiles; fall back to invoice_* when omitted (ADR 0009).
        // The paid amount (BT-113) is entered on invoices only; there is no step that records a paid credit note.
        'credit_note_fields_hidden' => ['paid_amount'],
        'credit_note_line_fields_hidden' => [],
        'corrected_invoice_fields_hidden' => ['paid_amount'],
        'corrected_invoice_line_fields_hidden' => [],
        'field_groups' => [
            'document' => ['default_open' => true],
            'supplier' => ['default_open' => true],
            'buyer' => ['default_open' => true],
            'delivery' => ['default_open' => true],
            'totals' => ['default_open' => true],
            'notes' => ['default_open' => true],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Foreign invoices
    |--------------------------------------------------------------------------
    |
    | A foreign document needs no e-invoice; it ends IgnoredForeign without an Invoice.
    |
    | disposition: what happens to a foreign mail-sourced document
    |   ignore (default) — settle Ignored / IgnoredForeign only
    |   forward — Source-PDF relay to inbox To, then settle (ADR 0006)
    |   A foreign upload has no inbox message: it is always ignored, and its uploader gets a
    |   database notification to send the original PDF the usual way.
    | sources: intake sources that are classified at all ('mail', 'upload').
    | domestic_countries: ISO 3166-1 alpha-2 codes that count as domestic.
    | Classification, first match wins:
    |   1. Billing country is domestic → domestic.
    |   2. domestic_vat_id_makes_domestic and the buyer VAT id has a domestic prefix → domestic.
    |   3. Billing country is foreign → foreign, unless require_zero_vat and VAT is charged
    |      (e.g. a supply to the buyer's domestic permanent establishment) → domestic.
    |   4. No country, net_only_without_country, and neither gross nor VAT amount → foreign.
    |   5. Otherwise domestic.
    | review_unclear: instead of deciding alone, send contradicting or missing signals to a person.
    |   Rule 2 without VAT charged, rule 3 with VAT charged (require_zero_vat off) and rule 4 are then
    |   unclear: the document is generated like a domestic one, held from auto-approval, and shows its
    |   signals; the reviewer approves it or marks it foreign (relay or uploader notice as above, the
    |   draft stays unsent). A later document with the same source PDF takes that decision.
    |
    */

    'foreign' => [
        'disposition' => env('EBILLING_FOREIGN_DISPOSITION', 'ignore'),
        'sources' => ['mail'],
        'domestic_countries' => ['DE'],
        'require_zero_vat' => false,
        'net_only_without_country' => true,
        'domestic_vat_id_makes_domestic' => false,
        'review_unclear' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Inbox intake scopes
    |--------------------------------------------------------------------------
    |
    | Allowlist of mail-inbox Scope keys whose PDF attachments ProcessInboxAttachmentListener
    | turns into EbillingDocuments. PDF attachments from any other Scope are marked Skipped
    | (still visible in the inbox UI) and get no document. null or [] = nothing is processed.
    |
    | Intake cutoff: when invoice_date_from is set (Y-m-d), a mail-sourced document whose
    | parsed invoice date (BT-2) lies before that day is not converted. It ends as
    | IgnoredBeforeCutoff and the inbox message is settled Ignored. The cutoff day itself is
    | processed; a missing or unparseable invoice date is never ignored; manual uploads are
    | exempt. before_cutoff_disposition: ignore (default) | forward (Source-PDF relay to
    | inbox To before settling, same as the foreign disposition). Empty = off.
    |
    */

    'intake' => [
        'scopes' => null,
        'invoice_date_from' => env('EBILLING_INTAKE_INVOICE_DATE_FROM'),
        'before_cutoff_disposition' => env('EBILLING_INTAKE_BEFORE_CUTOFF_DISPOSITION', 'ignore'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Queues
    |--------------------------------------------------------------------------
    |
    | Queue names for the e-billing jobs. Workers must listen on every name
    | used here, otherwise jobs stay pending.
    |
    | processing: StoreBillDataJob, FilterForeignInvoiceJob, RecheckMasterDataJob
    | validation: GenerateArtifactJob, ValidateArtifactJob
    | delivery: DispatchDocumentJob
    | notifications: NotifyDocumentsNeedReviewJob, FlushReviewNotificationBatchJob,
    |                ScanOverdueApprovalEscalationJob
    |
    | All groups default to "default", so existing workers keep running every
    | job. Point a group at its own name to give it a separate worker.
    |
    */

    'queues' => [
        'processing' => env('EBILLING_QUEUE_PROCESSING', 'default'),
        'validation' => env('EBILLING_QUEUE_VALIDATION', 'default'),
        'delivery' => env('EBILLING_QUEUE_DELIVERY', 'default'),
        'notifications' => env('EBILLING_QUEUE_NOTIFICATIONS', 'default'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Delivery dispatch
    |--------------------------------------------------------------------------
    |
    | When enabled, approving a document queues DispatchDocumentJob, which calls
    | each DeliveryChannelInterface listed in channels. The package ships no
    | transport; optional MailDeliveryChannel is an orchestrator that needs host
    | bindings for InvoiceMailSenderInterface and DeliveryRecipientResolverInterface.
    | Default false so the approval gate can be verified before anything is sent.
    |
    | delivery.mailer is the Laravel mailer / Mailbox id the host uses for sends.
    | Optional delivery.from_name is a display name only; From address belongs to
    | the host (typically mail-inbox.mailboxes.{mailer}.address).
    |
    */

    'delivery' => [
        'enabled' => (bool) env('EBILLING_DELIVERY_ENABLED', false),
        'mailer' => env('EBILLING_DELIVERY_MAILER'),
        'from_name' => env('EBILLING_DELIVERY_FROM_NAME'),
        'recipients' => [
            // inbox_to | document | none
            'mail_source' => env('EBILLING_DELIVERY_RECIPIENTS_MAIL_SOURCE', 'inbox_to'),
            'manual_upload' => env('EBILLING_DELIVERY_RECIPIENTS_MANUAL_UPLOAD', 'none'),
        ],
        'channels' => [
            // e.g. Moox\EBilling\Delivery\MailDeliveryChannel::class,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Review notification announce
    |--------------------------------------------------------------------------
    |
    | When a document enters dispatch-approval review, the package emits
    | DocumentEnteredReview and hands off via NotifyDocumentsNeedReviewJob.
    | It never sends mail. Hosts consume the event and/or job payload.
    |
    | strategy: immediate (one notify job per document) or batched (collect
    | document ids under a cache batch key; flush drains and dispatches one job).
    | batch_key: window (time bucket) or day (calendar day).
    | batch_window_minutes: size of the window bucket when batch_key=window.
    |
    */

    'notification' => [
        'strategy' => env('EBILLING_REVIEW_NOTIFICATION_STRATEGY', 'immediate'),
        'batch_key' => env('EBILLING_REVIEW_NOTIFICATION_BATCH_KEY', 'window'),
        'batch_window_minutes' => (int) env('EBILLING_REVIEW_NOTIFICATION_BATCH_WINDOW', 60),
        // Class implementing ReviewNotificationRecorderInterface, or null for no-op.
        // Same host-config pattern as `parser`.
        'recorder' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Approval escalation scan
    |--------------------------------------------------------------------------
    |
    | Scheduled scan (host crontab) finds pending documents past configured
    | thresholds and dispatches NotifyDocumentsNeedReviewJob with escalation_level.
    | Empty levels disables the feature. day_counting applies only to unit=days;
    | hours always use wall-clock time. No recipients or wording here.
    |
    */

    'escalation' => [
        'day_counting' => env('EBILLING_ESCALATION_DAY_COUNTING', 'working'),
        'working_weekdays' => [1, 2, 3, 4, 5],
        'exclude_dates' => [],
        'levels' => [
            // ['key' => 'reminder', 'after' => 4, 'unit' => 'hours'],
            // ['key' => 'escalate', 'after' => 1, 'unit' => 'days'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Invoice resource relations (merged into invoice.relations at boot)
    |--------------------------------------------------------------------------
    |
    | Read-only ConfigRelationManager tabs on InvoiceResource (delivery, KoSIT,
    | veraPDF). Soft-deps: entries whose model class is missing are skipped when
    | merged. Mail send logs stay in getDeclaredRelations() (OR invoice∥document).
    | Audit Activities come from moox/audit. Invoice detail is the e-billing hub.
    |
    */

    'invoice_relations' => [
        'attributions' => [
            'kind' => 'has_many',
            'presentation' => 'tab',
            'label' => 'trans//e-billing::fields.section_attributions',
            'relationship' => 'attributions',
            'model' => EbillingAttribution::class,
            'translation_prefix' => 'e-billing::fields',
            'display_columns' => [
                'role_label',
                'party_label',
                'attribution_source_label',
                'valid_from_label',
                'valid_until_label',
            ],
            // The party links to its own resource page when the panel has one and the user may view it.
            'link_columns' => ['party_label' => 'party'],
            'default_order' => [
                ['column' => 'created_at', 'direction' => 'desc'],
                ['column' => 'id', 'direction' => 'desc'],
            ],
            'actions' => [
                'header' => [],
                'record' => [],
                'toolbar' => [],
            ],
        ],
        'delivery_attempts' => [
            'kind' => 'has_many',
            'presentation' => 'tab',
            'label' => 'trans//e-billing::fields.section_delivery_attempts',
            'relationship' => 'deliveryAttempts',
            'model' => EbillingDeliveryAttempt::class,
            'translation_prefix' => 'e-billing::fields',
            'display_columns' => [
                'channel',
                'recipient',
                'success_label',
                'failure_reason_label',
                'created_at',
                'correlation_id',
            ],
            'badge_columns' => ['success_label'],
            'sortable_columns' => ['created_at'],
            'default_order' => [
                ['column' => 'created_at', 'direction' => 'desc'],
            ],
            'actions' => [
                'header' => [],
                'record' => [],
                'toolbar' => [],
            ],
        ],
        'kosit_validations' => [
            'kind' => 'has_many',
            'presentation' => 'tab',
            'label' => 'trans//e-billing::fields.section_kosit_validations',
            'relationship' => 'kositValidations',
            'model' => KositValidation::class,
            'related_resource' => KositValidationResource::class,
            'translation_prefix' => 'kosit-validator::fields',
            'display_columns' => [
                'result',
                'filename',
                'errors_count',
                'validated_at',
            ],
            'badge_columns' => ['result'],
            'sortable_columns' => ['validated_at'],
            'actions' => [
                'header' => [],
                'record' => ['view'],
                'toolbar' => [],
            ],
        ],
        'verapdf_validations' => [
            'kind' => 'has_many',
            'presentation' => 'tab',
            'label' => 'trans//e-billing::fields.section_verapdf_validations',
            'relationship' => 'veraPdfValidations',
            'model' => VeraPdfValidation::class,
            'related_resource' => VeraPdfValidationResource::class,
            'translation_prefix' => 'verapdf::fields',
            'display_columns' => [
                'result',
                'filename',
                'validated_at',
            ],
            'badge_columns' => ['result'],
            'sortable_columns' => ['validated_at'],
            'actions' => [
                'header' => [],
                'record' => ['view'],
                'toolbar' => [],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Morph pivots (owner side → kosit_validatables)
    |--------------------------------------------------------------------------
    */

    'morph_relations' => [
        'kosit_validatables' => [
            'relationship' => 'kositValidations',
            'model' => KositValidation::class,
            'pivot_model' => KositValidatable::class,
            'pivot_table' => 'kosit_validatables',
            'morph_name' => 'validatable',
            'pivot_columns' => [],
            'related_key' => 'kosit_validation_id',
        ],
        'verapdf_validatables' => [
            'relationship' => 'veraPdfValidations',
            'model' => VeraPdfValidation::class,
            'pivot_model' => VeraPdfValidatable::class,
            'pivot_table' => 'verapdf_validatables',
            'morph_name' => 'validatable',
            'pivot_columns' => [],
            'related_key' => 'verapdf_validation_id',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Audit defaults
    |--------------------------------------------------------------------------
    |
    | Registered with moox/audit when installed. Override in config/audit.php.
    | Tracks the gateway document (pipeline state). The invoice, its lines and
    | its allowances and charges are registered by moox/invoice (`invoice.audit`);
    | e-billing only adds its labels to the invoice.
    |
    */

    'audit' => [
        'enabled' => true,
        'models' => [
            Invoice::class => [
                'subject_label_resolver' => InvoiceActivitySubjectLabel::class,
                'attribute_label_resolver' => EbillingActivityAttributeLabels::class,
            ],
            EbillingDocument::class => [
                'log_name' => 'e-billing',
                'label' => 'trans//e-billing::ebilling.ebilling_document',
                'title_attribute' => 'format',
                'attribute_label_resolver' => EbillingActivityAttributeLabels::class,
                // Pipeline writes many intermediate rows; only terminal gateway
                // outcomes, review decisions, and approval changes create update audits.
                'significant_updates' => [
                    'gateway_status' => [
                        'generation_failed',
                        'validated',
                        'validation_failed',
                        'validator_error',
                        'ignored_foreign',
                        'ignored_before_cutoff',
                        'ignored_identical_duplicate',
                    ],
                    'review_status' => [
                        'validated',
                        'db_validated',
                        'human_confirmed',
                    ],
                    'approval_status' => [
                        'pending',
                        'approved',
                        'rejected',
                    ],
                    'approval_reason' => '*',
                ],
                'attributes' => [
                    'format',
                    'gateway_status',
                    'review_status',
                    'approval_status',
                    'approval_reason',
                    'validation_score',
                    'artifact_content_hash',
                    'invoice_id',
                    'ignored_reason',
                    'scope',
                    'storage_disk',
                ],
                'hidden_attributes' => [
                    'bill_data',
                    'field_validations',
                    'source_type',
                    'source_id',
                    'error_message',
                    'xml_storage_path',
                    'pdf_storage_path',
                    'copy_pdf_storage_path',
                ],
            ],
            // Who the document was attributed to and when (ADR 0021). Rows are only added and ended, so the
            // created and updated (ended_at) audits together reconstruct every re-attribution.
            EbillingAttribution::class => [
                'log_name' => 'e-billing',
                'label' => 'trans//e-billing::ebilling.ebilling_attribution',
                'title_attribute' => 'role',
                'attributes' => [
                    'ebilling_document_id',
                    'role',
                    'party_type',
                    'party_id',
                    'attribution_source',
                    'ended_at',
                ],
            ],
            // A recipient's format choice (ADR 0022); it decides the format of future documents.
            EbillingSetting::class => [
                'log_name' => 'e-billing',
                'label' => 'trans//e-billing::ebilling.ebilling_setting',
                'title_attribute' => 'preferred_ebilling_format',
                'attributes' => [
                    'owner_type',
                    'owner_id',
                    'preferred_ebilling_format',
                    'ebilling_recipients',
                ],
            ],
        ],
        'filament' => [
            InvoiceResource::class => [
                'owner_model' => Invoice::class,
                'aggregate_subjects' => [
                    EbillingDocument::class => 'ebillingDocument',
                    EbillingAttribution::class => 'attributions',
                ],
            ],
            CreditNoteResource::class => [
                'owner_model' => Invoice::class,
                'aggregate_subjects' => [
                    EbillingDocument::class => 'ebillingDocument',
                    EbillingAttribution::class => 'attributions',
                ],
            ],
        ],
    ],

];
