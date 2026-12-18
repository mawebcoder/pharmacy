<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Data;

use App\Modules\Catalog\Enums\StockStatus;

/**
 * What Pricing needs to price one SKU (roadmap D3.2): the box price copy (used until the SKU has a price record), the
 * current selling and haraj prices and record, the stock, and the haraj percentages. Money in Rial.
 */
final readonly class VariantPricingInput
{
    public function __construct(
        public int $variantId,
        public int $productId,
        public ?int $officialPrice,
        public ?int $salePrice,
        public int $price,
        public ?int $currentPriceId,
        public StockStatus $stockStatus,
        public ?float $harajPercent = null,
        public ?float $productHarajPercent = null,
    ) {}

    /**
     * The haraj percentage that applies (owner, 2026-11-17): the SKU's own, else its product's; null or 0 is none.
     */
    public function effectiveHarajPercent(): ?float
    {
        $percent = $this->harajPercent ?? $this->productHarajPercent;

        return $percent !== null && $percent > 0 ? $percent : null;
    }
}
