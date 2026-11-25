<?php

declare(strict_types=1);

namespace Moox\EBilling\Services;

use Illuminate\Support\Facades\DB;
use LogicException;
use Moox\EBilling\Data\Address;
use Moox\EBilling\Data\Invoice as InvoiceDto;
use Moox\EBilling\Data\InvoiceLine as InvoiceLineDto;
use Moox\EBilling\Events\InvoiceCreated;
use Moox\EBilling\Exceptions\UnresolvedCodelistLabelException;
use Moox\EBilling\Models\EbillingDocument;
use Moox\EBilling\Support\ConfiguredEn16931CodeResolver;
use Moox\EBilling\Support\DocumentTypeCodeResolver;
use Moox\Invoice\Models\Invoice;
use Moox\Invoice\Support\ChargeDraft;
use Moox\Invoice\Support\En16931\BankAccount as En16931BankAccount;
use Moox\Invoice\Support\En16931\Contact;
use Moox\Invoice\Support\En16931\Party;
use Moox\Invoice\Support\En16931\PaymentMeans;
use Moox\Invoice\Support\InvoiceBuilder;
use Moox\Invoice\Support\InvoiceDraft;
use Moox\Invoice\Support\InvoiceLineDraft;
use Moox\Invoice\Support\InvoiceModels;
use Moox\Invoice\Support\InvoiceNotes;
use Moox\Zugferd\Support\NoteSubjectCodes;

/**
 * @phpstan-import-type InvoiceNote from InvoiceNotes
 */
class ParsedInvoiceMapper
{
    public function __construct(
        private readonly InvoiceBuilder $invoiceBuilder = new InvoiceBuilder,
        private readonly ?DocumentTypeCodeResolver $documentTypeCodeResolver = null,
        private readonly ?ConfiguredEn16931CodeResolver $codeResolver = null,
    ) {
    }

    private function documentTypeCodeResolver(): DocumentTypeCodeResolver
    {
        return $this->documentTypeCodeResolver ??= app(DocumentTypeCodeResolver::class);
    }

    private function codeResolver(): ConfiguredEn16931CodeResolver
    {
        return $this->codeResolver ?? app(ConfiguredEn16931CodeResolver::class);
    }

    /**
     * Maps the parsed payload into the case's Invoice exactly once (ADR 0013). Afterwards the
     * Invoice rows are the working model; there is no re-parse, so existing rows are never rebuilt.
     *
     * @throws LogicException when the document already has its Invoice
     */
    public function createFromDto(InvoiceDto $dto, EbillingDocument $document): Invoice
    {
        $existingInvoice = $this->findExistingInvoiceForDocument($document);
        if ($existingInvoice !== null) {
            throw new LogicException(
                "Document #{$document->getKey()} already has Invoice #{$existingInvoice->getKey()}; the parsed payload is mapped only once."
            );
        }

        $this->codeResolver()->assertAllowanceChargeReasonCodesFromConfig();

        $invoice = DB::transaction(fn (): Invoice => $this->invoiceBuilder->build($this->buildDraftFromDto($dto)));

        $this->linkDocumentToInvoice($document, $invoice);

        event(new InvoiceCreated($invoice));

        return $invoice;
    }

    // Extend Invoice in your host app if needed
    private function linkDocumentToInvoice(EbillingDocument $document, Invoice $invoice): void
    {
        $document->invoice_id = $invoice->id;
        $document->save();
        $document->setRelation('invoice', $invoice);
    }

    private function findExistingInvoiceForDocument(EbillingDocument $document): ?Invoice
    {
        if ($document->invoice_id === null) {
            return null;
        }

        // A soft-deleted Invoice still counts: re-mapping would silently replace it.
        return InvoiceModels::invoice()::query()->withTrashed()->find($document->invoice_id);
    }

