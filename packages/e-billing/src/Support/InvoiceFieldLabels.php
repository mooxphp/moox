<?php

declare(strict_types=1);

namespace Moox\EBilling\Support;

use Illuminate\Support\Str;

final class InvoiceFieldLabels
{
    public static function get(string $fieldName): string
    {
        return match ($fieldName) {
            'invoice_number' => __('e-billing::fields.invoice_number'),
            'invoice_date' => __('e-billing::fields.invoice_date'),
            'document_type' => __('e-billing::fields.document_type'),
            'due_date' => __('e-billing::fields.due_date'),
            'currency' => __('e-billing::fields.currency'),
            'customer_number' => __('e-billing::fields.customer_number'),
            'customer_name' => __('e-billing::fields.customer_name'),
            'customer_address' => __('e-billing::fields.customer_address'),
            'country' => __('e-billing::fields.country'),
            'customer_vat_id' => __('e-billing::fields.customer_vat_id'),
            'customer_tax_number' => __('e-billing::fields.customer_tax_number'),
            'buyer_email' => __('e-billing::fields.buyer_email'),
            'customer_reference' => __('e-billing::fields.customer_reference'),
            'order_number' => __('e-billing::fields.order_number'),
            'order_date' => __('e-billing::fields.order_date'),
            'project_reference' => __('e-billing::fields.project_reference'),
            'project_name' => __('e-billing::fields.project_name'),
            'delivery_address' => __('e-billing::fields.delivery_address'),
            'supplier_name' => __('e-billing::fields.supplier_name'),
            'supplier_vat_id' => __('e-billing::fields.supplier_vat_id'),
            'supplier_tax_number' => __('e-billing::fields.tax_number'),
            'supplier_address' => __('e-billing::fields.supplier_address'),
            'supplier_number' => __('e-billing::fields.supplier_number'),
            'supplier_legal_registration_id' => __('e-billing::fields.supplier_legal_registration_id'),
            'supplier_additional_legal_information' => __('e-billing::fields.supplier_additional_legal_information'),
            'supplier_phone' => __('e-billing::fields.supplier_phone'),
            'supplier_email' => __('e-billing::fields.supplier_email'),
            'supplier_bank_accounts' => __('e-billing::fields.bank_accounts'),
            'payment_means' => __('e-billing::fields.payment_means'),
            'vat_category' => __('e-billing::fields.vat_category'),
            'agent' => __('e-billing::fields.agent'),
            'payment_terms' => __('e-billing::fields.payment_terms'),
            'delivery_terms' => __('e-billing::fields.delivery_terms'),
            'shipping_method' => __('e-billing::fields.shipping_method'),
            'net_total' => __('e-billing::fields.net_total'),
            'vat_rate' => __('e-billing::fields.vat_rate'),
            'vat_amount' => __('e-billing::fields.vat_amount'),
            'gross_total' => __('e-billing::fields.gross_total'),
            'paid_amount' => __('e-billing::fields.paid_amount'),
            'discount_percent' => __('e-billing::fields.discount_percent'),
            'discount_amount' => __('e-billing::fields.discount_amount'),
            'discount_reason' => __('e-billing::fields.discount_reason'),
            'shipping_cost' => __('e-billing::fields.shipping_cost'),
            'minimum_quantity_surcharge' => __('e-billing::fields.minimum_quantity_surcharge'),
            'freight_flat_rate' => __('e-billing::fields.freight_flat_rate'),
            'certificate_cost' => __('e-billing::fields.certificate_cost'),
            'totals_reconciliation' => __('e-billing::fields.totals_reconciliation'),
            'allowance_charge_reason_codes' => __('e-billing::fields.allowance_charge_reason_codes'),
            'customs_cost' => __('e-billing::fields.customs_cost'),
            'packaging_cost' => __('e-billing::fields.packaging_cost'),
            'notes' => __('e-billing::fields.notes'),
            'position' => __('e-billing::fields.position'),
            'description' => __('e-billing::fields.description'),
            'description_detail' => __('e-billing::fields.description_detail'),
            'quantity' => __('e-billing::fields.quantity'),
            'unit' => __('e-billing::fields.unit'),
            'unit_price' => __('e-billing::fields.unit_price'),
            'line_total' => __('e-billing::fields.line_total'),
            'article_number' => __('e-billing::fields.article_number'),
            'buyer_article_number' => __('e-billing::fields.buyer_article_number'),
            'material' => __('e-billing::fields.material'),
            'material_number' => __('e-billing::fields.material_number'),
            'material_test_certificate' => __('e-billing::fields.material_test_certificate'),
            'material_test_certificate_price' => __('e-billing::fields.material_test_certificate_price'),
            'customs_tariff_number' => __('e-billing::fields.customs_tariff_number'),
            'origin_country' => __('e-billing::fields.origin_country'),
            'weight_kg_total' => __('e-billing::fields.weight_kg_total'),
            'weight_kg_net' => __('e-billing::fields.weight_kg_net'),
            'weight' => __('e-billing::fields.weight'),
            'weight_unit' => __('e-billing::fields.weight_unit'),
            'surcharge_amount' => __('e-billing::fields.surcharge_amount'),
            'surcharge_description' => __('e-billing::fields.surcharge_description'),
            'surcharge_rate' => __('e-billing::fields.surcharge_rate'),
            'delivery_date' => __('e-billing::fields.delivery_date'),
            'delivery_note_number' => __('e-billing::fields.delivery_note_number'),
            'seller_address' => __('e-billing::fields.seller_address'),
            'seller_tax_id' => __('e-billing::fields.seller_tax_id'),
            'seller_phone' => __('e-billing::fields.seller_phone'),
            'seller_email' => __('e-billing::fields.seller_email'),
            'seller_bank_iban' => __('e-billing::fields.seller_bank_iban'),
            'seller_bank_bic' => __('e-billing::fields.seller_bank_bic'),
            'seller_bank_name' => __('e-billing::fields.seller_bank_name'),
            'buyer_address' => __('e-billing::fields.buyer_address'),
            'buyer_tax_id' => __('e-billing::fields.buyer_tax_id'),
            'preceding_invoice_number' => __('e-billing::fields.preceding_invoice_number'),
            'preceding_invoice_date' => __('e-billing::fields.preceding_invoice_date'),
            default => Str::headline(str_replace('_', ' ', $fieldName)),
        };
    }

