<?php

declare(strict_types=1);

namespace Moox\EBilling\Data;

use Moox\EBilling\Adapters\ZugferdInvoiceDtoAdapter;
use Moox\EBilling\Support\BillDataAllowanceChargeMapper;
use Moox\EBilling\Support\PaymentDiscounts;
use Moox\EBilling\Support\PrecedingInvoiceReferences;
use Moox\EBilling\Support\UnrecognizedFields;
use Moox\EBilling\Support\VatIdNormalizer;
use Moox\Invoice\Support\InvoiceNotes;
use Moox\Zugferd\Contracts\ZugferdAllowanceCharge;
use Moox\Zugferd\Contracts\ZugferdBankAccount;
use Moox\Zugferd\Contracts\ZugferdInvoice;

/**
 * @phpstan-import-type InvoiceNote from InvoiceNotes
 */
class Invoice
{
    public function __construct(
        public string $invoiceNumber,
        public string $invoiceDate,
        public string $documentType = '',
        public string $documentTypeCode = '',
        public ?string $dueDate = null,

        // Customer
        public string $customerNumber = '',
        public string $customerName = '',
        public ?Address $customerAddress = null,
        public ?string $customerVatId = null,
        /** Buyer's national tax number as printed; no EN 16931 term, emitted as buyer FC registration. */
        public ?string $customerTaxNumber = null,
        public ?string $customerReference = null,

        public ?string $orderNumber = null,
        public ?string $orderDate = null,
        /** BT-11 the buyer's project identifier */
        public ?string $projectReference = null,
        public ?string $projectName = null,
        public ?string $deliveryDate = null,
        public ?Address $deliveryAddress = null,

        // Supplier
        public string $supplierName = '',
        public ?string $supplierVatId = null,
        public ?string $supplierTaxNumber = null,
        public ?Address $supplierAddress = null,
        public ?string $supplierNumber = null,
        public ?string $supplierPhone = null,
        public ?string $supplierEmail = null,

        /** @var array<int, array{bank_name: string, iban: string, bic: string, is_default?: bool, account_holder?: string}> */
        public array $supplierBankAccounts = [],

        // Agent & payment terms
        public ?string $agent = null,
        public ?string $paymentTerms = null,
        public ?string $pricingBasis = null,
        public ?string $deliveryTerms = null,
        public ?string $paymentMeansCode = null,

        // Amounts
        public float $netTotal = 0,
        public float $vatRate = 19.00,
        public float $vatAmount = 0,
        public float $grossTotal = 0,
        public ?float $discountPercent = null,
        public ?float $discountAmount = null,
        public ?float $shippingCost = null,
        public ?float $minimumQuantitySurcharge = null,
        public ?float $freightFlatRate = null,
        public ?float $packagingCost = null,
        public ?float $certificateCost = null,
        public ?float $customsCost = null,
        public ?string $shippingMethod = null,

        /** @var InvoiceLine[] */
        public array $lines = [],

        /** @var list<string|InvoiceNote> BT-22 notes, optionally with a BT-21 subject code */
        public array $notes = [],

        /** @var list<array{number: string, date: ?string}> BG-3: BT-25 number, BT-26 date (Y-m-d) */
        public array $precedingInvoices = [],

        /**
         * @var list<array{days: int, percent: float, base_amount: ?float, amount: ?float}>
         *                                                                                  early-payment discount tiers, see PaymentDiscounts
         */
        public array $paymentDiscounts = [],

        /**
         * Text the parser found where a header field is printed but could not read (fully) as that field's value,
         * by field name (e.g. ['payment_terms' => '…']). Validation asks for review of that field.
         *
         * @var array<string, string>
         */
        public array $unrecognizedFields = [],

        // Currency
        public string $currency = 'EUR',

        /**
         * Single printed charges (BG-21) where a field is charged more than once, e.g. Versand per delivery.
         * When a field has rows, they replace its summed scalar above on emission.
         *
         * @var list<array{field: string, amount: float, reason: ?string}>
         */
        public array $documentCharges = [],

        /** BT-97 of the document discount as printed; without it the reason text is generated from the percentage. */
        public ?string $discountReason = null,

        /** BT-30 seller legal registration identifier, e.g. the commercial register number. */
        public ?string $supplierLegalRegistrationId = null,

        /** BT-33 seller additional legal information, e.g. register court and managing directors. */
        public ?string $supplierAdditionalLegalInformation = null,

        /** BT-16 the delivery note of the whole document as printed in its head. */
        public ?string $deliveryNoteNumber = null,

        /** BT-113 the amount already paid, where the document prints that it was paid; null when nothing was paid. */
        public ?float $paidAmount = null,

        /** BT-42 / BT-43 the agent's own telephone and e-mail where the document prints them; else the supplier's. */
        public ?string $agentPhone = null,
        public ?string $agentEmail = null,
    ) {
        $this->customerVatId = VatIdNormalizer::normalize($this->customerVatId);
        $this->supplierVatId = VatIdNormalizer::normalize($this->supplierVatId);
        $this->documentCharges = BillDataAllowanceChargeMapper::documentChargeRows($this->documentCharges);
    }

