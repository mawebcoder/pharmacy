<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Listeners;

use App\Modules\Catalog\Jobs\NotifyStockAlerts;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Models\StockAlert;

/**
 * Whenever a SKU is saved (pricing jobs, the admin, flash deals; owner, 2026-12-02): when it comes back in stock, or its
 * discount appears or grows, the customers waiting for its product with «خبرم کن» are texted (NotifyStockAlerts, after
 * the save is committed). Nothing is queued for a product nobody waits for.
 */
final readonly class QueueStockAlertNotifications
{
    public function handle(ProductVariant $variant): void
    {
        if (! $variant->isActive() || ! $variant->wasChanged([
            ProductVariant::COLUMN_STOCK_STATUS, ProductVariant::COLUMN_PRICE, ProductVariant::COLUMN_SALE_PRICE,
            ProductVariant::COLUMN_FLASH_DEAL_PRICE, ProductVariant::COLUMN_OFFICIAL_PRICE, ProductVariant::COLUMN_IS_ACTIVE,
        ])) {
            return;
        }

        $productId = $variant->getProductId();

        if (! StockAlert::query()->where(StockAlert::COLUMN_PRODUCT_ID, $productId)->exists()) {
            return;
        }

        $before = (new ProductVariant)->setRawAttributes($variant->getRawOriginal(), sync: true);

        if (! $before->isInStock() && $variant->isInStock()) {
            NotifyStockAlerts::dispatch($productId, backInStock: true)->afterCommit();

            return;
        }

        if ($variant->discountPercent() > $before->discountPercent()) {
            NotifyStockAlerts::dispatch($productId, backInStock: false, discountPercent: $variant->discountPercent())->afterCommit();
        }
    }
}
