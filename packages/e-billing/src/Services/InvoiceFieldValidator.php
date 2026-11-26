<?php

declare(strict_types=1);

namespace Moox\EBilling\Services;

use Moox\Data\Models\StaticAllowanceReason;
use Moox\Data\Models\StaticChargeReason;
use Moox\Data\Models\StaticCountry;
use Moox\EBilling\Actions\RecordAttributionAction;
use Moox\EBilling\Adapters\ZugferdAddressAdapter;
use Moox\EBilling\Data\BuyerLookup;
use Moox\EBilling\Data\BuyerMasterData;
use Moox\EBilling\Data\BuyerMasterDataResult;
use Moox\EBilling\Data\InvoiceLine as InvoiceLineDto;
use Moox\EBilling\Enums\AttributionRole;
use Moox\EBilling\Enums\AttributionSource;
use Moox\EBilling\Enums\InvoiceProcessingStatus;
use Moox\EBilling\Events\InvoiceValidationCompleted;
use Moox\EBilling\Models\EbillingDocument;
use Moox\EBilling\Support\AllowanceChargeReasonCodes;
use Moox\EBilling\Support\AttributionCorroborator;
use Moox\EBilling\Support\DeliveryDateTransmission;
use Moox\EBilling\Support\DocumentClassification;
use Moox\EBilling\Support\FieldValidationProfile;
use Moox\EBilling\Support\HeaderChargeResolver;
use Moox\EBilling\Support\InvoiceNumberDuplicateChecker;
use Moox\EBilling\Support\LineAllowanceChargeResolver;
use Moox\EBilling\Support\PaymentDiscounts;
use Moox\EBilling\Support\PrecedingInvoiceReferences;
use Moox\EBilling\Support\UnrecognizedFields;
use Moox\Invoice\Models\Invoice;
use Moox\Invoice\Models\InvoiceAllowanceCharge;
use Moox\Invoice\Models\InvoiceLine;
use Moox\Invoice\Support\En16931\Address;
use Moox\Invoice\Support\En16931\Party;
use Moox\Zugferd\Support\ShipToPartyEquality;
use RuntimeException;

/**
 * @phpstan-import-type AddressDivergence from AttributionCorroborator
 */
class InvoiceFieldValidator
{
    /**
     * Seller fields taken from `e-billing.supplier`: printed text the parser reports for them means the
     * print deviates from the configured seller.
     */
    private const CONFIGURED_SELLER_FIELDS = [
        'supplier_name', 'supplier_vat_id', 'supplier_tax_number', 'supplier_address', 'supplier_bank_accounts',
        'supplier_email', 'supplier_phone', 'supplier_legal_registration_id', 'supplier_additional_legal_information',
    ];

    /** BT-3 of the invoice being validated; selects the MoSCoW profile (ADR 0009). */
    private ?string $profileDocumentType = null;

    /**
     * The moox/data alpha-2 country codes, read once per validation run.
     *
     * @var array<string, true>|null
     */
    private ?array $knownCountryCodes = null;

    /**
     * Populate field_validations on the document (invoice-level + lines sub-structure) and,
     * when the buyer resolver matched, attribute the document to the returned reference (ADR 0020).
     * Without a match an existing attribution is left alone.
     *
     * Does NOT change review_status or fire events.
     */
    public function fillFieldValidations(EbillingDocument $document): void
    {
        $this->guardAgainstRevalidation($document);
        $this->knownCountryCodes = null;

        $invoice = $this->resolveInvoice($document);

        $this->profileDocumentType = $invoice->document_type;
        $invoiceFields = FieldValidationProfile::invoiceFields($this->profileDocumentType);
        $lineFields = FieldValidationProfile::lineFields($this->profileDocumentType);

        $invoice->loadMissing(['allowanceCharges', 'lines.allowanceCharges']);

        $buyerSource = $document->activeAttribution(AttributionRole::Buyer)?->attribution_source;
        $isManualAttribution = $buyerSource === AttributionSource::Manual;
        $masterData = $this->resolveBuyer($invoice, $document, $isManualAttribution);

        $invoiceValidations = [];
        foreach ($invoiceFields as $field => $priority) {
            $invoiceValidations[$field] = $this->validateInvoiceField(
                $invoice,
                $field,
                $priority,
                $masterData,
                $isManualAttribution,
                $document,
            );
        }

        $invoiceValidations = $this->applyRequiredOneOfGroups($invoice, $invoiceValidations);
        $invoiceValidations['allowance_charge_reason_codes'] = $this->validateAllowanceChargeReasonCodesField($invoice);

        foreach (
            UnrecognizedFields::normalize($document->bill_data['unrecognized_fields'] ?? null) as $field => $printed
        ) {
            if (in_array($invoiceValidations[$field]['status'] ?? null, ['parsed', 'missing'], true)) {
                $invoiceValidations[$field] = [
                    'status' => 'needs_review',
                    'reason' => in_array($field, self::CONFIGURED_SELLER_FIELDS, true) ? 'printed_differs_from_config' : 'unrecognized',
                    'printed' => $printed,
                ];
            }
        }

        $unrecognizedByPosition = $this->unrecognizedFieldsByPosition($document);
        $lineValidations = [];
        foreach ($invoice->lines as $line) {
            $lineValidations[(string) $line->getKey()] = $this->validateInvoiceLine(
                $invoice,
                $line,
                $lineFields,
                $masterData->buyer,
                $unrecognizedByPosition[(int) $line->position] ?? [],
            );
        }

        $invoiceValidations['lines'] = $lineValidations;

        $document->field_validations = $invoiceValidations;

        $document->validation_score = $document->calculateValidationScore();
        $document->syncApprovalFlagsFromFieldValidations();

        $buyer = $isManualAttribution ? null : $masterData->buyer;

        $document->getConnection()->transaction(function () use ($document, $buyer): void {
            $document->save();

            if ($buyer instanceof BuyerMasterData) {
                app(RecordAttributionAction::class)
                    ->executeBuyer($document, $buyer->party, $buyer->contact, AttributionSource::Auto);
            }
        });
    }

