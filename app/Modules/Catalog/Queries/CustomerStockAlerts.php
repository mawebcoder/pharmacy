<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Queries;

use App\Modules\Catalog\Models\StockAlert;

/**
 * The products a customer waits for with «خبرم کن» (owner, 2026-12-02), so a page's buttons can show their state.
 */
final readonly class CustomerStockAlerts
{
    /**
     * @return list<int>
     */
    public function productIds(int $customerId): array
    {
        return array_values(StockAlert::query()
            ->where(StockAlert::COLUMN_CUSTOMER_ID, $customerId)
            ->pluck(StockAlert::COLUMN_PRODUCT_ID)
            ->map(fn (mixed $id): int => (int) $id)
            ->all());
    }
}
