<?php

declare(strict_types=1);

namespace Moox\EBilling\ViewModels;

use Carbon\Carbon;
use Moox\EBilling\Support\FieldValidationProfile;
use Moox\EBilling\Support\InvoiceDisplayNumberFormatter;
use Moox\EBilling\Support\InvoiceFieldLabels;
use Moox\EBilling\Support\InvoiceUiPresentation;
use Moox\EBilling\Support\LineAllowanceChargeResolver;
use Moox\EBilling\Support\PartialDeliveries;
use Moox\EBilling\Support\PartyAddressFormatter;
use Moox\EBilling\Support\ReviewFieldCatalog;
use Moox\Invoice\Models\InvoiceLine;

final class InvoiceLineViewModel
{
    /**
     * @param  array<string, array{status: string, source?: string, matched_id?: string}>  $lineValidations
     */
    public function __construct(
        private InvoiceLine $line, // Extend InvoiceLine in your host app if needed
        private array $lineValidations = [],
        private ?string $documentType = null,
    ) {
        $this->line->loadMissing('allowanceCharges');
    }

    public function position(): ?string
    {
        $p = $this->line->position;

        return is_numeric($p) ? (string) $p : (is_string($p) ? $p : null);
    }

    public function subtitle(): ?string
    {
        return $this->line->is_non_goods === true ? __('e-billing::fields.non_goods_line') : null;
    }

    /**
     * @return list<FieldViewData>
     */
    public function fields(): array
    {
        $names = [
            'position', 'description', 'description_detail',
            'quantity', 'unit', 'unit_price', 'line_total', 'vat_category',
            'article_number', 'buyer_article_number', 'material', 'customs_tariff_number', 'origin_country',
            'delivery_date', 'delivery_note_number',
            'order_number', 'order_date', 'delivery_address',
            'weight_kg_total', 'weight_kg_net',
            'surcharge_amount', 'surcharge_description',
            'material_test_certificate', 'material_test_certificate_price',
        ];

        return array_map(fn (string $name): FieldViewData => $this->buildField($name), $names);
    }

    /**
     * @param  bool  $includeEmpty  also empty fields, so the review workspace can fill them
     * @return list<FieldViewData>
     */
    public function relevantFields(bool $includeEmpty = false): array
    {
        $fields = array_values(array_filter(
            $this->fields(),
            fn (FieldViewData $f): bool => $includeEmpty
                || $f->value !== null && $f->value !== ''
                || in_array($f->status(), ['missing', 'needs_review', 'invalid', 'unmatched'], true)
        ));

        return InvoiceUiPresentation::withoutHidden(
            $fields,
            InvoiceUiPresentation::hiddenLineFields($this->documentType),
        );
    }

    /**
     * @param  list<FieldViewData>|null  $visible  Pass relevantFields() to avoid a second filter pass
     * @return array{open: bool, issue_count: int, issue_label: ?string}
     */
    public function collapsibleState(?array $visible = null): array
    {
        return InvoiceUiPresentation::collapsibleState(
            $visible ?? $this->relevantFields(),
            defaultOpen: false,
            map: 'line',
            documentType: $this->documentType,
        );
    }

    private function buildField(string $name): FieldViewData
    {
        $entry = $this->lineValidations[$name] ?? null;
        $stored = is_array($entry) ? $entry : null;
        $rawValue = $this->resolveFieldValue($name);
        $validation = $this->resolveDisplayValidation($name, $rawValue, $stored);
        $status = is_array($validation) && isset($validation['status']) && is_string($validation['status'])
            ? $validation['status']
            : '';

        return new FieldViewData(
            field: $name,
            label: InvoiceFieldLabels::label($name),
            btNumber: InvoiceFieldLabels::btNumber($name, 'invoice_line'),
            value: $this->formatValue($name),
            validation: $validation,
            hint: InvoiceFieldLabels::hint($name, $status, $validation),
            editKey: ReviewFieldCatalog::lineKey($this->line, $name),
        );
    }