    public static function getValidationStatusLabel(string $status): string
    {
        return match ($status) {
            'valid', 'validated' => __('e-billing::fields.validation_status_valid'),
            'db_validated' => __('e-billing::fields.validation_status_db_validated'),
            'parsed' => __('e-billing::fields.validation_status_parsed'),
            'not_applicable' => __('e-billing::fields.validation_status_not_applicable'),
            'needs_review' => __('e-billing::fields.validation_status_needs_review'),
            'invalid' => __('e-billing::fields.validation_status_invalid'),
            'missing' => __('e-billing::fields.validation_status_missing'),
            'unmatched' => __('e-billing::fields.validation_status_unmatched'),
            default => $status,
        };
    }

    public static function getValidationMessage(string $status, string $priority): string
    {
        return match (true) {
            in_array($status, ['valid', 'validated', 'db_validated', 'parsed', 'not_applicable'], true) => __('e-billing::fields.validation_message_ok'),
            $status === 'missing' && $priority === 'must' => __('e-billing::fields.validation_message_required_missing'),
            $status === 'missing' && $priority === 'should' => __('e-billing::fields.validation_message_recommended_missing'),
            $status === 'missing' => __('e-billing::fields.validation_message_field_missing'),
            $status === 'unmatched' && $priority === 'must' => __('e-billing::fields.validation_message_required_not_in_master'),
            $status === 'unmatched' => __('e-billing::fields.validation_message_not_in_master'),
            $status === 'needs_review' && $priority === 'must' => __('e-billing::fields.validation_message_required_review'),
            $status === 'needs_review' => __('e-billing::fields.validation_message_review_deviation'),
            $status === 'invalid' && $priority === 'must' => __('e-billing::fields.validation_message_required_invalid'),
            $status === 'invalid' => __('e-billing::fields.validation_message_invalid_value'),
            default => __('e-billing::fields.validation_message_please_review'),
        };
    }

    public static function label(string $fieldName): string
    {
        return self::get($fieldName);
    }

