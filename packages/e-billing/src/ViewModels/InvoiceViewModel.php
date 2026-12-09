<?php

declare(strict_types=1);

namespace Moox\EBilling\ViewModels;

use Carbon\Carbon;
use Moox\EBilling\Approval\DocumentApprovalGuard;
use Moox\EBilling\Approval\DocumentEditGuard;
use Moox\EBilling\Enums\DocumentApprovalStatus;
use Moox\EBilling\Enums\EBillingAttachmentProcessingStatus;
use Moox\EBilling\Enums\InvoiceProcessingStatus;
use Moox\EBilling\Models\EbillingDocument;
use Moox\EBilling\Resources\InvoiceResource;
use Moox\EBilling\Support\DeliveryDateTransmission;
use Moox\EBilling\Support\FieldValidationProfile;
use Moox\EBilling\Support\HeaderChargeResolver;
use Moox\EBilling\Support\InvoiceDocumentNotes;
use Moox\EBilling\Support\InvoiceFieldLabels;
use Moox\EBilling\Support\InvoiceUiPresentation;
use Moox\EBilling\Support\PartyAddressFormatter;
use Moox\EBilling\Support\PrecedingInvoiceReferences;
use Moox\EBilling\Support\ReviewFieldCatalog;
use Moox\Invoice\Models\Invoice;
use Moox\Invoice\Models\InvoiceAllowanceCharge;
use Moox\Invoice\Support\En16931\BankAccount;

final class InvoiceViewModel
{
    public function __construct(
        private Invoice $invoice, // Extend Invoice in your host app if needed
        private ?EbillingDocument $document = null,
    ) {
        $this->invoice->loadMissing([
            'allowanceCharges',
            'lines.allowanceCharges',
        ]);
    }

    /**
     * @return array<string, array{title: string, subtitle: string, fields: list<FieldViewData>, open: bool, issue_count: int, issue_label: ?string}>
     */
    public function groupedFields(): array
    {
        $groups = [
            'document' => [
                'title' => __('e-billing::fields.section_document_data'),
                'subtitle' => '',
                'fields' => $this->buildFields([
                    'invoice_number', 'invoice_date', 'document_type',
                    'preceding_invoice_number', 'preceding_invoice_date',
                    'due_date', 'currency', 'order_number', 'order_date',
                    'customer_reference', 'project_reference', 'project_name',
                    'payment_terms', 'material_test_certificate',
                ]),
            ],
            'supplier' => [
                'title' => __('e-billing::fields.section_seller_supplier'),
                'subtitle' => 'BG-4',
                'fields' => $this->buildFields([
                    'supplier_name', 'supplier_number', 'supplier_vat_id', 'supplier_tax_number',
                    'supplier_legal_registration_id', 'supplier_additional_legal_information',
                    'supplier_address', 'supplier_bank_accounts', 'supplier_email', 'supplier_phone', 'payment_means', 'agent',
                ]),
            ],
            'buyer' => [
                'title' => __('e-billing::fields.section_buyer_customer'),
                'subtitle' => 'BG-7',
                'fields' => $this->buildFields([
                    'customer_number', 'customer_name',
                    'customer_vat_id', 'customer_tax_number', 'customer_address', 'buyer_email',
                ]),
            ],
            'delivery' => [
                'title' => __('e-billing::fields.section_delivery'),
                'subtitle' => 'BG-13',
                'fields' => $this->buildFields([
                    'delivery_address', 'delivery_date', 'delivery_note_number',
                ]),
            ],
            'totals' => [
                'title' => __('e-billing::fields.section_amounts'),
                'subtitle' => 'BG-21 / BG-22',
                'fields' => $this->buildFields([
                    'net_total', 'totals_reconciliation', 'allowance_charge_reason_codes',
                    'vat_category', 'vat_rate', 'vat_amount', 'gross_total', 'paid_amount',
                    'discount_percent', 'discount_amount', 'discount_reason',
                    'shipping_cost', 'freight_flat_rate', 'packaging_cost', 'minimum_quantity_surcharge',
                    'certificate_cost', 'customs_cost',
                ]),
            ],
        ];

        $out = [];
        foreach ($groups as $key => $group) {
            if ($group['fields'] === []) {
                continue;
            }

            $state = InvoiceUiPresentation::collapsibleState(
                $group['fields'],
                InvoiceUiPresentation::groupDefaultOpen($key),
                'invoice',
                $this->documentType(),
            );

            $out[$key] = [
                ...$group,
                'open' => $state['open'],
                'issue_count' => $state['issue_count'],
                'issue_label' => $state['issue_label'],
            ];
        }

        return $out;
    }

