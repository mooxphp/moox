<?php

declare(strict_types=1);

namespace Moox\EBilling\Adapters;

use Moox\EBilling\Data\Invoice;
use Moox\EBilling\Data\InvoiceLine;
use Moox\EBilling\Support\ConfiguredEn16931CodeResolver;
use Moox\EBilling\Support\CreditNotePaymentTerms;
use Moox\EBilling\Support\DeliveryDateTransmission;
use Moox\EBilling\Support\DocumentEmissionLabels;
use Moox\EBilling\Support\InvoiceDocumentNotes;
use Moox\EBilling\Support\PaymentDiscounts;
use Moox\Zugferd\Contracts\ZugferdAddress;
use Moox\Zugferd\Contracts\ZugferdAllowanceCharge;
use Moox\Zugferd\Contracts\ZugferdBankAccount;
use Moox\Zugferd\Contracts\ZugferdInvoice;
use Moox\Zugferd\Contracts\ZugferdInvoiceLine;

/**
 * Flat {@see ZugferdInvoice} view of parsed bill_data; public field count mirrors the contract.
 *
 * @phpstan-import-type DocumentNote from ZugferdInvoice
 */
final class ZugferdInvoiceDtoAdapter implements ZugferdInvoice
{
    public string $invoiceNumber;

    public string $invoiceDate;

    public string $documentType;

    public string $documentTypeCode;

    public ?string $dueDate;

    public string $currency;

    public string $customerNumber;

    public ?string $customerReference;

    public string $customerName;

    public ?ZugferdAddress $customerAddress;

    public ?string $customerVatId;

    public ?string $customerTaxNumber;

    /** The parsed DTO knows no delivery address; generation passes it on the model adapter. */
    public ?string $customerEmail = null;

    public string $supplierName;

    public ?ZugferdAddress $supplierAddress;

    public ?string $supplierPhone;

    public ?string $supplierEmail;

    public ?string $supplierElectronicAddress;

    public ?string $agent;

    public ?string $supplierVatId;

    public ?string $supplierTaxNumber;

    public ?string $supplierNumber;

    public ?string $supplierLegalRegistrationId;

    public ?string $supplierAdditionalLegalInformation;

    public ?string $paymentTerms;

    public ?string $deliveryDate;

    public ?string $purchaseOrderReference;

    public ?string $despatchAdviceReference;

    public ?string $purchaseOrderDate;

    public ?string $projectReference;

    public ?string $projectName;

    public ?string $shipToName;

    public ?ZugferdAddress $shipToAddress;

    public ?string $paymentMeansCode;

    public string $vatCategoryCode;

    public float $vatRate;

    public float $netTotal;

    public float $vatAmount;

    public float $grossTotal;

    /** Parsed data carries no paid amount (BT-113); it is entered on the stored invoice. */
    public ?float $paidAmount = null;

    /** @var list<ZugferdAllowanceCharge> */
    public array $allowanceCharges;

    /** @var list<ZugferdInvoiceLine> */
    public array $lines;

    /** @var list<ZugferdBankAccount> */
    public array $bankAccounts;

    /** @var list<DocumentNote> */
    public array $documentNotes;

    /** @var list<array{number: string, date: ?string}> */
    public array $precedingInvoices;

    /** @var list<array{days: int, percent: float, base_amount: ?float}> */
    public array $paymentDiscounts;

