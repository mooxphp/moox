<?php

declare(strict_types=1);

namespace Moox\Invoice\Support;

use Moox\Invoice\Support\En16931\Party;

readonly class InvoiceLineDraft
{
    /**
     * @param  list<ChargeDraft>  $charges
     * @param  array<string, mixed>  $extra  Host extension attributes; each key must be fillable
     *                                       on the configured line model or persistence fails.
     * @param  list<array{date: ?string, delivery_note: ?string, quantity: ?float}>  $deliveries  Partial deliveries; empty when delivered at once.
     * @param  bool  $is_non_goods  The line bills or credits an amount, not an article.
     * @param  string|null  $buyer_article_number  The buyer's article number (BT-156).
     * @param  string|null  $origin_country  The item's country of origin, ISO 3166-1 alpha-2 (BT-159).
     */
    public function __construct(
        public int $position,
        public string $unit,
        public float $quantity,
        public ?string $description,
        public ?string $description_detail,
        public ?string $article_number,
        public ?string $customs_tariff_number,
        public float $unit_price,
        public float $line_total,
        public ?string $delivery_date,
        public ?string $delivery_note_number,
        public ?string $order_number,
        public ?string $order_date,
        public ?Party $delivery,
        public array $charges = [],
        public array $extra = [],
        public ?string $unit_code = null,
        public array $deliveries = [],
        public bool $is_non_goods = false,
        public ?string $buyer_article_number = null,
        public ?string $origin_country = null,
    ) {
    }
}