    /**
     * @return list<InvoiceLineViewModel>
     */
    public function lines(): array
    {
        $lineValidationsRoot = EbillingDocument::readLineFieldValidationsFromArray(
            is_array($this->document?->field_validations) ? $this->document->field_validations : null,
        );

        return $this->invoice->lines
            ->map(function ($line) use ($lineValidationsRoot): InvoiceLineViewModel {
                $lineKey = (string) $line->getKey();
                $validations = is_array($lineValidationsRoot[$lineKey] ?? null)
                    ? $lineValidationsRoot[$lineKey]
                    : [];

                return new InvoiceLineViewModel($line, $validations, $this->documentType());
            })
            ->all();
    }

    /**
     * Fields carried as invoice notes (BG-1 / BT-22) when emitted to XRechnung/ZUGFeRD.
     *
     * @param  bool  $includeEmpty  also empty fields, so the review workspace can fill them
     * @return list<FieldViewData>
     */
    public function noteFields(bool $includeEmpty = false): array
    {
        $fields = array_values(array_filter(
            $this->buildFields(['delivery_terms', 'shipping_method']),
            fn (FieldViewData $field): bool => $includeEmpty
                || ($field->value !== null && $field->value !== '')
                || in_array($field->status(), ['missing', 'needs_review'], true),
        ));

        return array_merge($fields, $this->buildPurchaseOrdersNoteField(), $this->buildParserNoteFields());
    }

    /**
     * The purchase orders note of a multi-order invoice, read-only: it is built from the line orders
     * when the e-invoice is written, so the reviewer corrects the lines, not this note.
     *
     * @return list<FieldViewData>
     */
    private function buildPurchaseOrdersNoteField(): array
    {
        $text = InvoiceDocumentNotes::purchaseOrdersText($this->invoice);

        if ($text === null) {
            return [];
        }

        return [new FieldViewData(
            field: 'purchase_orders',
            label: __('e-billing::fields.purchase_orders'),
            btNumber: InvoiceFieldLabels::btNumber('notes'),
            value: $text,
            validation: null,
            hint: __('e-billing::fields.hint_purchase_orders_from_lines'),
            editKey: ReviewFieldCatalog::purchaseOrdersKey(),
        )];
    }

    /**
     * Notes block for ViewInvoice (sibling after delivery), or null when empty.
     *
     * @return array{title: string, subtitle: string, fields: list<FieldViewData>, open: bool, issue_count: int, issue_label: ?string}|null
     */
    public function notesGroup(bool $includeEmpty = false): ?array
    {
        $fields = $this->noteFields($includeEmpty);
        if ($fields === []) {
            return null;
        }

        $state = InvoiceUiPresentation::collapsibleState(
            $fields,
            InvoiceUiPresentation::groupDefaultOpen('notes'),
            'invoice',
            $this->documentType(),
        );

        return [
            'title' => __('e-billing::fields.section_notes'),
            'subtitle' => 'BG-1 / BT-22',
            'fields' => $fields,
            'open' => $state['open'],
            'issue_count' => $state['issue_count'],
            'issue_label' => $state['issue_label'],
        ];
    }

