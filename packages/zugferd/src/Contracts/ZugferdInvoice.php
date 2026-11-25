<?php

declare(strict_types=1);

namespace Moox\Zugferd\Contracts;

/**
 * DocumentNote: a BT-22 note, optionally with its BT-21 subject code (UNTDID 4451).
 *
 * @phpstan-type DocumentNote string|array{text: string, subject_code?: ?string}
 */
interface ZugferdInvoice
{
    public string $invoiceNumber { get; }

    public string $invoiceDate { get; }

    public string $documentType { get; }

    public string $documentTypeCode { get; }

    public ?string $dueDate { get; }

    public string $currency { get; }

    public string $customerNumber { get; }

    public ?string $customerReference { get; }

    public string $customerName { get; }

    public ?ZugferdAddress $customerAddress { get; }

    public ?string $customerVatId { get; }

    /** Buyer's national tax number; no EN 16931 term, written as buyer FC registration when there is no VAT id. */
    public ?string $customerTaxNumber { get; }

    /** BT-49 buyer electronic address, an e-mail address (scheme EM); null/empty → do not emit. */
    public ?string $customerEmail { get; }

    public string $supplierName { get; }

    public ?ZugferdAddress $supplierAddress { get; }

    /** BT-42 seller contact telephone. */
    public ?string $supplierPhone { get; }

    /** BT-43 seller contact e-mail; also BT-34 when {@see $supplierElectronicAddress} is empty. */
    public ?string $supplierEmail { get; }

    /** BT-34 seller electronic address (scheme EM), e.g. a shared mailbox; null/empty → {@see $supplierEmail}. */
    public ?string $supplierElectronicAddress { get; }

    /** BT-41 seller contact point, e.g. the person handling the document. */
    public ?string $agent { get; }

    public ?string $supplierVatId { get; }

    public ?string $supplierTaxNumber { get; }

    /** BT-29 seller identifier; null/empty → do not emit. */
    public ?string $supplierNumber { get; }

    /** BT-30 seller legal registration identifier (e.g. commercial register number); null/empty → do not emit. */
    public ?string $supplierLegalRegistrationId { get; }

    /** BT-33 seller additional legal information (e.g. register court, managing directors); null/empty → do not emit. */
    public ?string $supplierAdditionalLegalInformation { get; }

    public ?string $paymentTerms { get; }

    public ?string $deliveryDate { get; }

    public ?string $purchaseOrderReference { get; }

    /** BT-16 despatch advice (delivery note) reference; null/empty → a delivery note shared by all lines. */
    public ?string $despatchAdviceReference { get; }

    /** Unstructured only (BT-22); never OrderReference IssueDate. */
    public ?string $purchaseOrderDate { get; }

    public ?string $shipToName { get; }

    public ?ZugferdAddress $shipToAddress { get; }

    public ?string $paymentMeansCode { get; }

    public string $vatCategoryCode { get; }

    public float $vatRate { get; }

    public float $netTotal { get; }

    public float $vatAmount { get; }

    public float $grossTotal { get; }

    /**
     * BT-113 paid amount (already paid in advance).
     * Null or 0 → not emitted; the amount due (BT-115) is then the gross total.
     */
    public ?float $paidAmount { get; }

    /** @var list<ZugferdAllowanceCharge> */
    public array $allowanceCharges { get; }

    /** @var list<ZugferdInvoiceLine> */
    public array $lines { get; }

    /** @var list<ZugferdBankAccount> */
    public array $bankAccounts { get; }

    /** @var list<DocumentNote> */
    public array $documentNotes { get; }

    /**
     * BG-3 preceding invoice references: BT-25 number, BT-26 issue date (Y-m-d).
     *
     * @var list<array{number: string, date: ?string}>
     */
    public array $precedingInvoices { get; }

    /**
     * Early-payment discount tiers, written as XRechnung `#SKONTO#` lines into BT-20 ahead of the payment
     * terms on the XRECHNUNG profile only; other profiles keep the discount in the payment terms text.
     * A null base amount means the discount applies to the amount due (BT-115).
     *
     * @var list<array{days: int, percent: float, base_amount: ?float}>
     */
    public array $paymentDiscounts { get; }

    /** BT-11 the buyer's project identifier; null/empty → do not emit. */
    public ?string $projectReference { get; }

    /** Name of the BT-11 project; the CII binding requires one, so "Project Reference" stands in when empty. */
    public ?string $projectName { get; }
}