    public static function btNumber(string $field, ?string $context = null): ?string
    {
        // NOTE: $context === 'invoice_line' is used by Filament ViewModels for line-level BT hints
        if ($context === 'invoice_line' && $field === 'delivery_date') {
            // ZugferdConverter::setLineDeliveryDate() encodes differing line dates on EN16931/XRechnung
            // as ram:BillingSpecifiedPeriod (BG-26 / BT-134–135), not ActualDeliverySupplyChainEvent.
            return 'BG-26 / BT-134';
        }

        if ($context === 'invoice_line' && $field === 'order_number') {
            return 'BT-132';
        }

        if ($context === 'invoice_line') {
            $lineBt = match ($field) {
                'material', 'weight_kg_total', 'weight_kg_net', 'material_test_certificate' => 'BG-32 / BT-160–161',
                'surcharge_amount', 'material_test_certificate_price' => 'BG-28 / BT-141',
                'surcharge_description' => 'BG-28 / BT-144',
                'delivery_address' => 'BG-15',
                'vat_category' => 'BT-151',
                default => null,
            };

            if ($lineBt !== null) {
                return $lineBt;
            }
        }

        return match ($field) {
            'invoice_number' => 'BT-1',
            'invoice_date' => 'BT-2',
            'document_type' => 'BT-3',
            'currency' => 'BT-5',
            'due_date' => 'BT-9',
            'customer_reference' => 'BT-10',
            'project_reference' => 'BT-11',
            'project_name' => 'BT-11',
            'preceding_invoice_number' => 'BG-3 / BT-25',
            'preceding_invoice_date' => 'BG-3 / BT-26',
            'customer_number' => 'BT-46',
            'order_number' => 'BT-13',
            'payment_terms' => 'BT-20',
            'delivery_terms' => 'BT-22',
            'shipping_method' => 'BT-22',
            'notes' => 'BT-22',
            'agent' => 'BT-41',
            'supplier_email' => 'BT-34',
            'supplier_phone' => 'BT-42',
            'payment_means' => 'BT-81',
            'vat_category' => 'BT-118',
            'supplier_name' => 'BT-27',
            'supplier_number' => 'BT-29',
            'supplier_legal_registration_id' => 'BT-30',
            'supplier_additional_legal_information' => 'BT-33',
            'supplier_vat_id' => 'BT-31',
            'supplier_tax_number' => 'BT-32',
            'supplier_address' => 'BG-5',
            'supplier_bank_accounts' => 'BG-16 / BG-17',
            'customer_name' => 'BT-44',
            'customer_vat_id' => 'BT-48',
            'customer_address' => 'BG-8',
            'country' => 'BT-55',
            'delivery_address' => 'BG-15',
            'delivery_date' => 'BT-72',
            'net_total' => 'BT-109',
            'vat_amount' => 'BT-110',
            'gross_total' => 'BT-112',
            'paid_amount' => 'BT-113',
            'discount_amount' => 'BG-20 / BT-92',
            'discount_percent' => 'BG-20 / BT-94',
            'discount_reason' => 'BG-20 / BT-97',
            'shipping_cost' => 'BG-21 / BT-99',
            'minimum_quantity_surcharge' => 'BG-21 / BT-99',
            'freight_flat_rate' => 'BG-21 / BT-99',
            'certificate_cost' => 'BG-21 / BT-99',
            'customs_cost' => 'BG-21 / BT-99',
            'totals_reconciliation' => 'BR-CO-13',
            'allowance_charge_reason_codes' => 'BT-98 / BT-105',
            'packaging_cost' => 'BG-21 / BT-99',
            'vat_rate' => 'BT-119',
            'position' => 'BT-126',
            'quantity' => 'BT-129',
            'unit' => 'BT-130',
            'line_total' => 'BT-131',
            'unit_price' => 'BT-146',
            'description' => 'BT-153',
            'description_detail' => 'BT-154',
            'article_number' => 'BT-155',
            'buyer_article_number' => 'BT-156',
            'customs_tariff_number' => 'BT-158',
            'origin_country' => 'BT-159',
            'material_test_certificate' => 'BG-32 / BT-160–161',
            'delivery_note_number' => 'BT-16',
            default => null,
        };
    }