    /**
     * @return list<FieldViewData>
     */
    private function buildParserNoteFields(): array
    {
        $validations = is_array($this->document?->field_validations) ? $this->document->field_validations : [];
        $storedValidation = is_array($validations['notes'] ?? null) ? $validations['notes'] : null;
        $fields = [];

        foreach ($this->parsedNoteTexts() as $index => $note) {
            $validation = $this->resolveDisplayValidation('notes', $note, $storedValidation);
            $status = is_array($validation) && isset($validation['status']) && is_string($validation['status'])
                ? $validation['status']
                : '';

            $fields[] = new FieldViewData(
                field: 'notes',
                label: InvoiceFieldLabels::label('notes'),
                btNumber: InvoiceFieldLabels::btNumber('notes'),
                value: $note,
                validation: $validation,
                hint: InvoiceFieldLabels::hint('notes', $status, $validation),
                editKey: ReviewFieldCatalog::noteKey($index),
            );
        }

        return $fields;
    }

    /**
     * @return array<int, string> keyed by the note's index on the invoice
     */
    private function parsedNoteTexts(): array
    {
        $texts = array_map(fn (array $note): string => $note['text'], $this->invoice->notes ?? []);

        return array_filter($texts, fn (string $text): bool => trim($text) !== '');
    }

    /**
     * Why the foreign classification is unclear, from the signals kept by {@see EbillingDocument::flagForeignReview()}.
     */
    private function foreignUnclearBanner(EbillingDocument $document): string
    {
        $review = $document->foreignReview() ?? [];
        $vat = $review['vat_amount'] ?? null;

        return __('e-billing::fields.banner_held_foreign_unclear', [
            'reason' => __('e-billing::fields.foreign_unclear_reason.'.($review['matched_rule'] ?? ''), [
                'country' => $review['country'] ?? '?',
                'vat' => $vat !== null ? number_format($vat, 2, ',', '.') : '?',
                'vat_id' => $review['customer_vat_id'] ?? __('e-billing::fields.foreign_unclear_no_vat_id'),
            ]),
        ]);
    }

    /**
     * @return array{color: string, text: string}
     */
    public function statusBanner(): array
    {
        // The approval decision supersedes the review stage, e.g. "confirmed, waiting for approval".
        $approval = $this->document?->resolveApprovalStatusEnum();
        if ($approval === DocumentApprovalStatus::Rejected && $this->document->isMarkedForeign()) {
            return [
                'color' => 'blue',
                'text' => __('e-billing::fields.banner_marked_foreign', [
                    'country' => $this->document->ignored_reason['country'] ?? '?',
                    'date' => $this->document->approval_acted_at?->format('d.m.Y') ?? '?',
                ]),
            ];
        }

        if ($approval === DocumentApprovalStatus::Approved || $approval === DocumentApprovalStatus::Rejected) {
            return [
                'color' => $approval === DocumentApprovalStatus::Approved ? 'green' : 'red',
                'text' => ($approval === DocumentApprovalStatus::Approved ? '✓ ' : '').$approval->label(),
            ];
        }

        if ($approval === DocumentApprovalStatus::Pending && $this->document?->isHeldForApproval()) {
            return [
                'color' => 'yellow',
                'text' => match ($this->document->heldForApprovalReason()) {
                    'format_preference_unavailable' => __('e-billing::fields.banner_held_format_preference_unavailable'),
                    EbillingDocument::HOLD_REASON_FOREIGN_UNCLEAR => $this->foreignUnclearBanner($this->document),
                    default => __('e-billing::fields.banner_held_for_approval'),
                },
            ];
        }

        $status = $this->document?->review_status;
        if (! $status instanceof InvoiceProcessingStatus) {
            $raw = $this->document?->getAttributes()['review_status'] ?? null;
            $status = is_string($raw) && $raw !== ''
                ? InvoiceProcessingStatus::tryFrom($raw)
                : null;
        }

        if ($status === null) {
            return [
                'color' => 'default',
                'text' => '',
            ];
        }

        return match ($status) {
            InvoiceProcessingStatus::ParserCreated => [
                'color' => 'red',
                'text' => __('e-billing::fields.banner_incomplete'),
            ],
            InvoiceProcessingStatus::DbValidated => [
                'color' => 'yellow',
                'text' => __('e-billing::fields.banner_db_validated'),
            ],
            InvoiceProcessingStatus::HumanConfirmed => [
                'color' => 'blue',
                'text' => __('e-billing::fields.banner_human_confirmed'),
            ],
            InvoiceProcessingStatus::Validated => [
                'color' => 'green',
                'text' => __('e-billing::fields.banner_validated'),
            ],
        };
    }

