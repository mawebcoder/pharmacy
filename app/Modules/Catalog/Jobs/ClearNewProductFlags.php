<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Jobs;

use App\Modules\Catalog\Models\Product;
use App\Modules\Settings\Queries\StoreSettings;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;

/**
 * Every midnight, Tehran time (owner, 2026-12-02): the «جدید» flag of every product flagged the store's badge days
 * («مدت برچسب «جدید»», 14 by default) ago or earlier is turned off, so a product flagged at any hour of a day loses it at
 * the midnight that many days later. Saved one by one, so the change is in each product's activity log.
 */
final class ClearNewProductFlags implements ShouldQueue
{
    use Queueable;

    public function handle(StoreSettings $settings): void
    {
        $expiredBefore = Carbon::now((string) config('app.display_timezone'))->startOfDay()->subDays($settings->newBadgeDays() - 1);

        $products = Product::query()
            ->whereNotNull(Product::COLUMN_NEW_SINCE)
            ->where(Product::COLUMN_NEW_SINCE, '<', $expiredBefore->utc())
            ->lazyById();

        foreach ($products as $product) {
            /** @var Product $product */
            $product->markNew(false)->save();
        }
    }
}