    /**
     * @param  array{
     *     status?: string,
     *     source?: string,
     *     matched_id?: string,
     *     reason?: string,
     *     difference?: string,
     *     expected?: string,
     *     printed?: string,
     *     master_data_city?: string,
     *     master_data_additional_lines?: string,
     *     charges?: list<array{line: ?int, reason_text: ?string, reason_code: ?string}>
     * }|null  $validation
     */
    public static function hint(string $field, string $status, ?array $validation = null): ?string
    {
        if (($validation['source'] ?? null) === 'lines') {
            return __('e-billing::fields.hint_satisfied_by_lines');
        }

        if (($validation['source'] ?? null) === 'one_of') {
            return __('e-billing::fields.hint_satisfied_by_alternative');
        }

        if ($status === 'missing') {
            return match ($field) {
                'invoice_number' => __('e-billing::fields.hint_missing_invoice_number'),
                'customer_number' => __('e-billing::fields.hint_missing_customer_number'),
                'customer_name' => __('e-billing::fields.hint_missing_customer_name'),
                'net_total' => __('e-billing::fields.hint_missing_net_total'),
                'vat_rate' => __('e-billing::fields.hint_missing_vat_rate'),
                'gross_total' => __('e-billing::fields.hint_missing_gross_total'),
                'invoice_date' => __('e-billing::fields.hint_missing_invoice_date'),
                'currency' => __('e-billing::fields.hint_missing_currency'),
                'supplier_name' => __('e-billing::fields.hint_missing_supplier_name'),
                'minimum_quantity_surcharge' => __('e-billing::fields.hint_missing_minimum_quantity_surcharge'),
                'freight_flat_rate' => __('e-billing::fields.hint_missing_freight_flat_rate'),
                'quantity' => __('e-billing::fields.hint_missing_quantity'),
                'description' => __('e-billing::fields.hint_missing_description'),
                'buyer_email' => __('e-billing::fields.hint_missing_buyer_email'),
                default => __('e-billing::fields.hint_missing_default'),
            };
        }

        if ($status === 'needs_review' && ($validation['reason'] ?? null) === 'unrecognized') {
            return __('e-billing::fields.hint_review_unrecognized', [
                'printed' => (string) ($validation['printed'] ?? ''),
            ]);
        }

        if ($status === 'needs_review' && ($validation['reason'] ?? null) === 'printed_differs_from_config') {
            return __('e-billing::fields.hint_review_printed_differs_from_config', [
                'printed' => (string) ($validation['printed'] ?? ''),
            ]);
        }

        if ($status === 'needs_review' && ($validation['reason'] ?? null) === 'unknown_country_code') {
            return __('e-billing::fields.hint_review_unknown_country_code', [
                'printed' => (string) ($validation['printed'] ?? ''),
            ]);
        }

        if ($status === 'needs_review' && ($validation['reason'] ?? null) === 'paid_amount_exceeds_gross') {
            return __('e-billing::fields.hint_review_paid_amount_exceeds_gross');
        }

        if ($status === 'needs_review' && ($validation['reason'] ?? null) === 'consignee_address_missing') {
            return __('e-billing::fields.hint_review_consignee_address_missing');
        }

        if ($status === 'needs_review' && ($validation['reason'] ?? null) === 'consignee_not_in_master_data') {
            return __('e-billing::fields.hint_review_consignee_not_in_master_data');
        }

        if ($status === 'needs_review' && ($validation['reason'] ?? null) === 'name_incomplete') {
            return __('e-billing::fields.hint_review_name_incomplete', [
                'printed' => (string) ($validation['printed'] ?? ''),
            ]);
        }

        if ($status === 'needs_review' && ($validation['reason'] ?? null) === 'name_contains_unknown_number') {
            return __('e-billing::fields.hint_review_name_contains_unknown_number', [
                'printed' => (string) ($validation['printed'] ?? ''),
            ]);
        }

        if ($status === 'needs_review'
            && ($validation['reason'] ?? null) === 'name_differs_from_master_data'
            && isset($validation['expected'])
        ) {
            return __('e-billing::fields.hint_review_name_differs_from_master_data', [
                'expected' => $validation['expected'],
            ]);
        }

        if ($status === 'needs_review' && ($validation['reason'] ?? null) === 'master_data_unavailable') {
            return __('e-billing::fields.hint_review_master_data_unavailable');
        }

        if ($status === 'needs_review') {
            return match ($field) {
                'customer_number' => self::hasMatchedId($validation)
                    ? __('e-billing::fields.hint_review_customer_number_matched')
                    : __('e-billing::fields.hint_review_customer_number'),
                'customer_name' => __('e-billing::fields.hint_review_customer_name'),
                'article_number' => __('e-billing::fields.hint_review_article_number'),
                'material' => __('e-billing::fields.hint_review_material'),
                'customer_vat_id' => __('e-billing::fields.hint_review_customer_vat_id'),
                'supplier_vat_id' => __('e-billing::fields.hint_review_supplier_vat_id'),
                'unit_price' => __('e-billing::fields.hint_review_unit_price'),
                'minimum_quantity_surcharge' => __('e-billing::fields.hint_review_minimum_quantity_surcharge'),
                'freight_flat_rate' => __('e-billing::fields.hint_review_freight_flat_rate'),
                'delivery_date' => __('e-billing::fields.hint_review_delivery_date'),
                'payment_terms' => __('e-billing::fields.hint_review_payment_discount', [
                    'printed' => (string) ($validation['printed'] ?? ''),
                    'expected' => (string) ($validation['expected'] ?? ''),
                ]),
                'totals_reconciliation' => __('e-billing::fields.hint_review_totals_reconciliation', [
                    'difference' => (string) ($validation['difference'] ?? ''),
                ]),
                'allowance_charge_reason_codes' => __('e-billing::fields.hint_review_allowance_charge_reason_codes', [
                    'charges' => implode(', ', array_map(
                        static fn (array $charge): string => trim(implode('', [
                            $charge['line'] !== null ? '#'.$charge['line'].' ' : '',
                            $charge['reason_text'] ?? '',
                            $charge['reason_code'] !== null ? ' ('.$charge['reason_code'].')' : '',
                        ])),
                        $validation['charges'] ?? [],
                    )),
                ]),
                'document_type' => ($validation['reason'] ?? null) === 'declared_document_type_mismatch'
                    ? __('e-billing::fields.hint_review_declared_document_type')
                    : __('e-billing::fields.hint_review_default'),
                'invoice_number' => ($validation['reason'] ?? null) === 'duplicate_invoice_number'
                    ? __('e-billing::fields.hint_review_duplicate_invoice_number')
                    : __('e-billing::fields.hint_review_default'),
                default => __('e-billing::fields.hint_review_default'),
            };
        }

        // Display-only inbox To — no master-data corroboration yet (deferred).
        if ($field === 'buyer_email') {
            return __('e-billing::fields.hint_info_buyer_email');
        }

        if (($validation['reason'] ?? null) === 'address_differs_from_master_data') {
            $details = [];
            if (isset($validation['master_data_city'])) {
                $details[] = __('e-billing::fields.hint_info_address_differs_city', [
                    'city' => $validation['master_data_city'],
                ]);
            }
            if (isset($validation['master_data_additional_lines'])) {
                $details[] = $validation['master_data_additional_lines'] === ''
                    ? __('e-billing::fields.hint_info_address_differs_no_additional_lines')
                    : __('e-billing::fields.hint_info_address_differs_additional_lines', [
                        'lines' => $validation['master_data_additional_lines'],
                    ]);
            }

            return __('e-billing::fields.hint_info_address_differs', [
                'details' => implode(__('e-billing::fields.hint_info_address_differs_separator'), $details),
            ]);
        }

        if ($field === 'delivery_address' && ($validation['reason'] ?? null) === 'consignee_not_in_master_data') {
            return __('e-billing::fields.hint_info_consignee_not_in_master_data');
        }

        // Preceding invoice lookup warns without blocking (ADR 0009 addendum).
        if ($field === 'preceding_invoice_number') {
            return match ($validation['reason'] ?? null) {
                'preceding_invoice_not_found' => __('e-billing::fields.hint_warning_preceding_invoice_not_found'),
                'preceding_invoice_date_mismatch' => __(
                    'e-billing::fields.hint_warning_preceding_invoice_date_mismatch',
                ),
                default => null,
            };
        }

        return null;
    }

    /**
     * @param  array{matched_id?: mixed, reason?: mixed}|null  $validation
     */
    private static function hasMatchedId(?array $validation): bool
    {
        $matchedId = $validation['matched_id'] ?? null;

        return is_string($matchedId) && $matchedId !== '';
    }
}
