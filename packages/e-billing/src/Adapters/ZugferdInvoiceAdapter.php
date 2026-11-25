<?php

declare(strict_types=1);

namespace Moox\EBilling\Adapters;

use Moox\EBilling\Models\EbillingDocument;
use Moox\EBilling\Support\CreditNotePaymentTerms;
use Moox\EBilling\Support\DeliveryDateTransmission;
use Moox\EBilling\Support\DocumentEmissionLabels;
use Moox\EBilling\Support\DocumentTypeCodeResolver;
use Moox\EBilling\Support\InvoiceDocumentNotes;
use Moox\EBilling\Support\PaymentDiscounts;
use Moox\EBilling\Support\PrecedingInvoiceReferences;
use Moox\Invoice\Models\Invoice;
use Moox\Invoice\Models\InvoiceAllowanceCharge;
use Moox\Zugferd\Contracts\ZugferdAddress;
use Moox\Zugferd\Contracts\ZugferdAllowanceCharge;
use Moox\Zugferd\Contracts\ZugferdBankAccount;
use Moox\Zugferd\Contracts\ZugferdInvoice;
use Moox\Zugferd\Contracts\ZugferdInvoiceLine;
use Moox\Zugferd\Data\AllowanceCharge;

/**
 * @phpstan-import-type DocumentNote from ZugferdInvoice
 */
final class ZugferdInvoiceAdapter implements ZugferdInvoice
{
    /**
     * @param  ?string  $recipientEmail  BT-49: the delivery address, {@see EbillingDocument::recipientEmail()}
     */
    public function __construct(
        private Invoice $model,
        private ?DocumentTypeCodeResolver $documentTypeCodeResolver = null,
        private ?string $recipientEmail = null,
    ) {
        $this->documentTypeCodeResolver ??= app(DocumentTypeCodeResolver::class);
    }

    public string $invoiceNumber {
        get => (string) $this->model->invoice_number;
    }

    public string $invoiceDate {
        get => (string) $this->model->invoice_date;
    }

    public string $documentType {
        get => $this->documentTypeCodeResolver->labelFor((string) $this->model->document_type);
    }

    public string $documentTypeCode {
        get => (string) $this->model->document_type;
    }

    public ?string $dueDate {
        get => $this->model->due_date !== null ? (string) $this->model->due_date : null;
    }

    public string $currency {
        get => (string) ($this->model->currency ?? 'EUR');
    }

    public string $customerNumber {
        get => $this->model->customer_number !== null
            ? (string) $this->model->customer_number
            : '';
    }

    public ?string $customerReference {
        get => $this->model->customer_reference;
    }

    public string $customerName {
        get => $this->model->buyer?->name ?? '';
    }

    public ?ZugferdAddress $customerAddress {
        get => $this->model->buyer !== null
            ? new ZugferdAddressAdapter($this->model->buyer->address)
            : null;
    }

    public ?string $customerVatId {
        get => $this->model->buyer?->vat_id;
    }

    public ?string $customerTaxNumber {
        get => $this->model->buyer?->tax_number;
    }

    public ?string $customerEmail {
        get => $this->recipientEmail;
    }

    public string $supplierName {
        get => $this->model->seller?->name ?? '';
    }

    public ?ZugferdAddress $supplierAddress {
        get => $this->model->seller !== null
            ? new ZugferdAddressAdapter($this->model->seller->address)
            : null;
    }

    public ?string $supplierPhone {
        get => $this->model->seller?->contact?->phone;
    }

    public ?string $supplierEmail {
        get => $this->model->seller?->contact?->email;
    }

    /** Null for sellers stored before it was kept separately; the converter then uses the contact e-mail (BT-34). */
    public ?string $supplierElectronicAddress {
        get => $this->model->seller?->electronic_address;
    }

    public ?string $agent {
        get {
            $name = $this->model->seller?->contact?->name;

            if ($name === null || trim($name) === '') {
                return null;
            }

            return trim($name);
        }
    }

    public ?string $supplierVatId {
        get => $this->model->seller?->vat_id;
    }

    public ?string $supplierTaxNumber {
        get => $this->model->seller?->tax_number;
    }

    public ?string $supplierLegalRegistrationId {
        get => $this->model->seller?->legal_registration_id;
    }

    public ?string $supplierAdditionalLegalInformation {
        get => $this->model->seller?->additional_legal_information;
    }

    public ?string $supplierNumber {
        get => $this->model->supplier_number !== null
            ? (string) $this->model->supplier_number
            : null;
    }

    public ?string $paymentTerms {
        get => CreditNotePaymentTerms::forEmission(
            (string) $this->model->document_type,
            $this->model->due_date !== null ? (string) $this->model->due_date : null,
            $this->model->payment_terms !== null ? (string) $this->model->payment_terms : null,
        );
    }