    public function forZugferd(): ZugferdInvoice
    {
        return new ZugferdInvoiceDtoAdapter($this);
    }

    /**
     * @return list<ZugferdBankAccount>
     */
    public function bankAccounts(): array
    {
        $accounts = [];
        foreach ($this->supplierBankAccounts as $row) {
            if (is_array($row)) {
                $accounts[] = BankAccount::fromArray($row);
            }
        }

        return $accounts;
    }

    /**
     * @return list<ZugferdAllowanceCharge>
     */
    public function allowanceCharges(): array
    {
        $itemized = array_column($this->documentCharges, 'field', 'field');
        $scalar = fn (string $field, ?float $amount): ?float => isset($itemized[$field]) ? null : $amount;

        return [
            ...BillDataAllowanceChargeMapper::fromHeaderScalars(
                $scalar('shipping_cost', $this->shippingCost),
                $scalar('packaging_cost', $this->packagingCost),
                $scalar('minimum_quantity_surcharge', $this->minimumQuantitySurcharge),
                $scalar('freight_flat_rate', $this->freightFlatRate),
                $this->discountAmount,
                $this->discountPercent,
                $scalar('certificate_cost', $this->certificateCost),
                $scalar('customs_cost', $this->customsCost),
                $this->discountReason,
            ),
            ...BillDataAllowanceChargeMapper::fromDocumentChargeRows($this->documentCharges),
        ];
    }

    /**
     * Factory: creates an Invoice and pulls supplier data from config.
     */
    public static function fromConfig(array $data): self
    {
        $supplier = config('e-billing.supplier');
        $customerName = is_string($data['customer_name'] ?? null) ? $data['customer_name'] : '';
        $customerAddress = Address::fromMixedWithParty($data['customer_address'] ?? null, $customerName);
        $billingCountry = self::normalizeCountry($data['billing_country'] ?? $data['country'] ?? null);

        // Legacy backfill: root 'billing_country'/'country' keys flow into customerAddress->country when missing.
        // customerAddress->country is the canonical DTO source of truth for buyer country.
        if ($customerAddress !== null && $customerAddress->country === null && $billingCountry !== null) {
            $customerAddress->country = $billingCountry;
        }

        $supplierAddress = Address::fromMixedWithParty($supplier['address'] ?? null, $supplier['name'] ?? '');
        if ($supplierAddress !== null
            && ($supplierAddress->country === null || trim((string) $supplierAddress->country) === '')
            && isset($supplier['country_code']) && is_string($supplier['country_code']) && trim($supplier['country_code']) !== '') {
            $supplierAddress->country = strtoupper(trim($supplier['country_code']));
        }

        $invoice = new self(
            invoiceNumber: $data['invoice_number'],
            invoiceDate: $data['invoice_date'],

            // Customer
            customerNumber: $data['customer_number'] ?? '',
            customerName: $customerName,
            customerAddress: $customerAddress,
            customerVatId: $data['customer_vat_id'] ?? null,
            customerTaxNumber: $data['customer_tax_number'] ?? null,
            customerReference: $data['customer_reference'] ?? null,

            // Supplier snapshot from config
            supplierName: $supplier['name'] ?? '',
            supplierVatId: $supplier['vat_id'] ?? null,
            supplierTaxNumber: $supplier['tax_number'] ?? null,
            supplierAddress: $supplierAddress,
            supplierPhone: $supplier['phone'] ?? null,
            supplierEmail: $supplier['email'] ?? null,

            // Bank accounts
            supplierBankAccounts: $supplier['bank_accounts'] ?? [],

            // Amounts
            netTotal: $data['net_total'] ?? 0,
            vatRate: $data['vat_rate'] ?? 19.0,
            vatAmount: $data['vat_amount'] ?? 0,
            grossTotal: $data['gross_total'] ?? 0,

            supplierLegalRegistrationId: $supplier['legal_registration_id'] ?? null,
            supplierAdditionalLegalInformation: $supplier['additional_legal_information'] ?? null,
        );

        $invoice->applyDefaultCustomerCountry();

        return $invoice;
    }

