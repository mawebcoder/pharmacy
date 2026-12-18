<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Listeners;

use App\Modules\Catalog\Enums\PricingInputChange;
use App\Modules\Catalog\Events\PricingInputsChanged;
use App\Modules\Pricing\Enums\PriceChangeReason;
use App\Modules\Pricing\Jobs\RecalculateVariantPrices;

/**
 * A product's haraj changed, or a manual stock hold was released, in Catalog: re-price those SKUs from their latest
 * price records in the background (roadmap D3.2).
 */
final class QueuePriceRecalculation
{
    public function handle(PricingInputsChanged $event): void
    {
        if ($event->variantIds === []) {
            return;
        }

        RecalculateVariantPrices::dispatch($event->variantIds, match ($event->change) {
            PricingInputChange::Haraj => PriceChangeReason::HarajChanged,
            PricingInputChange::StockReleased => PriceChangeReason::Recalculated,
        }, $event->adminId)->afterCommit();
    }
}
