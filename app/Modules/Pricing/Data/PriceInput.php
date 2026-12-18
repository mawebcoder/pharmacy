<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Data;

/**
 * What the admin types for a SKU's price (roadmap D3.2, owner 2026-12-17): the compare-at (box) price and the selling
 * price, or a discount % as a shortcut that gives the selling price (CalculateVariantPrice::resolve). Money in Rial.
 */
final readonly class PriceInput
{
    public function __construct(
        public ?int $officialPrice,
        public ?float $discountPercent = null,
        public ?int $sellingPrice = null,
    ) {}
}