    /**
     * Same display rules as invoice header fields, using invoice_line MoSCoW maps.
     *
     * @return array{status: string}|null
     */
    private function resolveDisplayValidation(string $field, mixed $rawValue, ?array $storedValidation): ?array
    {
        $hasValue = ! ($rawValue === null || $rawValue === '' || (is_array($rawValue) && $rawValue === []));
        $keepStored = $storedValidation !== null
            && ($hasValue || ! in_array($storedValidation['status'] ?? null, ['parsed', 'validated', 'db_validated'], true));

        if ($keepStored) {
            return $storedValidation;
        }

        if ($hasValue) {
            return ['status' => 'parsed'];
        }

        return $this->emptyLineFieldValidation($field);
    }

    /**
     * @return array{status: string}
     */
    private function emptyLineFieldValidation(string $field): array
    {
        if (FieldValidationProfile::isNotApplicableOnNonGoodsLine($this->line->is_non_goods === true, $field)) {
            return ['status' => 'not_applicable'];
        }

        $priority = FieldValidationProfile::priority($field, $this->documentType, isLineField: true);

        if ($priority === 'could') {
            return ['status' => 'not_applicable'];
        }

        if ($priority === 'must') {
            return ['status' => 'missing'];
        }

        $contextualShould = FieldValidationProfile::contextualShould($this->documentType, forLines: true);

        return [
            'status' => in_array($field, $contextualShould, true)
                ? 'missing'
                : 'not_applicable',
        ];
    }

    private function formatValue(string $field): mixed
    {
        $partialDeliveries = PartialDeliveries::normalize($this->line->deliveries ?? null);
        if (in_array($field, ['delivery_date', 'delivery_note_number'], true) && count($partialDeliveries) > 1) {
            return $this->formatPartialDeliveries($field, $partialDeliveries);
        }

        $value = $this->resolveFieldValue($field);

        if ($value === null || $value === '') {
            return null;
        }

        if ($field === 'delivery_address') {
            return is_string($value) ? $value : null;
        }

        if (in_array($field, ['unit_price', 'line_total', 'surcharge_amount', 'material_test_certificate_price'], true) && is_numeric($value)) {
            return number_format((float) $value, 2, ',', '.');
        }

        if ($field === 'quantity' && is_numeric($value)) {
            return InvoiceDisplayNumberFormatter::formatQuantity($value);
        }

        if (in_array($field, ['weight_kg_total', 'weight_kg_net'], true) && is_numeric($value)) {
            return InvoiceDisplayNumberFormatter::formatWeight($value);
        }

        if (in_array($field, ['delivery_date', 'order_date'], true) && is_string($value) && $value !== '') {
            try {
                return Carbon::parse($value)->format('d.m.Y');
            } catch (\Throwable) {
                return $value;
            }
        }

        return is_scalar($value) ? $value : null;
    }

    /**
     * One row per partial delivery: its date with the quantity, or its delivery note with the date.
     *
     * @param  list<array{date: ?string, delivery_note: ?string, quantity: ?float}>  $partialDeliveries
     */
    private function formatPartialDeliveries(string $field, array $partialDeliveries): string
    {
        return implode("\n", array_map(function (array $delivery) use ($field): string {
            $date = $delivery['date'] !== null ? Carbon::parse($delivery['date'])->format('d.m.Y') : '—';

            if ($field === 'delivery_note_number') {
                return ($delivery['delivery_note'] ?? '—')." ({$date})";
            }

            return $delivery['quantity'] !== null
                ? $date.' ('.InvoiceDisplayNumberFormatter::formatQuantity($delivery['quantity']).' '.$this->line->unit.')'
                : $date;
        }, $partialDeliveries));
    }

    private function resolveFieldValue(string $field): mixed
    {
        return match ($field) {
            'surcharge_amount' => LineAllowanceChargeResolver::resolveSurchargeAmount($this->line->allowanceCharges),
            'surcharge_description' => LineAllowanceChargeResolver::resolveSurchargeDescription($this->line->allowanceCharges),
            'material_test_certificate_price' => LineAllowanceChargeResolver::resolveMaterialTestCertificatePrice(
                $this->line->allowanceCharges,
                $this->line,
            ),
            'delivery_address' => PartyAddressFormatter::format($this->line->delivery),
            'vat_category' => $this->line->invoice?->vat_category,
            default => $this->line->getAttribute($field),
        };
    }
}