    /**
     * Validate that essential fields are present.
     */
    public function isValid(): bool
    {
        return $this->invoiceNumber !== ''
            && $this->invoiceDate !== ''
            && $this->grossTotal > 0;
    }

    /**
     * Reconstruct a DTO from {@see toArray()} output (e.g. persisted `bill_data` on an attachment).
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $customerName = is_string($data['customer_name'] ?? null) ? $data['customer_name'] : '';
        $supplierName = is_string($data['supplier_name'] ?? null) ? $data['supplier_name'] : '';
        $customerAddress = Address::fromMixedWithParty($data['customer_address'] ?? null, $customerName);
        $billingCountry = self::normalizeCountry($data['billing_country'] ?? $data['country'] ?? null);

        // Legacy backfill: root 'billing_country'/'country' keys flow into customerAddress->country when missing.
        // customerAddress->country is the canonical DTO source of truth for buyer country.
        if ($customerAddress !== null && $customerAddress->country === null && $billingCountry !== null) {
            $customerAddress->country = $billingCountry;
        }

        $supplierAddress = Address::fromMixedWithParty($data['supplier_address'] ?? null, $supplierName);
        $supplierCountryFromConfig = self::normalizeCountry(config('e-billing.supplier.country_code'));
        if ($supplierAddress !== null && $supplierAddress->country === null && $supplierCountryFromConfig !== null) {
            $supplierAddress->country = $supplierCountryFromConfig;
        }

        $lines = [];
        if (isset($data['lines']) && is_array($data['lines'])) {
            foreach ($data['lines'] as $row) {
                if (is_array($row)) {
                    $lines[] = InvoiceLine::fromArray($row);
                }
            }
        }

        $notes = [];
        if (isset($data['notes']) && is_array($data['notes'])) {
            foreach ($data['notes'] as $n) {
                if (is_string($n) || (is_array($n) && is_string($n['text'] ?? null))) {
                    $notes[] = $n;
                }
            }
        }

        $supplierBanks = [];
        if (isset($data['supplier_bank_accounts']) && is_array($data['supplier_bank_accounts'])) {
            foreach ($data['supplier_bank_accounts'] as $row) {
                if (is_array($row)) {
                    $supplierBanks[] = $row;
                }
            }
        }

        $invoice = new self(
            invoiceNumber: is_string($data['invoice_number'] ?? null) ? $data['invoice_number'] : '',
            invoiceDate: is_string($data['invoice_date'] ?? null) ? $data['invoice_date'] : '',
            documentType: is_string($data['document_type'] ?? null) ? $data['document_type'] : '',
            documentTypeCode: is_string($data['document_type_code'] ?? null) ? $data['document_type_code'] : '',
            dueDate: isset($data['due_date']) && is_string($data['due_date']) ? $data['due_date'] : null,
            customerNumber: is_string($data['customer_number'] ?? null) ? $data['customer_number'] : '',
            customerName: $customerName,
            customerAddress: $customerAddress,
            customerVatId: isset($data['customer_vat_id']) && is_string($data['customer_vat_id']) ? $data['customer_vat_id'] : null,
            customerTaxNumber: isset($data['customer_tax_number']) && is_string($data['customer_tax_number']) ? $data['customer_tax_number'] : null,
            customerReference: isset($data['customer_reference']) && is_string($data['customer_reference']) ? $data['customer_reference'] : null,
            orderNumber: isset($data['order_number']) && is_string($data['order_number']) ? $data['order_number'] : null,
            orderDate: isset($data['order_date']) && is_string($data['order_date']) ? $data['order_date'] : null,
            projectReference: isset($data['project_reference']) && is_string($data['project_reference'])
                ? $data['project_reference']
                : null,
            projectName: isset($data['project_name']) && is_string($data['project_name'])
                ? $data['project_name']
                : null,
            deliveryDate: isset($data['delivery_date']) && is_string($data['delivery_date'])
                ? $data['delivery_date']
                : null,
            deliveryAddress: Address::fromMixed($data['delivery_address'] ?? null),
            supplierName: $supplierName,
            supplierVatId: isset($data['supplier_vat_id']) && is_string($data['supplier_vat_id']) ? $data['supplier_vat_id'] : null,
            supplierTaxNumber: isset($data['supplier_tax_number']) && is_string($data['supplier_tax_number']) ? $data['supplier_tax_number'] : null,
            supplierAddress: $supplierAddress,
            supplierNumber: isset($data['supplier_number']) && is_string($data['supplier_number']) ? $data['supplier_number'] : null,
            supplierPhone: isset($data['supplier_phone']) && is_string($data['supplier_phone']) ? $data['supplier_phone'] : null,
            supplierEmail: isset($data['supplier_email']) && is_string($data['supplier_email']) ? $data['supplier_email'] : null,
            supplierBankAccounts: $supplierBanks,
            agent: isset($data['agent']) && is_string($data['agent']) ? $data['agent'] : null,
            paymentTerms: isset($data['payment_terms']) && is_string($data['payment_terms']) ? $data['payment_terms'] : null,
            pricingBasis: isset($data['pricing_basis']) && is_string($data['pricing_basis']) ? $data['pricing_basis'] : null,
            deliveryTerms: isset($data['delivery_terms']) && is_string($data['delivery_terms'])
                ? $data['delivery_terms']
                : null,
            paymentMeansCode: isset($data['payment_means_code']) && is_string($data['payment_means_code'])
                ? $data['payment_means_code']
                : null,
            netTotal: (float) ($data['net_total'] ?? 0),
            vatRate: (float) ($data['vat_rate'] ?? 19.0),
            vatAmount: (float) ($data['vat_amount'] ?? 0),
            grossTotal: (float) ($data['gross_total'] ?? 0),
            discountPercent: isset($data['discount_percent']) && is_numeric($data['discount_percent']) ? (float) $data['discount_percent'] : null,
            discountAmount: isset($data['discount_amount']) && is_numeric($data['discount_amount']) ? (float) $data['discount_amount'] : null,
            shippingCost: isset($data['shipping_cost']) && is_numeric($data['shipping_cost']) ? (float) $data['shipping_cost'] : null,
            minimumQuantitySurcharge: isset($data['minimum_quantity_surcharge']) && is_numeric($data['minimum_quantity_surcharge']) ? (float) $data['minimum_quantity_surcharge'] : null,
            freightFlatRate: isset($data['freight_flat_rate']) && is_numeric($data['freight_flat_rate']) ? (float) $data['freight_flat_rate'] : null,
            packagingCost: isset($data['packaging_cost']) && is_numeric($data['packaging_cost']) ? (float) $data['packaging_cost'] : null,
            certificateCost: isset($data['certificate_cost']) && is_numeric($data['certificate_cost']) ? (float) $data['certificate_cost'] : null,
            customsCost: isset($data['customs_cost']) && is_numeric($data['customs_cost']) ? (float) $data['customs_cost'] : null,
            shippingMethod: isset($data['shipping_method']) && is_string($data['shipping_method']) ? $data['shipping_method'] : null,
            lines: $lines,
            notes: $notes,
            precedingInvoices: PrecedingInvoiceReferences::normalize($data['preceding_invoices'] ?? null),
            paymentDiscounts: PaymentDiscounts::normalize($data['payment_discounts'] ?? null),
            unrecognizedFields: UnrecognizedFields::normalize($data['unrecognized_fields'] ?? null),
            currency: is_string($data['currency'] ?? null) && $data['currency'] !== '' ? $data['currency'] : 'EUR',
            documentCharges: is_array($data['document_charges'] ?? null) ? $data['document_charges'] : [],
            discountReason: is_string($data['discount_reason'] ?? null) ? $data['discount_reason'] : null,
            supplierLegalRegistrationId: is_string($data['supplier_legal_registration_id'] ?? null)
                ? $data['supplier_legal_registration_id']
                : null,
            supplierAdditionalLegalInformation: is_string($data['supplier_additional_legal_information'] ?? null)
                ? $data['supplier_additional_legal_information']
                : null,
            deliveryNoteNumber: is_string($data['delivery_note_number'] ?? null) ? $data['delivery_note_number'] : null,
            paidAmount: is_numeric($data['paid_amount'] ?? null) ? (float) $data['paid_amount'] : null,
            agentPhone: is_string($data['agent_phone'] ?? null) ? $data['agent_phone'] : null,
            agentEmail: is_string($data['agent_email'] ?? null) ? $data['agent_email'] : null,
        );

        $invoice->applyDefaultCustomerCountry();

        return $invoice;
    }

    /**
     * TRANSITIONAL: fill buyer/delivery country from config when still empty after parse or legacy backfill.
     * Replaced by master-data Company/Address lookup; remove with {@see config('e-billing.default_customer_country')}.
     */
    public function applySupplierSnapshotFromConfig(): void
    {
        $supplier = config('e-billing.supplier');
        if (! is_array($supplier)) {
            $this->applyDefaultCustomerCountry();

            return;
        }

        $this->supplierName = is_string($supplier['name'] ?? null) ? $supplier['name'] : '';
        $this->supplierVatId = is_string($supplier['vat_id'] ?? null) ? $supplier['vat_id'] : null;
        $this->supplierTaxNumber = is_string($supplier['tax_number'] ?? null) ? $supplier['tax_number'] : null;
        $this->supplierAddress = Address::fromMixedWithParty($supplier['address'] ?? null, $this->supplierName);
        if ($this->supplierAddress !== null
            && ($this->supplierAddress->country === null || trim((string) $this->supplierAddress->country) === '')
            && isset($supplier['country_code']) && is_string($supplier['country_code']) && trim($supplier['country_code']) !== '') {
            $this->supplierAddress->country = strtoupper(trim($supplier['country_code']));
        }
        $this->supplierPhone = is_string($supplier['phone'] ?? null) ? $supplier['phone'] : null;
        $this->supplierEmail = is_string($supplier['email'] ?? null) ? $supplier['email'] : null;
        $this->supplierBankAccounts = is_array($supplier['bank_accounts'] ?? null) ? $supplier['bank_accounts'] : [];
        $this->supplierLegalRegistrationId = is_string($supplier['legal_registration_id'] ?? null)
            ? $supplier['legal_registration_id']
            : null;
        $this->supplierAdditionalLegalInformation = is_string($supplier['additional_legal_information'] ?? null)
            ? $supplier['additional_legal_information']
            : null;
        $this->applyDefaultCustomerCountry();
    }