    public ?string $deliveryDate {
        get {
            $this->model->loadMissing('lines');

            return DeliveryDateTransmission::documentActualDeliveryDate(
                $this->model->delivery_date !== null ? (string) $this->model->delivery_date : null,
                $this->model->lines,
            );
        }
    }

    public ?string $purchaseOrderReference {
        get {
            $value = trim((string) ($this->model->order_number ?? ''));

            return $value !== '' ? $value : null;
        }
    }

    public ?string $despatchAdviceReference {
        get {
            $value = trim((string) ($this->model->delivery_note_number ?? ''));

            return $value !== '' ? $value : null;
        }
    }

    public ?string $projectReference {
        get {
            $value = trim((string) ($this->model->project_reference ?? ''));

            return $value !== '' ? $value : null;
        }
    }

    public ?string $projectName {
        get => DocumentEmissionLabels::projectName($this->model->project_reference, $this->model->project_name);
    }

    public ?string $purchaseOrderDate {
        get {
            $value = trim((string) ($this->model->order_date ?? ''));

            return $value !== '' ? $value : null;
        }
    }

    public ?string $shipToName {
        get {
            $name = $this->model->delivery?->name;

            if ($name === null) {
                return null;
            }

            $trimmed = trim($name);

            return $trimmed !== '' ? $trimmed : null;
        }
    }

    public ?ZugferdAddress $shipToAddress {
        get => $this->model->delivery !== null
            ? new ZugferdAddressAdapter($this->model->delivery->address)
            : null;
    }

    public ?string $paymentMeansCode {
        get {
            $means = $this->model->payment_means;
            if ($means === null) {
                return null;
            }

            $code = trim((string) ($means->payment_means_code ?? ''));

            return $code !== '' ? $code : null;
        }
    }

    public string $vatCategoryCode {
        get => trim((string) ($this->model->vat_category ?? ''));
    }

    public float $vatRate {
        get => (float) $this->model->vat_rate;
    }

    public float $netTotal {
        get => (float) $this->model->net_total;
    }

    public float $vatAmount {
        get => (float) $this->model->vat_amount;
    }

    public float $grossTotal {
        get => (float) $this->model->gross_total;
    }

    public ?float $paidAmount {
        get => $this->model->paid_amount !== null ? (float) $this->model->paid_amount : null;
    }

    /** @var list<ZugferdAllowanceCharge> */
    public array $allowanceCharges {
        get {
            $this->model->loadMissing('allowanceCharges');

            return $this->model->allowanceCharges
                ->map(fn (InvoiceAllowanceCharge $charge): AllowanceCharge => self::mapAllowanceCharge($charge))
                ->values()
                ->all();
        }
    }

    /** @var list<ZugferdInvoiceLine> */
    public array $lines {
        get {
            $this->model->loadMissing(['lines.allowanceCharges']);

            $emitLineDeliveryDate = DeliveryDateTransmission::shouldEmitLineDeliveryDate(
                $this->model->delivery_date !== null ? (string) $this->model->delivery_date : null,
                $this->model->lines,
            );

            return $this->model->lines
                ->map(fn ($line): ZugferdInvoiceLineAdapter => new ZugferdInvoiceLineAdapter(
                    $line,
                    emitLineDeliveryDate: $emitLineDeliveryDate,
                ))
                ->values()
                ->all();
        }
    }

    /** @var list<ZugferdBankAccount> */
    public array $bankAccounts {
        get {
            $accounts = $this->model->payment_means?->bank_accounts ?? [];

            return array_map(
                fn ($account): ZugferdBankAccountAdapter => new ZugferdBankAccountAdapter($account),
                $accounts,
            );
        }
    }

    /** @var list<DocumentNote> */
    public array $documentNotes {
        get => InvoiceDocumentNotes::fromInvoice($this->model);
    }

    /** @var list<array{number: string, date: ?string}> */
    public array $precedingInvoices {
        get => PrecedingInvoiceReferences::normalize($this->model->preceding_invoices);
    }

    /** @var list<array{days: int, percent: float, base_amount: ?float}> */
    public array $paymentDiscounts {
        get => PaymentDiscounts::forEmission($this->model->payment_discounts);
    }

    private static function mapAllowanceCharge(InvoiceAllowanceCharge $charge): AllowanceCharge
    {
        return new AllowanceCharge(
            isCharge: (bool) $charge->is_charge,
            amount: (float) $charge->amount,
            reasonCode: $charge->reason_code,
            reasonText: $charge->reason_text,
            basisAmount: $charge->base_amount !== null ? (float) $charge->base_amount : null,
            percentage: $charge->percentage !== null ? (float) $charge->percentage : null,
        );
    }
}
