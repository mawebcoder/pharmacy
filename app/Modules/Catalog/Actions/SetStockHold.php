<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Enums\PricingInputChange;
use App\Modules\Catalog\Enums\StockStatus;
use App\Modules\Catalog\Events\PricingInputsChanged;
use App\Modules\Catalog\Events\ProductsSearchFieldsChanged;
use App\Modules\Catalog\Models\ProductVariant;
use Illuminate\Support\Facades\DB;

/**
 * «ناموجود (دستی)» (owner, 2026-12-02): holds SKUs out of stock whatever their suppliers have, or releases them; a
 * released SKU's stock is decided by Pricing again from its suppliers (a SKU back in stock texts the customers waiting
 * with «خبرم کن»). Every change is in the SKU's activity log.
 */
final class SetStockHold
{
    /**
     * @param  list<int>  $variantIds
     */
    public function __invoke(array $variantIds, bool $hold, ?int $adminId = null): void
    {
        $variants = ProductVariant::query()->whereKey($variantIds)->get();

        if ($variants->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($variants, $hold): void {
            foreach ($variants as $variant) {
                $variant->setHeldOutOfStock($hold);

                if ($hold) {
                    $variant->setStockStatus(StockStatus::OutOfStock);
                }

                $variant->save();
            }
        });

        $ids = array_values($variants->map(fn (ProductVariant $variant): int => $variant->getId())->all());
        ProductsSearchFieldsChanged::dispatch(array_values(array_unique($variants->map(fn (ProductVariant $variant): int => $variant->getProductId())->all())));

        if (! $hold) {
            event(new PricingInputsChanged($ids, PricingInputChange::StockReleased, $adminId));
        }
    }
}
