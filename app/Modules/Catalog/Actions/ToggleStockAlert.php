<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\StockAlert;

/**
 * «خبرم کن» (owner, 2026-12-02): starts the customer's wait for an active product, or ends it when they already wait.
 * Returns whether they wait now.
 */
final class ToggleStockAlert
{
    #[\NoDiscard]
    public function __invoke(int $customerId, int $productId): bool
    {
        $removed = StockAlert::query()
            ->where(StockAlert::COLUMN_CUSTOMER_ID, $customerId)
            ->where(StockAlert::COLUMN_PRODUCT_ID, $productId)
            ->delete();

        if ($removed > 0 || ! Product::query()->active()->whereKey($productId)->exists()) {
            return false;
        }

        StockAlert::query()->insertOrIgnore([StockAlert::COLUMN_CUSTOMER_ID => $customerId, StockAlert::COLUMN_PRODUCT_ID => $productId, StockAlert::COLUMN_CREATED_AT => now()]);

        return true;
    }
}
