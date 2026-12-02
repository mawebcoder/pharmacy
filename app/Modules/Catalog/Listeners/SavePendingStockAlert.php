<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Listeners;

use App\Modules\Catalog\Models\StockAlert;
use App\Modules\Catalog\Support\PendingStockAlert;
use App\Modules\Identity\Events\CustomerLoggedIn;

/**
 * A guest who pressed «خبرم کن» was sent to sign in first (owner, 2026-12-02); once signed in, they wait for that product.
 */
final readonly class SavePendingStockAlert
{
    public function handle(CustomerLoggedIn $event): void
    {
        $productId = PendingStockAlert::pull();

        if ($productId === null) {
            return;
        }

        StockAlert::query()->insertOrIgnore([StockAlert::COLUMN_CUSTOMER_ID => $event->customerId, StockAlert::COLUMN_PRODUCT_ID => $productId, StockAlert::COLUMN_CREATED_AT => now()]);
        session()->flash(PendingStockAlert::SAVED_FLASH, true);
    }
}