    /**
     * @return array{color: string, text: string}|null
     */
    public function gatewayStatusBanner(): ?array
    {
        $status = $this->document?->gateway_status;
        if (! $status instanceof EBillingAttachmentProcessingStatus) {
            return null;
        }

        if ($this->isPipelineRunning()) {
            return [
                'color' => 'blue',
                'text' => $status->label(),
            ];
        }

        if (! $status->isFailure()) {
            return null;
        }

        return [
            'color' => 'red',
            'text' => $status->label(),
        ];
    }

    /**
     * Generation or validation is queued or running, e.g. after leave-edit; the page polls until it ends.
     */
    public function isPipelineRunning(): bool
    {
        return $this->document instanceof EbillingDocument
            && app(DocumentEditGuard::class)->isPipelineRunning($this->document);
    }

    /**
     * Why a pending document cannot be approved yet (ADR 0004), on one line for the disabled approve action's tooltip.
     */
    public function approvalBlockReason(): ?string
    {
        $block = $this->approvalBlock();
        if ($block === null) {
            return null;
        }

        return $block['fields'] === [] ? $block['message'] : $block['message'].' '.implode(', ', $block['fields']);
    }

    /**
     * Fields that still need review, shown while editing even once confirming has accepted them for approval.
     *
     * @return list<string> field labels
     */
    public function reviewFieldLabels(): array
    {
        return $this->document instanceof EbillingDocument
            ? array_map(InvoiceFieldLabels::label(...), $this->document->humanReviewBlockingFields())
            : [];
    }

    /**
     * Why a pending document cannot be approved yet, for the status banner: the message, and for field-based
     * reasons the labels of the fields to check, listed one per line.
     *
     * @return array{message: string, fields: list<string>}|null
     */
    public function approvalBlock(): ?array
    {
        $document = $this->document;
        if (! $document instanceof EbillingDocument
            || ! (bool) config('e-billing.approval.required', true)
            || $document->resolveApprovalStatusEnum() !== DocumentApprovalStatus::Pending) {
            return null;
        }

        $reason = app(DocumentApprovalGuard::class)->blockReason($document);
        if ($reason === null) {
            return null;
        }

        $fields = match ($reason) {
            DocumentApprovalGuard::BLOCK_HUMAN_REVIEW_REQUIRED => $document->humanReviewBlockingFields(),
            DocumentApprovalGuard::BLOCK_MUST_FIELD_MISSING => EbillingDocument::missingMustFields(
                is_array($document->field_validations) ? $document->field_validations : null,
                $document->profileDocumentType(),
            ),
            default => [],
        };

        return [
            'message' => __('e-billing::fields.approval_blocked.'.$reason),
            'fields' => array_map(InvoiceFieldLabels::label(...), $fields),
        ];
    }

    public function validationScore(): ?int
    {
        return $this->document?->validation_score;
    }

    /**
     * Count of fields (invoice + line items) with status "needs review" or "missing".
     */
    public function attentionFieldCount(): int
    {
        $n = 0;
        $invoiceFv = is_array($this->document?->field_validations) ? $this->document->field_validations : [];

        foreach ($invoiceFv as $field => $entry) {
            if ($field === 'lines' || ! is_array($entry)) {
                continue;
            }
            $st = $entry['status'] ?? '';
            if (is_string($st) && in_array($st, ['needs_review', 'missing'], true)) {
                $n++;
            }
        }

        $linesFv = $invoiceFv['lines'] ?? null;
        if (is_array($linesFv)) {
            foreach ($linesFv as $lineFieldValidations) {
                if (! is_array($lineFieldValidations)) {
                    continue;
                }
                foreach ($lineFieldValidations as $entry) {
                    if (! is_array($entry)) {
                        continue;
                    }
                    $st = $entry['status'] ?? '';
                    if (is_string($st) && in_array($st, ['needs_review', 'missing'], true)) {
                        $n++;
                    }
                }
            }
        }

        return $n;
    }