    private function buildDraftFromDto(InvoiceDto $dto): InvoiceDraft
    {
        $documentType = $this->documentTypeCodeResolver()
            ->resolveFromCodeOrLabel($dto->documentTypeCode, $dto->documentType);

        return new InvoiceDraft(
            invoice_number: $dto->invoiceNumber,
            invoice_date: $dto->invoiceDate,
            document_type: $documentType,
            due_date: $dto->dueDate,
            currency: $dto->currency,
            customer_number: $dto->customerNumber !== '' ? $dto->customerNumber : null,
            supplier_number: $dto->supplierNumber !== null && $dto->supplierNumber !== ''
                ? $dto->supplierNumber
                : null,
            customer_reference: $dto->customerReference,
            order_number: $dto->orderNumber,
            order_date: $dto->orderDate,
            delivery_date: $dto->deliveryDate,
            payment_terms: $dto->paymentTerms !== null && $dto->paymentTerms !== ''
                ? $dto->paymentTerms
                : null,
            shipping_method: $dto->shippingMethod !== null && $dto->shippingMethod !== ''
                ? $dto->shippingMethod
                : null,
            delivery_terms: $dto->deliveryTerms,
            net_total: $dto->netTotal,
            vat_rate: $dto->vatRate,
            vat_amount: $dto->vatAmount,
            gross_total: $dto->grossTotal,
            seller: $this->mapSeller($dto),
            buyer: $this->mapBuyer($dto),
            delivery: $dto->deliveryAddress?->toEn16931DeliveryParty(),
            payment_means: $this->mapPaymentMeans($dto),
            vat_category: $this->codeResolver()->vatCategoryCodeFromConfig(),
            lines: array_map(
                fn (InvoiceLineDto $lineDto): InvoiceLineDraft => $this->buildLineDraftFromDto($lineDto),
                $dto->lines,
            ),
            headerCharges: $this->buildHeaderChargeDraftsFromDto($dto),
            notes: $this->notesWithKnownSubjectCodes($dto->notes),
            preceding_invoices: $dto->precedingInvoices,
            payment_discounts: $dto->paymentDiscounts,
            project_reference: $dto->projectReference,
            project_name: $dto->projectName,
            delivery_note_number: $dto->deliveryNoteNumber,
        );
    }

    /**
     * @param  list<string|InvoiceNote>  $notes
     * @return list<InvoiceNote>
     *
     * @throws UnresolvedCodelistLabelException when a subject code is outside UNTDID 4451
     */
    private function notesWithKnownSubjectCodes(array $notes): array
    {
        $normalized = InvoiceNotes::normalize($notes);

        foreach ($normalized as $note) {
            if ($note['subject_code'] !== null && ! NoteSubjectCodes::isValid($note['subject_code'])) {
                throw new UnresolvedCodelistLabelException('note_subject_code', $note['subject_code']);
            }
        }

        return $normalized;
    }

    /**
     * @return list<ChargeDraft>
     */
    private function buildHeaderChargeDraftsFromDto(InvoiceDto $dto): array
    {
        $charges = [];

        foreach ($dto->allowanceCharges() as $item) {
            if (! $this->isNonZeroAmount($item->amount)) {
                continue;
            }

            $charges[] = new ChargeDraft(
                is_charge: $item->isCharge,
                amount: $item->amount,
                reason_code: $item->reasonCode,
                reason_text: $item->reasonText,
                percentage: $item->percentage,
            );
        }

        return $charges;
    }

    private function buildLineDraftFromDto(InvoiceLineDto $dto): InvoiceLineDraft
    {
        $charges = [];

        foreach ($dto->allowanceCharges as $item) {
            if (! $this->isNonZeroAmount($item->amount)) {
                continue;
            }

            $charges[] = new ChargeDraft(
                is_charge: $item->isCharge,
                amount: $item->amount,
                reason_code: $item->reasonCode,
                reason_text: $item->reasonText,
                percentage: $item->percentage,
            );
        }

        return new InvoiceLineDraft(
            position: $dto->position,
            unit: $dto->unit,
            unit_code: $dto->unitCode !== '' ? $dto->unitCode : null,
            quantity: $dto->quantity,
            description: $dto->description,
            description_detail: $dto->descriptionDetail,
            article_number: $dto->articleNumber,
            buyer_article_number: $dto->buyerArticleNumber,
            customs_tariff_number: $dto->customsTariffNumber,
            origin_country: $dto->originCountry,
            unit_price: $dto->unitPrice,
            line_total: $dto->lineTotal,
            is_non_goods: $dto->isNonGoods,
            delivery_date: $dto->deliveryDate,
            delivery_note_number: $dto->deliveryNoteNumber,
            deliveries: $dto->partialDeliveries,
            order_number: $dto->orderNumber,
            order_date: $dto->orderDate,
            delivery: $dto->deliveryAddress?->toEn16931DeliveryParty(),
            charges: $charges,
            // Only parsed values: a host's line model needs a column for what its parser fills, not for every key.
            extra: array_filter([
                'material' => $dto->material,
                'material_test_certificate' => $dto->materialTestCertificate,
                'weight_kg_total' => $dto->weightKgTotal !== null ? (string) $dto->weightKgTotal : null,
                'weight_kg_net' => $dto->weightKgNet !== null ? (string) $dto->weightKgNet : null,
            ], static fn (?string $value): bool => $value !== null),
        );
    }