    /**
     * Fill the configured default country where none is printed: buyer, document delivery address, and line delivery
     * addresses with street, postal code or city — so a line consignee equal to the buyer does not differ by country
     * alone. A name-only line consignee gets no guessed country.
     */
    public function applyDefaultCustomerCountry(): void
    {
        $default = self::normalizeCountry(config('e-billing.default_customer_country'));
        if ($default === null) {
            return;
        }

        if ($this->customerAddress !== null && self::isCountryEmpty($this->customerAddress->country)) {
            $this->customerAddress->country = $default;
        }

        if ($this->deliveryAddress !== null && self::isCountryEmpty($this->deliveryAddress->country)) {
            $this->deliveryAddress->country = $default;
        }

        foreach ($this->lines as $line) {
            $address = $line->deliveryAddress;
            if ($address !== null && $address->hasPostalData() && self::isCountryEmpty($address->country)) {
                $address->country = $default;
            }
        }
    }

    public function toArray(): array
    {
        return [
            'invoice_number' => $this->invoiceNumber,
            'invoice_date' => $this->invoiceDate,
            'document_type' => $this->documentType,
            'document_type_code' => $this->documentTypeCode,
            'due_date' => $this->dueDate,

            'customer_number' => $this->customerNumber,
            'customer_name' => $this->customerName,
            'customer_address' => $this->customerAddress?->toArray(),
            'billing_country' => $this->customerAddress?->country,
            'customer_vat_id' => $this->customerVatId,
            'customer_tax_number' => $this->customerTaxNumber,
            'customer_reference' => $this->customerReference,

            'order_number' => $this->orderNumber,
            'order_date' => $this->orderDate,
            'project_reference' => $this->projectReference,
            'project_name' => $this->projectName,
            'delivery_note_number' => $this->deliveryNoteNumber,
            'delivery_date' => $this->deliveryDate,
            'delivery_address' => $this->deliveryAddress?->toArray(),

            'supplier_name' => $this->supplierName,
            'supplier_vat_id' => $this->supplierVatId,
            'supplier_tax_number' => $this->supplierTaxNumber,
            'supplier_address' => $this->supplierAddress?->toArray(),
            'supplier_number' => $this->supplierNumber,
            'supplier_legal_registration_id' => $this->supplierLegalRegistrationId,
            'supplier_additional_legal_information' => $this->supplierAdditionalLegalInformation,
            'supplier_phone' => $this->supplierPhone,
            'supplier_email' => $this->supplierEmail,
            'supplier_bank_accounts' => $this->supplierBankAccounts,

            'agent' => $this->agent,
            'agent_phone' => $this->agentPhone,
            'agent_email' => $this->agentEmail,
            'payment_terms' => $this->paymentTerms,
            'pricing_basis' => $this->pricingBasis,
            'delivery_terms' => $this->deliveryTerms,
            'payment_means_code' => $this->paymentMeansCode,

            'net_total' => $this->netTotal,
            'vat_rate' => $this->vatRate,
            'vat_amount' => $this->vatAmount,
            'gross_total' => $this->grossTotal,
            'paid_amount' => $this->paidAmount,
            'discount_percent' => $this->discountPercent,
            'discount_amount' => $this->discountAmount,
            'discount_reason' => $this->discountReason,
            'shipping_cost' => $this->shippingCost,
            'minimum_quantity_surcharge' => $this->minimumQuantitySurcharge,
            'freight_flat_rate' => $this->freightFlatRate,
            'packaging_cost' => $this->packagingCost,
            'certificate_cost' => $this->certificateCost,
            'customs_cost' => $this->customsCost,
            'shipping_method' => $this->shippingMethod,
            'currency' => $this->currency,

            'lines' => array_map(fn (InvoiceLine $line) => $line->toArray(), $this->lines),
            'notes' => $this->notes,
            'preceding_invoices' => $this->precedingInvoices,
            'payment_discounts' => $this->paymentDiscounts,
            'unrecognized_fields' => $this->unrecognizedFields,
            'document_charges' => $this->documentCharges,
        ];
    }

    private static function normalizeCountry(mixed $country): ?string
    {
        if (! is_string($country) || trim($country) === '') {
            return null;
        }

        return strtoupper(trim($country));
    }

    private static function isCountryEmpty(?string $country): bool
    {
        return $country === null || trim($country) === '';
    }
}
