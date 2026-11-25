<?php

declare(strict_types=1);

namespace Moox\Invoice\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Moox\Core\Entities\Items\Item\BaseItemModel;
use Moox\Invoice\Database\Factories\InvoiceLineFactory;
use Moox\Invoice\Support\En16931\Address;
use Moox\Invoice\Support\En16931\Casts\DeliveryPartyCast;
use Moox\Invoice\Support\En16931\Party;
use Moox\Invoice\Support\InvoiceModels;

/**
 * @property Party|null $delivery
 * @property string|null $unit_code
 * @property list<array{date: ?string, delivery_note: ?string, quantity: ?float}>|null $deliveries Partial deliveries
 * @property bool $is_non_goods Bills or credits an amount, not an article; set explicitly, never derived
 * @property string|null $buyer_article_number The buyer's article number (BT-156)
 * @property string|null $origin_country The item's country of origin, ISO 3166-1 alpha-2 (BT-159)
 */
class InvoiceLine extends BaseItemModel
{
    /** @use HasFactory<InvoiceLineFactory> */
    use HasFactory;

    use HasUuids;
    use SoftDeletes;

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'invoice_id',
        'position',
        'unit',
        'unit_code',
        'quantity',
        'description',
        'description_detail',
        'article_number',
        'buyer_article_number',
        'customs_tariff_number',
        'origin_country',
        'unit_price',
        'line_total',
        'is_non_goods',
        'delivery',
        'delivery_date',
        'delivery_note_number',
        'deliveries',
        'order_number',
        'order_date',
    ];

    /**
     * BT-159 is stored as an upper-case ISO 3166-1 alpha-2 code, also when a reviewer types it in lower case.
     *
     * @return Attribute<string|null, string|null>
     */
    protected function originCountry(): Attribute
    {
        return Attribute::make(set: static function (?string $value): ?string {
            $code = Address::normalizeCountryCode((string) $value);

            return $code === '' ? null : $code;
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'delivery' => DeliveryPartyCast::class,
            'deliveries' => 'array',
            'quantity' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
            'is_non_goods' => 'boolean',
            'position' => 'integer',
        ];
    }

    public static function getResourceName(): string
    {
        return 'invoice_line';
    }

    public static function newFactory(): InvoiceLineFactory
    {
        return InvoiceLineFactory::new();
    }

    /**
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(InvoiceModels::invoice());
    }

    /**
     * @return MorphMany<InvoiceAllowanceCharge, $this>
     */
    public function allowanceCharges(): MorphMany
    {
        return $this->morphMany(InvoiceModels::invoiceAllowanceCharge(), 'chargeable');
    }
}