    public function formatValue(string $field): mixed
    {
        $value = $this->resolveFieldValue($field);

        if ($value === null || $value === '') {
            return null;
        }

        if (in_array($field, ['customer_address', 'supplier_address', 'delivery_address'], true)) {
            return is_string($value) ? $value : null;
        }

        if ($field === 'supplier_bank_accounts') {
            if (! is_array($value)) {
                return null;
            }

            $formatted = $this->formatBankAccounts($value);

            return $formatted === [] ? null : $formatted;
        }

        if (in_array($field, [
            'net_total', 'vat_amount', 'gross_total', 'paid_amount', 'discount_amount',
            'shipping_cost', 'freight_flat_rate', 'packaging_cost', 'minimum_quantity_surcharge',
            'certificate_cost', 'customs_cost', 'totals_reconciliation',
        ], true) && is_numeric($value)) {
            return number_format((float) $value, 2, ',', '.');
        }

        if ($field === 'vat_rate' && is_numeric($value)) {
            return number_format((float) $value, 2, ',', '.').' %';
        }

        if ($field === 'discount_percent' && is_numeric($value)) {
            return number_format((float) $value, 2, ',', '.').' %';
        }

        if (in_array($field, [
            'invoice_date',
            'due_date',
            'order_date',
            'delivery_date',
            'preceding_invoice_date',
        ], true)
            && is_string($value) && $value !== '') {
            try {
                return Carbon::parse($value)->format('d.m.Y');
            } catch (\Throwable) {
                return $value;
            }
        }

        return is_scalar($value) ? $value : null;
    }

    private function resolveFieldValue(string $field): mixed
    {
        if (array_key_exists($field, HeaderChargeResolver::FIELD_SPECS)) {
            return HeaderChargeResolver::resolveAmount($this->invoice->allowanceCharges, $field);
        }

        if ($field === 'discount_reason') {
            return HeaderChargeResolver::discountCharge($this->invoice->allowanceCharges)?->reason_text;
        }

        $precedingReference = PrecedingInvoiceReferences::first($this->invoice->preceding_invoices);

        return match ($field) {
            'buyer_email' => $this->document?->recipientEmail(),
            'customer_name' => $this->invoice->buyer?->name,
            'customer_vat_id' => $this->invoice->buyer?->vat_id,
            'customer_tax_number' => $this->invoice->buyer?->tax_number,
            'customer_address' => PartyAddressFormatter::format($this->invoice->buyer),
            'country' => $this->invoice->buyer?->address?->country_code,
            'supplier_name' => $this->invoice->seller?->name,
            'supplier_vat_id' => $this->invoice->seller?->vat_id,
            'supplier_tax_number' => $this->invoice->seller?->tax_number,
            'supplier_legal_registration_id' => $this->invoice->seller?->legal_registration_id,
            'supplier_additional_legal_information' => $this->invoice->seller?->additional_legal_information,
            'supplier_address' => PartyAddressFormatter::format($this->invoice->seller),
            'agent' => $this->invoice->seller?->contact?->name,
            'supplier_email' => $this->invoice->seller?->contact?->email,
            'supplier_phone' => $this->invoice->seller?->contact?->phone,
            'supplier_bank_accounts' => $this->invoice->payment_means?->bank_accounts ?? [],
            'payment_means' => $this->invoice->payment_means?->payment_means_code,
            'vat_category' => $this->invoice->vat_category,
            // Keep empty when no distinct consignee (ADR 0020 / 0014).
            'delivery_address' => PartyAddressFormatter::format($this->invoice->delivery),
            'preceding_invoice_number' => $precedingReference['number'] ?? null,
            'preceding_invoice_date' => $precedingReference['date'] ?? null,
            // Difference to the printed net total; only known once the document has been validated.
            'totals_reconciliation' => $this->totalsReconciliationDifference(),
            'allowance_charge_reason_codes' => $this->uncodedAllowanceChargeCount(),
            default => $this->invoice->getAttribute($field),
        };
    }