    /**
     * Full validation flow: populates field_validations, advances review_status, fires {@see InvoiceValidationCompleted}.
     */
    public function validate(EbillingDocument $document): void
    {
        $this->fillFieldValidations($document);

        $this->applyReviewStatusFromFieldValidations($document);

        $document->refresh();

        event(new InvoiceValidationCompleted(
            document: $document,
            needsHumanReview: $document->needsHumanReview(),
        ));
    }

    /**
     * Re-evaluates review_status after a severity release or other field_validations change
     * without re-running full validation.
     */
    public function refreshReviewOutcome(EbillingDocument $document): void
    {
        $this->applyReviewStatusFromFieldValidations($document);
    }

    private function applyReviewStatusFromFieldValidations(EbillingDocument $document): void
    {
        $documentType = $document->profileDocumentType();
        $invoiceFields = FieldValidationProfile::invoiceFields($documentType);
        $lineFields = FieldValidationProfile::lineFields($documentType);

        if ($this->allMustAndShouldFieldsAreClean($document, $invoiceFields, $lineFields)) {
            $document->transitionTo(InvoiceProcessingStatus::Validated);
        } else {
            $document->transitionTo(InvoiceProcessingStatus::DbValidated);
        }
    }

    private function guardAgainstRevalidation(EbillingDocument $document): void
    {
        $status = $document->review_status;
        if ($status instanceof InvoiceProcessingStatus) {
            $current = $status;
        } else {
            $raw = $document->getAttributes()['review_status'] ?? InvoiceProcessingStatus::ParserCreated->value;
            $current = InvoiceProcessingStatus::from((string) $raw);
        }

        if (in_array($current, [InvoiceProcessingStatus::HumanConfirmed, InvoiceProcessingStatus::Validated], true)) {
            throw new RuntimeException(
                "Cannot re-validate EbillingDocument #{$document->id}: review_status is '{$current->value}'. "
                .'Reset to an earlier status before re-validating.'
            );
        }
    }

    private function resolveInvoice(EbillingDocument $document): Invoice
    {
        $invoice = $document->invoice;

        if (! $invoice instanceof Invoice) {
            throw new RuntimeException(
                "Cannot validate EbillingDocument #{$document->id}: no linked invoice."
            );
        }

        return $invoice;
    }

    /**
     * A manual attribution is resolved by its reference; otherwise the resolver finds the buyer.
     */
    private function resolveBuyer(
        Invoice $invoice,
        EbillingDocument $document,
        bool $isManualAttribution,
    ): BuyerMasterDataResult {
        $text = fn (mixed $value): ?string => $this->isScalarEmpty($value) ? null : trim((string) $value);

        $lookup = new BuyerLookup(
            customerNumber: $text($invoice->customer_number),
            name: $text($invoice->buyer?->name),
            vatId: $text($invoice->buyer?->vat_id),
            reference: $isManualAttribution ? $document->activeParty(AttributionRole::Buyer) : null,
        );

        return app(BuyerMasterDataLookup::class)->resolve($lookup, $document);
    }

    /**
     * A parsed buyer field when no master data could be consulted: a review hint (`review`, the default) or
     * accepted as parsed (`trust_parsed`). Never blocks generation (ADR 0020).
     *
     * @return array{status: string, reason?: string}
     */
    private function masterDataUnavailableEntry(): array
    {
        return config('e-billing.master_data.when_unavailable', 'review') === 'trust_parsed'
            ? ['status' => 'parsed']
            : ['status' => 'needs_review', 'reason' => 'master_data_unavailable'];
    }