    public function __construct(Invoice $invoice)
    {
        $this->invoiceNumber = $invoice->invoiceNumber;
        $this->invoiceDate = $invoice->invoiceDate;
        $this->documentType = $invoice->documentType;
        $this->documentTypeCode = $invoice->documentTypeCode;
        $this->dueDate = $invoice->dueDate;
        $this->currency = $invoice->currency;
        $this->customerNumber = $invoice->customerNumber;
        $this->customerReference = $invoice->customerReference;
        $this->customerName = $invoice->customerName;
        $this->customerAddress = $invoice->customerAddress;
        $this->customerVatId = $invoice->customerVatId;
        $this->customerTaxNumber = $invoice->customerTaxNumber;
        $this->supplierName = $invoice->supplierName;
        $this->supplierAddress = $invoice->supplierAddress;
        // The agent's own phone and e-mail, where printed, are the contact point (BT-42/43); the supplier's
        // e-mail stays the seller's electronic address (BT-34).
        $this->supplierPhone = self::filled($invoice->agentPhone) ?? $invoice->supplierPhone;
        $this->supplierEmail = self::filled($invoice->agentEmail) ?? $invoice->supplierEmail;
        $this->supplierElectronicAddress = $invoice->supplierEmail;
        $this->agent = $invoice->agent;
        $this->supplierVatId = $invoice->supplierVatId;
        $this->supplierTaxNumber = $invoice->supplierTaxNumber;
        $this->supplierNumber = $invoice->supplierNumber;
        $this->supplierLegalRegistrationId = $invoice->supplierLegalRegistrationId;
        $this->supplierAdditionalLegalInformation = $invoice->supplierAdditionalLegalInformation;
        $this->paymentTerms = CreditNotePaymentTerms::forEmission(
            $invoice->documentTypeCode,
            $invoice->dueDate,
            $invoice->paymentTerms,
        );
        $this->deliveryDate = DeliveryDateTransmission::documentActualDeliveryDate(
            $invoice->deliveryDate,
            $invoice->lines,
        );
        $orderRef = $invoice->orderNumber !== null ? trim($invoice->orderNumber) : '';
        $this->purchaseOrderReference = $orderRef !== '' ? $orderRef : null;
        $this->despatchAdviceReference = self::filled($invoice->deliveryNoteNumber);
        $orderDate = $invoice->orderDate !== null ? trim($invoice->orderDate) : '';
        $this->purchaseOrderDate = $orderDate !== '' ? $orderDate : null;
        $projectReference = trim((string) $invoice->projectReference);
        $this->projectReference = $projectReference !== '' ? $projectReference : null;
        $this->projectName = DocumentEmissionLabels::projectName($invoice->projectReference, $invoice->projectName);
        $deliveryAddress = $invoice->deliveryAddress;
        $shipToName = $deliveryAddress?->company;
        $this->shipToName = $shipToName !== null && trim($shipToName) !== '' ? trim($shipToName) : null;
        $this->shipToAddress = $deliveryAddress;
        $this->paymentMeansCode = $invoice->paymentMeansCode
            ?? app(ConfiguredEn16931CodeResolver::class)->paymentMeansCodeFromConfig();
        $this->vatCategoryCode = app(ConfiguredEn16931CodeResolver::class)->vatCategoryCodeFromConfig();
        app(ConfiguredEn16931CodeResolver::class)->assertAllowanceChargeReasonCodesFromConfig();
        $this->vatRate = $invoice->vatRate;
        $this->netTotal = $invoice->netTotal;
        $this->vatAmount = $invoice->vatAmount;
        $this->grossTotal = $invoice->grossTotal;
        $this->allowanceCharges = $invoice->allowanceCharges();
        $emitLineDeliveryDate = DeliveryDateTransmission::shouldEmitLineDeliveryDate(
            $invoice->deliveryDate,
            $invoice->lines,
        );
        $this->lines = $emitLineDeliveryDate
            ? $invoice->lines
            : array_map(
                static function (InvoiceLine $line): InvoiceLine {
                    $data = $line->toArray();
                    $data['delivery_date'] = null;

                    return InvoiceLine::fromArray($data);
                },
                $invoice->lines,
            );
        $this->bankAccounts = $invoice->bankAccounts();
        $this->documentNotes = InvoiceDocumentNotes::fromDto($invoice);
        $this->precedingInvoices = $invoice->precedingInvoices;
        $this->paymentDiscounts = PaymentDiscounts::forEmission($invoice->paymentDiscounts);
    }

    private static function filled(?string $value): ?string
    {
        $value = $value !== null ? trim($value) : '';

        return $value !== '' ? $value : null;
    }
}