    /**
     * How many allowances and charges still lack a valid reason code; known once the document is validated.
     */
    private function uncodedAllowanceChargeCount(): ?string
    {
        $validations = $this->document?->field_validations;
        $entry = is_array($validations) ? ($validations['allowance_charge_reason_codes'] ?? null) : null;

        return is_array($entry) && ($entry['status'] ?? null) !== 'not_applicable'
            ? (string) count(is_array($entry['charges'] ?? null) ? $entry['charges'] : [])
            : null;
    }

    private function totalsReconciliationDifference(): ?string
    {
        $validations = $this->document?->field_validations;
        $entry = is_array($validations) ? ($validations['totals_reconciliation'] ?? null) : null;

        if (! is_array($entry)) {
            return null;
        }

        $difference = $entry['difference'] ?? null;

        return is_string($difference) ? $difference : '0.00';
    }

    private function documentType(): ?string
    {
        $type = $this->invoice->document_type;

        return $type !== '' ? $type : null;
    }

    /**
     * Link to the stored invoice a preceding-invoice reference resolved to (ADR 0009 addendum).
     *
     * @param  array<string, mixed>|null  $validation
     */
    private function fieldUrl(string $field, ?array $validation): ?string
    {
        $matchedId = $validation['matched_id'] ?? null;

        if ($field !== 'preceding_invoice_number' || ! is_string($matchedId) || $matchedId === '') {
            return null;
        }

        return InvoiceResource::getUrl('view', ['record' => $matchedId]);
    }

    /**
     * @param  list<BankAccount|array<string, mixed>>|array<int, BankAccount|array<string, mixed>>  $accounts
     * @return list<array{iban: ?string, bic: ?string, bank_name: ?string}>
     */
    private function formatBankAccounts(array $accounts): array
    {
        return array_values(array_map(static function (mixed $acc): array {
            if ($acc instanceof BankAccount) {
                return [
                    'iban' => $acc->iban !== '' ? $acc->iban : null,
                    'bic' => $acc->bic,
                    'bank_name' => $acc->bank_name,
                ];
            }

            if (! is_array($acc)) {
                return ['iban' => null, 'bic' => null, 'bank_name' => null];
            }

            return [
                'iban' => isset($acc['iban']) && is_string($acc['iban']) && $acc['iban'] !== '' ? $acc['iban'] : null,
                'bic' => isset($acc['bic']) && is_string($acc['bic']) ? $acc['bic'] : null,
                'bank_name' => isset($acc['bank_name']) && is_string($acc['bank_name']) ? $acc['bank_name'] : null,
            ];
        }, $accounts));
    }

    /**
     * @param  list<string>  $fieldNames
     * @return list<FieldViewData>
     */
    private function buildFields(array $fieldNames): array
    {
        $validations = is_array($this->document?->field_validations) ? $this->document->field_validations : [];

        $fields = array_map(function (string $name) use ($validations): FieldViewData {
            $entry = $validations[$name] ?? null;
            $validation = is_array($entry) ? $entry : null;
            $rawValue = $this->resolveFieldValue($name);
            $validation = $this->resolveDisplayValidation($name, $rawValue, $validation);
            $status = is_array($validation) && isset($validation['status']) && is_string($validation['status'])
                ? $validation['status']
                : '';

            return new FieldViewData(
                field: $name,
                label: InvoiceFieldLabels::label($name),
                btNumber: InvoiceFieldLabels::btNumber($name),
                value: ($validation['source'] ?? null) === 'lines'
                    ? $this->valuesFromLines($name)
                    : $this->formatValue($name),
                validation: $validation,
                hint: InvoiceFieldLabels::hint($name, $status, $validation),
                url: $this->fieldUrl($name, $validation),
                editKey: ReviewFieldCatalog::invoiceKey($name),
            );
        }, $fieldNames);

        $fields = array_merge(...array_map(
            fn (FieldViewData $field): array => [$field, ...$this->itemizedChargeRows($field)],
            $fields,
        ));

        return InvoiceUiPresentation::withoutHidden(
            $fields,
            InvoiceUiPresentation::hiddenInvoiceFields($this->documentType()),
        );
    }