    /**
     * @param  array<string, string>  $invoiceFields
     * @param  array<string, string>  $lineFields
     */
    private function allMustAndShouldFieldsAreClean(
        EbillingDocument $document,
        array $invoiceFields,
        array $lineFields,
    ): bool {
        $validations = is_array($document->field_validations) ? $document->field_validations : [];
        $severityReleases = is_array($document->severity_releases) ? $document->severity_releases : null;

        foreach ($invoiceFields as $field => $priority) {
            if (! is_string($field) || ! is_string($priority)) {
                continue;
            }
            if (! in_array($priority, ['must', 'should'], true)) {
                continue;
            }
            $status = $this->readNestedFieldStatus($validations, $field);
            if (! EbillingDocument::fieldValidationAllowsValidatedTransition($status, $priority, $severityReleases, $field)) {
                return false;
            }
        }

        $linesValidations = $validations['lines'] ?? null;
        if (! is_array($linesValidations)) {
            return true;
        }

        foreach ($linesValidations as $lineId => $lineValidations) {
            if (! is_array($lineValidations)) {
                continue;
            }
            foreach ($lineFields as $field => $priority) {
                if (! is_string($field) || ! is_string($priority)) {
                    continue;
                }
                if (! in_array($priority, ['must', 'should'], true)) {
                    continue;
                }
                $status = $this->readNestedFieldStatus($lineValidations, $field);
                if (! EbillingDocument::fieldValidationAllowsValidatedTransition($status, $priority, $severityReleases, $field, (string) $lineId)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * @return array{status: string, source?: string, matched_id?: string}
     */
    private function validateInvoiceField(
        Invoice $invoice,
        string $field,
        string $priority,
        BuyerMasterDataResult $masterData,
        bool $isManualAttribution = false,
        ?EbillingDocument $document = null,
    ): array {
        $buyer = $masterData->buyer;

        return match ($field) {
            'invoice_number' => $this->validateInvoiceNumberField($invoice, $priority),
            'document_type' => $this->validateDocumentTypeField($invoice, $priority, $document),
            'customer_number',
            'customer_name',
            'customer_vat_id',
            'country',
            'customer_address' => $this->validateBuyerField(
                $invoice,
                $field,
                $priority,
                $masterData,
                $isManualAttribution,
                $document,
            ),
            'buyer_email' => $this->validateBuyerEmailField($document, $priority),
            'delivery_address' => $this->flagUnknownCountry(
                $this->validateDeliveryAddressField($invoice->delivery, null, $invoice->buyer, $buyer),
                $invoice->delivery?->address->country_code,
            ),
            'supplier_address' => $this->flagUnknownCountry(
                $this->validateGenericInvoiceField($invoice, $field, $priority),
                $invoice->seller?->address->country_code,
            ),
            'shipping_cost', 'packaging_cost', 'minimum_quantity_surcharge', 'freight_flat_rate',
            'certificate_cost', 'customs_cost',
            'discount_amount', 'discount_percent' => $this->validateHeaderChargeField($invoice, $field, $priority),
            'discount_reason' => $this->validateDiscountReasonField($invoice, $priority),
            'delivery_date' => $this->validateDeliveryDateField($invoice, $priority),
            'totals_reconciliation' => $this->validateTotalsReconciliationField($invoice),
            'preceding_invoice_number' => $this->validatePrecedingInvoiceNumberField($invoice, $priority),
            'payment_terms' => $this->validatePaymentTermsField($invoice, $priority),
            'paid_amount' => $this->validatePaidAmountField($invoice, $priority),
            default => $this->validateGenericInvoiceField($invoice, $field, $priority),
        };
    }

    /**
     * BT-113 may not exceed the gross total (BT-112) or carry the opposite sign: the amount due (BT-115)
     * would turn negative or flip its sign, which is almost always a typing error.
     *
     * @return array{status: string, reason?: string}
     */
    private function validatePaidAmountField(Invoice $invoice, string $priority): array
    {
        if ($invoice->paid_amount === null) {
            return $this->validateGenericInvoiceField($invoice, 'paid_amount', $priority);
        }

        $paid = (float) $invoice->paid_amount;
        $gross = (float) $invoice->gross_total;

        if (abs($paid) > abs($gross) || $paid * $gross < 0) {
            return ['status' => 'needs_review', 'reason' => 'paid_amount_exceeds_gross'];
        }

        return ['status' => 'parsed'];
    }

    /**
     * BT-3 against the type the uploader declared (ADR 0011 addendum): a parsed type the declaration could
     * not replace, e.g. an invoice (380) uploaded as a corrected invoice, is a review case, never overwritten.
     *
     * @return array{status: string, reason?: string}
     */
    private function validateDocumentTypeField(Invoice $invoice, string $priority, ?EbillingDocument $document): array
    {
        $generic = $this->validateGenericInvoiceField($invoice, 'document_type', $priority);
        $declared = $document instanceof EbillingDocument ? DocumentClassification::declaredFor($document) : null;

        if ($declared !== null && ($generic['status'] ?? null) === 'parsed' && $declared !== $invoice->document_type) {
            return ['status' => 'needs_review', 'reason' => 'declared_document_type_mismatch'];
        }

        return $generic;
    }

    /**
     * A printed early-payment discount amount must be its percent of the tier's base (the amount due when the
     * tier has none), within one rounding cent; otherwise the tier was misread or the document is inconsistent.
     *
     * @return array<string, mixed>
     */
    private function validatePaymentTermsField(Invoice $invoice, string $priority): array
    {
        $cents = static fn (float $amount): int => (int) round($amount * 100);

        foreach (PaymentDiscounts::normalize($invoice->payment_discounts) as $discount) {
            if ($discount['amount'] === null) {
                continue;
            }

            // Without its own base a tier applies to the amount due (BT-115 = BT-112 − BT-113).
            $base = $discount['base_amount'] ?? (float) $invoice->gross_total - (float) $invoice->paid_amount;
            $expected = $cents($base * $discount['percent'] / 100);

            if (abs($expected - $cents($discount['amount'])) > 1) {
                return [
                    'status' => 'needs_review',
                    'reason' => 'payment_discount_mismatch',
                    'expected' => number_format($expected / 100, 2, '.', ''),
                    'printed' => number_format($discount['amount'], 2, '.', ''),
                ];
            }
        }

        return $this->validateGenericInvoiceField($invoice, 'payment_terms', $priority);
    }

    /**
     * BT-25: looks the referenced invoice up among stored documents (separators ignored).
     * Not finding it, or finding a different BT-26 date, is a warning (`reason`), never a blocking status:
     * invoices older than the system are legitimately unknown (ADR 0009 addendum).
     *
     * @return array{status: string, reason?: string, matched_id?: string}
     */
    private function validatePrecedingInvoiceNumberField(Invoice $invoice, string $priority): array
    {
        $generic = $this->validateGenericInvoiceField($invoice, 'preceding_invoice_number', $priority);

        if (($generic['status'] ?? null) !== 'parsed') {
            return $generic;
        }

        $reference = PrecedingInvoiceReferences::first($invoice->preceding_invoices);
        if ($reference === null) {
            return $generic;
        }

        $original = $this->findPrecedingInvoice($invoice, $reference['number']);

        if (! $original instanceof Invoice) {
            return ['status' => 'parsed', 'reason' => 'preceding_invoice_not_found'];
        }

        $originalDate = substr((string) $original->invoice_date, 0, 10);

        if ($reference['date'] !== null && $originalDate !== $reference['date']) {
            return [
                'status' => 'parsed',
                'reason' => 'preceding_invoice_date_mismatch',
                'matched_id' => (string) $original->getKey(),
            ];
        }

        return ['status' => 'parsed', 'matched_id' => (string) $original->getKey()];
    }

    private function findPrecedingInvoice(Invoice $invoice, string $number): ?Invoice
    {
        $comparable = PrecedingInvoiceReferences::comparableNumber($number);
        $digits = preg_replace('/\D/', '', $number);

        if ($comparable === '' || $digits === null || $digits === '') {
            return null;
        }

        // Narrow in SQL on the digit run, then compare separator-insensitively in PHP.
        return $invoice->newQuery()
            ->whereKeyNot($invoice->getKey())
            ->whereNotIn('document_type', FieldValidationProfile::profiledDocumentTypes())
            ->where('invoice_number', 'like', '%'.substr($digits, 0, 5).'%')
            ->orderByDesc('is_current')
            ->get()
            ->first(fn (Invoice $candidate): bool => PrecedingInvoiceReferences::comparableNumber(
                (string) $candidate->invoice_number,
            ) === $comparable);
    }

    /**
     * @return array{status: string, source?: string, matched_id?: string, reason?: string}
     */
    private function validateInvoiceNumberField(Invoice $invoice, string $priority): array
    {
        $generic = $this->validateGenericInvoiceField($invoice, 'invoice_number', $priority);

        if (($generic['status'] ?? null) !== 'parsed') {
            return $generic;
        }

        $duplicate = (new InvoiceNumberDuplicateChecker)->findDuplicate($invoice);

        if ($duplicate instanceof Invoice) {
            return [
                'status' => 'needs_review',
                'reason' => 'duplicate_invoice_number',
                'matched_id' => (string) $duplicate->getKey(),
            ];
        }

        return $generic;
    }

    /**
     * The buyer fields checked against master data (ADR 0020). Empty → MoSCoW; master data unavailable → review
     * hint or parsed ({@see self::masterDataUnavailableEntry()}); no match → only an unknown customer number needs
     * review; a match is corroborated field by field. A manual attribution always reports its customer number.
     *
     * @return array<string, mixed>
     */
    private function validateBuyerField(
        Invoice $invoice,
        string $field,
        string $priority,
        BuyerMasterDataResult $masterData,
        bool $isManualAttribution,
        ?EbillingDocument $document,
    ): array {
        $buyer = $masterData->buyer;
        $address = $invoice->buyer?->address;
        $value = match ($field) {
            'customer_number' => $invoice->customer_number,
            'customer_name' => $invoice->buyer?->name,
            'customer_vat_id' => $invoice->buyer?->vat_id,
            'country' => $address?->country_code,
            default => null,
        };

        $manualBuyer = $isManualAttribution ? $document?->activeParty(AttributionRole::Buyer) : null;
        if ($field === 'customer_number' && $manualBuyer !== null) {
            return $this->validateManualCustomerNumberField($value, $masterData, $manualBuyer->id);
        }

        $isEmpty = $field === 'customer_address'
            ? $this->isEn16931AddressEmpty($address)
            : $this->isScalarEmpty($value);
        if ($isEmpty) {
            return $this->entryForEmptyField($field, $priority, false);
        }

        // The code check needs no master data, so it runs before the master-data guards.
        if ($field === 'country' && ! $this->isKnownCountryCode((string) $value)) {
            return $this->unknownCountryCodeEntry((string) $value);
        }

        if ($masterData->isUnavailable()) {
            return $this->masterDataUnavailableEntry();
        }

        if (! $buyer instanceof BuyerMasterData) {
            return $field === 'customer_number' ? ['status' => 'needs_review'] : ['status' => 'parsed'];
        }

        $corroborator = new AttributionCorroborator;

        return match ($field) {
            'customer_number' => $this->matchedEntry(
                ! $buyer->isReviewable && ! $this->customerNumberDiffers($value, $buyer),
                $buyer->party->id,
            ),
            'customer_name' => $this->buyerNameEntry(
                $corroborator->nameDivergence((string) $value, $buyer),
                $buyer->party->id,
            ),
            'customer_vat_id' => $this->comparedEntry(
                $corroborator->compareVat((string) $value, $buyer->vatId),
                $buyer->party->id,
                'validated',
            ),
            'country' => $this->comparedEntry(
                $corroborator->compareCountry((string) $value, $buyer),
                $buyer->party->id,
                'db_validated',
            ),
            default => $this->validateCustomerAddressField($address, $priority, $buyer),
        };
    }

    /**
     * A person attributed the document: the attribution is reported even without a printed customer number.
     *
     * @return array{status: string, source: string, matched_id: string, reason?: string}
     */
    private function validateManualCustomerNumberField(
        mixed $value,
        BuyerMasterDataResult $masterData,
        string $reference,
    ): array {
        $buyer = $masterData->buyer;
        $manual = ['source' => AttributionSource::Manual->value, 'matched_id' => $reference];

        if ($masterData->isUnavailable()) {
            return $this->masterDataUnavailableEntry() + $manual;
        }

        if (! $buyer instanceof BuyerMasterData) {
            return ['status' => 'needs_review'] + $manual;
        }

        $corroborates = ! $buyer->isReviewable && ! $this->customerNumberDiffers($value, $buyer);

        return ['status' => $corroborates ? 'db_validated' : 'needs_review', 'matched_id' => $buyer->party->id]
            + $manual;
    }

    private function customerNumberDiffers(mixed $parsed, BuyerMasterData $buyer): bool
    {
        if ($this->isScalarEmpty($parsed) || $this->isScalarEmpty($buyer->customerNumber)) {
            return false;
        }

        $normalize = fn (string $value): string => mb_strtoupper($this->normalizeString($value));

        return $normalize((string) $parsed) !== $normalize((string) $buyer->customerNumber);
    }

    /**
     * @return array{status: string, source: string, matched_id: string}
     */
    private function matchedEntry(
        bool $corroborates,
        string $matchedId,
        string $corroboratedStatus = 'db_validated',
    ): array {
        return [
            'status' => $corroborates ? $corroboratedStatus : 'needs_review',
            'source' => AttributionSource::Auto->value,
            'matched_id' => $matchedId,
        ];
    }

    /**
     * A buyer name that differs from master data needs review, with the reason the corroborator found.
     *
     * @param  array{reason: string, printed?: string, expected?: string}|null  $divergence
     * @return array{
     *     status: string, source: string, matched_id: string, reason?: string, printed?: string, expected?: string
     * }
     */
    private function buyerNameEntry(?array $divergence, string $matchedId): array
    {
        return $this->matchedEntry($divergence === null, $matchedId) + ($divergence ?? []);
    }

    /**
     * A value absent on the master-data side is not a divergence (#25).
     *
     * @return array{status: string, source?: string, matched_id?: string}
     */
    private function comparedEntry(?bool $comparison, string $matchedId, string $corroboratedStatus): array
    {
        return $comparison === null
            ? ['status' => 'parsed']
            : $this->matchedEntry($comparison, $matchedId, $corroboratedStatus);
    }

    /**
     * Delivery recipient: reviewer-set address, else mail-sourced inbox To. Empty → MoSCoW
     * (must/should missing, could not_applicable) — including manual uploads.
     *
     * @return array{status: string, source?: string, matched_id?: string}
     */
    private function validateBuyerEmailField(?EbillingDocument $document, string $priority): array
    {
        if ($document?->documentRecipientEmail() !== null) {
            return ['status' => 'parsed'];
        }

        if ($document?->inboxAttachment() !== null && $document->inboxToEmail() !== null) {
            return ['status' => 'parsed'];
        }

        return $this->entryForEmptyField('buyer_email', $priority, false);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateCustomerAddressField(?Address $address, string $priority, BuyerMasterData $buyer): array
    {
        $result = (new AttributionCorroborator)->findMatchingAddress($address, $buyer);

        if ($result === null) {
            return $this->entryForEmptyField('customer_address', $priority, false);
        }

        $entry = $this->matchedEntry($result['exists'], $result['matched_id']);

        return $result['exists'] ? $this->withAddressDivergence($entry, $result) : $entry;
    }

    /**
     * A city spelled differently or differing additional address lines never block a postal match; the
     * corroborated entry carries the differing master-data values as information (#96).
     *
     * @param  array{status: string, source: string, matched_id: string}  $entry
     * @param  array{divergence?: AddressDivergence}  $result
     * @return array{
     *     status: string,
     *     source: string,
     *     matched_id: string,
     *     reason?: string,
     *     master_data_city?: string,
     *     master_data_additional_lines?: string
     * }
     */
    private function withAddressDivergence(array $entry, array $result): array
    {
        $divergence = $result['divergence'] ?? [];
        if ($divergence === []) {
            return $entry;
        }

        $entry['reason'] = 'address_differs_from_master_data';
        if (isset($divergence['city'])) {
            $entry['master_data_city'] = $divergence['city'];
        }
        if (isset($divergence['additional_lines'])) {
            $entry['master_data_additional_lines'] = $divergence['additional_lines'];
        }

        return $entry;
    }

    /**
     * Only a separate consignee is corroborated: one that is printed and is not the same party as the buyer, nor
     * (on a line) as the header consignee that already carries the verdict. Every separate consignee, the buyer's
     * own site or another company, must be found among the buyer's master-data addresses by address and name
     * (`e-billing.master_data.consignee_corroboration`, ADR 0023); a miss needs review unless `on_miss` is `info`.
     *
     * @return array{status: string, source?: string, matched_id?: string, reason?: string}
     */
    private function validateDeliveryAddressField(
        ?Party $consignee,
        ?Party $headerConsignee,
        ?Party $buyer,
        ?BuyerMasterData $masterDataBuyer,
    ): array {
        if (! $consignee instanceof Party
            || $this->isDeliveryPartyEmpty($consignee)
            || $this->isSameParty($consignee, $buyer)
            || $this->isSameParty($consignee, $headerConsignee)) {
            return ['status' => 'not_applicable'];
        }

        if ($this->hasNoPostalAddress($consignee)) {
            // Printed with the buyer's name only, the consignee is the buyer itself.
            return $this->carriesBuyerName($consignee, $buyer)
                ? ['status' => 'parsed']
                : ['status' => 'needs_review', 'reason' => 'consignee_address_missing'];
        }

        if (! $masterDataBuyer instanceof BuyerMasterData) {
            return ['status' => 'parsed'];
        }

        // Defaults in code too: a published `master_data` block replaces the package one entirely.
        $config = (array) config('e-billing.master_data.consignee_corroboration', []);
        $match = (new AttributionCorroborator)->corroborateConsignee(
            $consignee,
            $masterDataBuyer,
            array_values((array) ($config['address_roles'] ?? ['delivery'])),
            array_values((array) ($config['names'] ?? ['address', 'buyer'])),
        );

        if ($match !== null && $match['exists']) {
            return $this->withAddressDivergence($this->matchedEntry(true, $match['matched_id']), $match);
        }

        if (($config['on_miss'] ?? 'review') === 'info') {
            return ['status' => 'parsed', 'reason' => 'consignee_not_in_master_data'];
        }

        return $this->matchedEntry(false, $masterDataBuyer->party->id)
            + ['reason' => 'consignee_not_in_master_data'];
    }

    /**
     * The one definition of "same party" shared with emission, which omits a consignee equal to the buyer.
     */
    private function isSameParty(Party $consignee, ?Party $other): bool
    {
        if (! $other instanceof Party) {
            return false;
        }

        return ShipToPartyEquality::equals(
            $consignee->name,
            new ZugferdAddressAdapter($consignee->address),
            $other->name,
            new ZugferdAddressAdapter($other->address),
        );
    }

    /**
     * Name only, unlike {@see self::isSameParty()}: a consignee with the buyer's name but another address is one of
     * the buyer's own sites, not the buyer itself.
     */
    private function carriesBuyerName(Party $consignee, ?Party $buyer): bool
    {
        $consigneeName = mb_strtolower($this->normalizeString($consignee->name));

        return $consigneeName !== '' && $consigneeName === mb_strtolower($this->normalizeString($buyer?->name));
    }

    /**
     * No street, postal code or city: what {@see \Moox\EBilling\Data\Address::hasPostalData()} means, read here from
     * the EN 16931 party.
     */
    private function hasNoPostalAddress(Party $consignee): bool
    {
        $address = $consignee->address;

        return trim($address->line1) === '' && trim($address->postal_code) === '' && trim($address->city) === '';
    }

    /**
     * @return array{status: string, source?: string, matched_id?: string}
     */
    private function validateHeaderChargeField(Invoice $invoice, string $field, string $priority): array
    {
        if ($field === 'discount_percent') {
            if (HeaderChargeResolver::hasDiscountPercentSignal($invoice->allowanceCharges)) {
                return ['status' => 'parsed'];
            }

            return $this->entryForEmptyField($field, $priority, false);
        }

        if (HeaderChargeResolver::hasMatchingCharge($invoice->allowanceCharges, $field)) {
            return ['status' => 'parsed'];
        }

        return $this->entryForEmptyField($field, $priority, false);
    }

    /**
     * @return array{status: string, source?: string, matched_id?: string}
     */
    private function validateDiscountReasonField(Invoice $invoice, string $priority): array
    {
        $reason = HeaderChargeResolver::discountCharge($invoice->allowanceCharges)?->reason_text;

        return is_string($reason) && trim($reason) !== ''
            ? ['status' => 'parsed']
            : $this->entryForEmptyField('discount_reason', $priority, false);
    }

    /**
     * BT-109 must equal Σ BT-131 + document charges − document allowances (BR-CO-13), where BT-131 is the
     * line total plus line charges minus line allowances. A gap above one cent means the parsed amounts
     * cannot reproduce the printed net total; confirming cannot accept it
     * ({@see EbillingDocument::missingMustFields()}). Like the ZUGFeRD converter, every allowance/charge
     * amount counts with its sign (a corrected invoice as a delta carries negative ones).
     *
     * @return array{status: string, reason?: string, difference?: string}
     */
    private function validateTotalsReconciliationField(Invoice $invoice): array
    {
        $cents = static fn (mixed $amount): int => (int) round((float) $amount * 100);
        $signed = static fn (iterable $charges): int => collect($charges)
            ->sum(fn ($charge): int => ($charge->is_charge ? 1 : -1) * $cents($charge->amount));

        $calculated = $signed($invoice->allowanceCharges);
        foreach ($invoice->lines as $line) {
            $calculated += $cents($line->line_total) + $signed($line->allowanceCharges);
        }

        $difference = $cents($invoice->net_total) - $calculated;

        if (abs($difference) <= 1) {
            return ['status' => 'parsed'];
        }

        return [
            'status' => 'needs_review',
            'reason' => 'totals_mismatch',
            'difference' => number_format($difference / 100, 2, '.', ''),
        ];
    }

    /**
     * Every allowance and charge, header and line, carries a reason code from its direction's codelist:
     * UNCL 7161 for a charge, UNCL 5189 for an allowance (ADR 0014). A missing or wrong-list code is a
     * fixed blocking finding that confirming cannot accept. An uncoded header charge of a field configured
     * as text-only (customs) is exempt; once it carries a code, that code is checked like any other.
     * Without any allowance or charge the check is not applicable.
     *
     * @return array{
     *     status: string,
     *     reason?: string,
     *     charges?: list<array{line: ?int, reason_text: ?string, reason_code: ?string}>
     * }
     */
    private function validateAllowanceChargeReasonCodesField(Invoice $invoice): array
    {
        $textOnlyFields = AllowanceChargeReasonCodes::textOnlyHeaderFields();
        $isTextOnly = static fn (InvoiceAllowanceCharge $charge): bool => trim((string) $charge->reason_code) === ''
            && array_any($textOnlyFields, static function (string $field) use ($charge): bool {
                $spec = HeaderChargeResolver::spec($field);

                return $spec !== null && HeaderChargeResolver::matches(
                    $charge,
                    $spec,
                    allowDiscountTextFallback: $field === AllowanceChargeReasonCodes::DISCOUNT_FIELD,
                );
            });
        $charges = [];

        foreach ($invoice->allowanceCharges as $charge) {
            if (! $isTextOnly($charge)) {
                $charges[] = [null, $charge];
            }
        }

        foreach ($invoice->lines as $line) {
            foreach ($line->allowanceCharges as $charge) {
                if (! $this->isTextOnlyLineCharge($charge, $line)) {
                    $charges[] = [(int) $line->position, $charge];
                }
            }
        }

        if ($charges === []) {
            return ['status' => 'not_applicable'];
        }

        $chargeCodes = StaticChargeReason::query()->pluck('code')->all();
        $allowanceCodes = StaticAllowanceReason::query()->pluck('code')->all();
        $invalid = [];

        foreach ($charges as [$position, $charge]) {
            $code = trim((string) $charge->reason_code);

            if ($code === '' || ! in_array($code, $charge->is_charge ? $chargeCodes : $allowanceCodes, true)) {
                $invalid[] = [
                    'line' => $position,
                    'reason_text' => $charge->reason_text,
                    'reason_code' => $code !== '' ? $code : null,
                ];
            }
        }

        return $invalid === []
            ? ['status' => 'parsed']
            : ['status' => 'needs_review', 'reason' => 'reason_code_missing', 'charges' => $invalid];
    }

    private function isTextOnlyLineCharge(InvoiceAllowanceCharge $charge, InvoiceLine $line): bool
    {
        if (! $charge->is_charge
            || trim((string) $charge->reason_code) !== ''
            || trim((string) $charge->reason_text) === ''
        ) {
            return false;
        }

        return AllowanceChargeReasonCodes::isTextOnly(
            'line',
            LineAllowanceChargeResolver::isMaterialTestCertificateCharge($charge, $line)
                ? 'material_test_certificate_price'
                : 'surcharge_amount',
        );
    }

    /**
     * @return array{status: string, source?: string, matched_id?: string}
     */
    /**
     * @return array{status: string, source?: string, matched_id?: string}
     */
    private function validateDeliveryDateField(Invoice $invoice, string $priority): array
    {
        if ($this->deliveryDateNeedsReview($invoice)) {
            return ['status' => 'needs_review'];
        }

        return $this->validateGenericInvoiceField($invoice, 'delivery_date', $priority);
    }

    private function deliveryDateNeedsReview(Invoice $invoice): bool
    {
        return DeliveryDateTransmission::hasSeveralDifferingDates($invoice)
            && DeliveryDateTransmission::isIntraCommunitySupply($invoice);
    }

    private function validateGenericInvoiceField(Invoice $invoice, string $field, string $priority): array
    {
        $value = $this->getInvoiceFieldValue($invoice, $field);

        if (! $this->isInvoiceFieldValueEmpty($field, $value)) {
            return ['status' => 'parsed'];
        }

        if ($this->isSatisfiedByEveryLine($invoice, $field)) {
            return ['status' => 'parsed', 'source' => 'lines'];
        }

        return $this->entryForEmptyField($field, $priority, false);
    }

    /**
     * An empty member of a required-one-of group is not applicable once another member has a value.
     *
     * @param  array<string, array<string, mixed>>  $validations
     * @return array<string, array<string, mixed>>
     */
    private function applyRequiredOneOfGroups(Invoice $invoice, array $validations): array
    {
        foreach (FieldValidationProfile::invoiceFieldsRequiredOneOf($this->profileDocumentType) as $group) {
            $empty = array_filter(
                $group,
                fn (string $field): bool => $this->isInvoiceFieldValueEmpty($field, $this->getInvoiceFieldValue($invoice, $field)),
            );

            if (count($empty) === count($group)) {
                continue;
            }

            foreach ($empty as $field) {
                if (isset($validations[$field])) {
                    $validations[$field] = ['status' => 'not_applicable', 'source' => 'one_of'];
                }
            }
        }

        return $validations;
    }

    private function isSatisfiedByEveryLine(Invoice $invoice, string $field): bool
    {
        if (! in_array($field, FieldValidationProfile::invoiceFieldsSatisfiedByLines($this->profileDocumentType), true)
            || $invoice->lines->isEmpty()) {
            return false;
        }

        return $invoice->lines->every(
            fn (InvoiceLine $line): bool => ! $this->isScalarEmpty($line->getAttribute($field)),
        );
    }

    private function getInvoiceFieldValue(Invoice $invoice, string $field): mixed
    {
        $precedingReference = PrecedingInvoiceReferences::first($invoice->preceding_invoices);

        return match ($field) {
            'customer_name' => $invoice->buyer?->name,
            'customer_vat_id' => $invoice->buyer?->vat_id,
            'customer_tax_number' => $invoice->buyer?->tax_number,
            'customer_address' => $invoice->buyer?->address,
            'country' => $invoice->buyer?->address?->country_code,
            'supplier_name' => $invoice->seller?->name,
            'supplier_vat_id' => $invoice->seller?->vat_id,
            'supplier_tax_number' => $invoice->seller?->tax_number,
            'supplier_legal_registration_id' => $invoice->seller?->legal_registration_id,
            'supplier_additional_legal_information' => $invoice->seller?->additional_legal_information,
            'supplier_address' => $invoice->seller?->address,
            'agent' => $invoice->seller?->contact?->name,
            'supplier_email' => $invoice->seller?->contact?->email,
            'supplier_phone' => $invoice->seller?->contact?->phone,
            'supplier_bank_accounts' => $invoice->payment_means?->bank_accounts ?? [],
            'payment_means' => $invoice->payment_means?->payment_means_code,
            'vat_category' => $invoice->vat_category,
            'delivery_address' => $invoice->delivery,
            'preceding_invoice_number' => $precedingReference['number'] ?? null,
            'preceding_invoice_date' => $precedingReference['date'] ?? null,
            default => $invoice->getAttribute($field),
        };
    }

    /**
     * @param  array<string, string>  $lineFields
     * @param  array<string, string>  $unrecognizedFields
     * @return array<
     *     string,
     *     array{status: string, source?: string, matched_id?: string, reason?: string, printed?: string}
     * >
     */
    private function validateInvoiceLine(
        Invoice $invoice,
        InvoiceLine $line,
        array $lineFields,
        ?BuyerMasterData $masterDataBuyer,
        array $unrecognizedFields,
    ): array {
        $line->loadMissing('allowanceCharges');

        $validations = [];

        foreach ($lineFields as $field => $priority) {
            if (! is_string($field) || ! is_string($priority)) {
                continue;
            }

            $validations[$field] = $this->validateInvoiceLineField(
                $invoice,
                $line,
                $field,
                $priority,
                $masterDataBuyer,
            );

            if ($validations[$field]['status'] === 'missing' && isset($unrecognizedFields[$field])) {
                $validations[$field] = [
                    'status' => 'needs_review',
                    'reason' => 'unrecognized',
                    'printed' => $unrecognizedFields[$field],
                ];
            }
        }

        return $validations;
    }

    /**
     * Printed text the parser could not read as a line field's value, by line position (from the parsed bill data).
     *
     * @return array<int, array<string, string>>
     */
    private function unrecognizedFieldsByPosition(EbillingDocument $document): array
    {
        $byPosition = [];
        foreach ($document->bill_data['lines'] ?? [] as $line) {
            if (is_array($line)) {
                $parsed = InvoiceLineDto::fromArray($line);
                $byPosition[$parsed->position] = $parsed->unrecognizedFields;
            }
        }

        return $byPosition;
    }

    /**
     * @return array{status: string, source?: string, matched_id?: string}
     */
    private function validateInvoiceLineField(
        Invoice $invoice,
        InvoiceLine $line,
        string $field,
        string $priority,
        ?BuyerMasterData $masterDataBuyer,
    ): array {
        $validation = match ($field) {
            'delivery_address' => $this->flagUnknownCountry(
                $this->validateDeliveryAddressField(
                    $line->delivery,
                    $invoice->delivery,
                    $invoice->buyer,
                    $masterDataBuyer,
                ),
                $line->delivery?->address->country_code,
            ),
            'vat_category' => $this->validateGenericInvoiceField($invoice, 'vat_category', $priority),
            'surcharge_amount', 'surcharge_description' => $this->validateLineSurchargeField($line, $field, $priority),
            'material_test_certificate_price' => $this->validateLineMaterialTestCertificatePriceField($line, $priority),
            'quantity' => $this->validateLineQuantityField($line, $priority),
            'weight_kg_net' => $this->validateLineNetWeightField($line, $priority),
            'origin_country' => $this->validateLineOriginCountryField($line, $priority),
            default => $this->validateGenericInvoiceLineField($line, $field, $priority),
        };

        if ($validation['status'] === 'missing'
            && FieldValidationProfile::isNotApplicableOnNonGoodsLine($line->is_non_goods === true, $field)) {
            return ['status' => 'not_applicable'];
        }

        return $validation;
    }

    /**
     * @return array{status: string, source?: string, matched_id?: string}
     */
    private function validateLineSurchargeField(InvoiceLine $line, string $field, string $priority): array
    {
        if (LineAllowanceChargeResolver::hasSurchargeCharge($line->allowanceCharges)) {
            return ['status' => 'parsed'];
        }

        return $this->entryForEmptyField($field, $priority, true);
    }

    /**
     * @return array{status: string, source?: string, matched_id?: string}
     */
    private function validateLineMaterialTestCertificatePriceField(InvoiceLine $line, string $priority): array
    {
        if (LineAllowanceChargeResolver::hasMaterialTestCertificateCharge($line->allowanceCharges, $line)) {
            return ['status' => 'parsed'];
        }

        return $this->entryForEmptyField('material_test_certificate_price', $priority, true);
    }

    /**
     * A goods line always delivers something, so a zero quantity means the parser could not read it.
     *
     * @return array{status: string, source?: string, matched_id?: string}
     */
    private function validateLineQuantityField(InvoiceLine $line, string $priority): array
    {
        if ($line->is_non_goods !== true && (float) $line->quantity === 0.0) {
            return $this->entryForEmptyField('quantity', $priority, true);
        }

        return $this->validateGenericInvoiceLineField($line, 'quantity', $priority);
    }

    /**
     * A quantity in kilograms is the weight itself, so a line in KGM has no weight per unit to ask for.
     *
     * @return array{status: string, source?: string, matched_id?: string}
     */
    private function validateLineNetWeightField(InvoiceLine $line, string $priority): array
    {
        if ($this->isScalarEmpty($line->weight_kg_net) && strtoupper((string) $line->unit_code) === 'KGM') {
            return ['status' => 'not_applicable'];
        }

        return $this->validateGenericInvoiceLineField($line, 'weight_kg_net', $priority);
    }

    /**
     * BT-159 must be an ISO 3166-1 alpha-2 code from the moox/data country list.
     *
     * @return array{status: string, reason?: string, printed?: string}
     */
    private function validateLineOriginCountryField(InvoiceLine $line, string $priority): array
    {
        $code = $line->origin_country;

        if ($this->isScalarEmpty($code)) {
            return $this->entryForEmptyField('origin_country', $priority, true);
        }

        return $this->isKnownCountryCode((string) $code)
            ? ['status' => 'parsed']
            : $this->unknownCountryCodeEntry((string) $code);
    }

    private function isKnownCountryCode(string $code): bool
    {
        $this->knownCountryCodes ??= array_fill_keys(
            array_map(strtoupper(...), StaticCountry::query()->pluck('alpha2')->all()),
            true,
        );

        return isset($this->knownCountryCodes[Address::normalizeCountryCode($code)]);
    }

    /**
     * An address whose country code moox/data does not know needs review. An entry that is not applicable,
     * missing or already in review keeps its own status and reason.
     *
     * @param  array<string, mixed>  $entry
     * @return array<string, mixed>
     */
    private function flagUnknownCountry(array $entry, ?string $code): array
    {
        if (in_array($entry['status'] ?? null, ['not_applicable', 'missing', 'needs_review'], true)
            || $this->isScalarEmpty($code)
            || $this->isKnownCountryCode((string) $code)) {
            return $entry;
        }

        return $this->unknownCountryCodeEntry((string) $code);
    }

    /**
     * @return array{status: string, reason: string, printed: string}
     */
    private function unknownCountryCodeEntry(string $code): array
    {
        return ['status' => 'needs_review', 'reason' => 'unknown_country_code', 'printed' => $code];
    }

    /**
     * @return array{status: string, source?: string, matched_id?: string}
     */
    private function validateGenericInvoiceLineField(InvoiceLine $line, string $field, string $priority): array
    {
        $value = $line->getAttribute($field);

        if ($this->isScalarEmpty($value)) {
            return $this->entryForEmptyField($field, $priority, true);
        }

        return ['status' => 'parsed'];
    }

    private function isInvoiceFieldValueEmpty(string $field, mixed $value): bool
    {
        return match ($field) {
            'customer_address', 'supplier_address' => $this->isEn16931AddressEmpty(
                $value instanceof Address ? $value : null
            ),
            'delivery_address' => $this->isDeliveryPartyEmpty($value),
            'supplier_bank_accounts' => ! is_array($value) || $value === [],
            default => $this->isScalarEmpty($value),
        };
    }

    /**
     * @return array{status: string, source?: string, matched_id?: string}
     */
    private function entryForEmptyField(string $field, string $priority, bool $isInvoiceLine): array
    {
        if ($priority === 'could') {
            return ['status' => 'not_applicable'];
        }

        if ($priority === 'must') {
            return ['status' => 'missing'];
        }

        $contextualShould = FieldValidationProfile::contextualShould($this->profileDocumentType, $isInvoiceLine);

        if (in_array($field, $contextualShould, true)) {
            return ['status' => 'missing'];
        }

        return ['status' => 'not_applicable'];
    }

    private function isDeliveryPartyEmpty(mixed $value): bool
    {
        if (! $value instanceof Party) {
            return true;
        }

        return $this->isScalarEmpty($value->name) && $this->isEn16931AddressEmpty($value->address);
    }

    private function isEn16931AddressEmpty(?Address $address): bool
    {
        return $address === null || $address->isEmpty();
    }

    /**
     * @param  array<string, mixed>  $validations
     */
    private function readNestedFieldStatus(array $validations, string $field): ?string
    {
        if (! isset($validations[$field]) || ! is_array($validations[$field])) {
            return null;
        }

        $status = $validations[$field]['status'] ?? null;

        return is_string($status) ? $status : null;
    }

    private function normalizeString(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        $trimmed = trim(preg_replace('/\s+/u', ' ', $value) ?? '');

        return $trimmed;
    }

    private function isScalarEmpty(mixed $value): bool
    {
        if ($value === null) {
            return true;
        }

        if (is_string($value)) {
            return $this->normalizeString($value) === '';
        }

        if (is_numeric($value)) {
            return false;
        }

        return $value === '';
    }
}