    private function mapSeller(InvoiceDto $dto): ?Party
    {
        return $this->mapEn16931Party(
            name: $dto->supplierName,
            vatId: $dto->supplierVatId,
            taxNumber: $dto->supplierTaxNumber,
            address: $dto->supplierAddress,
            contact: $this->mapSellerContact($dto),
            legalRegistrationId: $dto->supplierLegalRegistrationId,
            additionalLegalInformation: $dto->supplierAdditionalLegalInformation,
            electronicAddress: $dto->supplierEmail,
        );
    }

    private function mapBuyer(InvoiceDto $dto): ?Party
    {
        return $this->mapEn16931Party(
            name: $dto->customerName,
            vatId: $dto->customerVatId,
            taxNumber: $dto->customerTaxNumber,
            address: $dto->customerAddress,
            contact: null,
        );
    }

    private function mapPaymentMeans(InvoiceDto $dto): PaymentMeans
    {
        $bankAccounts = [];

        foreach ($dto->bankAccounts() as $account) {
            $bankAccounts[] = new En16931BankAccount(
                iban: $account->iban,
                bic: $account->bic,
                bank_name: $account->bankName,
                account_holder: $account->accountHolder,
            );
        }

        return new PaymentMeans(
            payment_means_code: $this->codeResolver()->resolvePaymentMeansCode($dto->paymentMeansCode),
            bank_accounts: $bankAccounts,
        );
    }

    /**
     * The agent's own phone and e-mail, where the document prints them, are the contact point (BT-42/43);
     * otherwise the supplier's. The supplier's e-mail always stays the seller's electronic address (BT-34).
     */
    private function mapSellerContact(InvoiceDto $dto): ?Contact
    {
        $agent = $dto->agent !== null ? trim($dto->agent) : '';
        $phone = $this->filled($dto->agentPhone) ?? $dto->supplierPhone;
        $email = $this->filled($dto->agentEmail) ?? $dto->supplierEmail;

        if ($agent === '' && $this->filled($phone) === null && $this->filled($email) === null) {
            return null;
        }

        return new Contact(name: $agent, phone: $phone, email: $email);
    }

    private function filled(?string $value): ?string
    {
        $value = $value !== null ? trim($value) : '';

        return $value !== '' ? $value : null;
    }

    private function mapEn16931Party(
        string $name,
        ?string $vatId,
        ?string $taxNumber,
        ?Address $address,
        ?Contact $contact,
        ?string $legalRegistrationId = null,
        ?string $additionalLegalInformation = null,
        ?string $electronicAddress = null,
    ): ?Party {
        $trimmedName = trim($name);
        if ($trimmedName === '') {
            return null;
        }

        $en16931Address = $address?->toEn16931Address();
        if ($en16931Address === null) {
            return null;
        }

        return new Party(
            name: $trimmedName,
            vat_id: $vatId,
            tax_number: $taxNumber,
            address: $en16931Address,
            contact: $contact,
            legal_registration_id: $legalRegistrationId,
            additional_legal_information: $additionalLegalInformation,
            electronic_address: $this->filled($electronicAddress),
        );
    }

    private function isNonZeroAmount(?float $amount): bool
    {
        return $amount !== null && (float) $amount !== 0.0;
    }
}