    /**
     * The distinct values the lines carry for a header field satisfied by them, one per row of text;
     * delivery dates include the lines' partial deliveries.
     */
    private function valuesFromLines(string $field): ?string
    {
        $values = $field === 'delivery_date'
            ? DeliveryDateTransmission::distinctDates(null, $this->invoice->lines)
            : $this->invoice->lines
                ->map(fn ($line): string => trim((string) $line->getAttribute($field)))
                ->filter(fn (string $value): bool => $value !== '')
                ->unique()
                ->values()
                ->all();

        if (in_array($field, ['delivery_date', 'order_date'], true)) {
            $values = array_map(static function (string $value): string {
                $normalized = DeliveryDateTransmission::normalize($value);

                return $normalized !== null ? Carbon::parse($normalized)->format('d.m.Y') : $value;
            }, $values);
        }

        return $values === [] ? null : implode("\n", array_values(array_unique($values)));
    }

    /**
     * One row per charge below the sum row when a charge field is itemized (e.g. Versand per delivery).
     *
     * @return list<FieldViewData>
     */
    private function itemizedChargeRows(FieldViewData $sumRow): array
    {
        return array_map(fn (InvoiceAllowanceCharge $charge): FieldViewData => new FieldViewData(
            field: $sumRow->field,
            label: (string) $charge->reason_text,
            btNumber: $sumRow->btNumber,
            value: number_format((float) $charge->amount, 2, ',', '.'),
            validation: $sumRow->validation,
            hint: null,
            editKey: ReviewFieldCatalog::chargeKey($charge),
        ), HeaderChargeResolver::itemizedCharges($this->invoice->allowanceCharges, $sumRow->field));
    }

    /**
     * Avoid showing "parsed" for empty fields when stored validations pre-date the field
     * or were never recomputed after a schema change.
     *
     * Exception: header delivery_address empty means no distinct consignee (ADR 0014/0020) —
     * display as not_applicable ("empty and rightly so"), never must-missing or
     * db_validated on a blank Warenempfänger.
     *
     * @return array{status: string, source?: string}|null
     */
    private function resolveDisplayValidation(string $field, mixed $rawValue, ?array $storedValidation): ?array
    {
        $hasValue = ! ($rawValue === null || $rawValue === '' || (is_array($rawValue) && $rawValue === []));

        if ($field === 'delivery_address' && ! $hasValue) {
            return ['status' => 'not_applicable'];
        }

        if ($storedValidation !== null) {
            $storedStatus = $storedValidation['status'] ?? null;
            // Empty header, present on every line (e.g. orders of a multi-order invoice).
            $satisfiedByLines = ($storedValidation['source'] ?? null) === 'lines';
            if ($hasValue || $satisfiedByLines || ! in_array($storedStatus, ['parsed', 'validated', 'db_validated'], true)) {
                return $storedValidation;
            }
        }

        if ($hasValue) {
            return ['status' => 'parsed'];
        }

        // Display-only inbox To: empty means missing, not "not applicable".
        if ($field === 'buyer_email') {
            return ['status' => 'missing'];
        }

        $priority = FieldValidationProfile::priority($field, $this->documentType());

        if ($priority === 'could') {
            return ['status' => 'not_applicable'];
        }

        if ($priority === 'must') {
            return ['status' => 'missing'];
        }

        return [
            'status' => in_array($field, FieldValidationProfile::contextualShould($this->documentType()), true)
                ? 'missing'
                : 'not_applicable',
        ];
    }

    public function approvalStatusLabel(): ?string
    {
        $status = $this->document?->resolveApprovalStatusEnum();

        return $status?->label();
    }
}
