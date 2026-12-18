<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Catalog\Actions\SaveFlashDeal;
use App\Modules\Catalog\Actions\SyncFlashDealPrices;
use App\Modules\Catalog\Data\FlashDealData;
use App\Modules\Catalog\Models\FlashDeal;
use App\Modules\Catalog\Models\Product;
use App\Modules\Content\Actions\SetFlashDealWidget;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * Sample flash deals (roadmap S28) so the home page «پیشنهاد لحظه‌ای» row and /deals have something to show: up to 6
 * products for sale get a deal at about 20% off their regular price, each with its own end (2 to 12 hours from now,
 * so the countdown runs to the last one), 20 units each. The home row is turned on. Local and testing only; running it again replaces the demo deals that sold nothing.
 *
 *   php artisan db:seed --class=FlashDealsDemoSeeder
 */
final class FlashDealsDemoSeeder extends Seeder
{
    public const int DEALS = 6;

    public const int UNITS = 20;

    public function run(SaveFlashDeal $saveDeal, SetFlashDealWidget $setWidget, SyncFlashDealPrices $syncPrices): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('FlashDealsDemoSeeder adds sample deals and does not run in production.');
        }

        $products = Product::query()
            ->active()
            ->with(['variants'])
            ->get()
            ->filter(fn (Product $product): bool => $product->isSellableType() && ($product->getDefaultVariant()?->isInStock() ?? false))
            ->take(self::DEALS)
            ->values();

        if ($products->isEmpty()) {
            $this->command?->warn('No product is for sale; run HomePageDemoSeeder first. Nothing added.');

            return;
        }

        foreach ($products as $index => $product) {
            $variant = $product->getDefaultVariant();

            if ($variant === null) {
                continue;
            }

            $regular = $variant->regularPrice();
            // About 20% off, in whole thousands of toman.
            $dealPrice = max(10_000, intdiv($regular * 80, 100 * 10_000) * 10_000);

            if ($dealPrice >= $regular) {
                continue;
            }

            FlashDeal::query()
                ->where(FlashDeal::COLUMN_VARIANT_ID, $variant->getId())
                ->where(FlashDeal::COLUMN_SOLD_COUNT, 0)
                ->delete();

            $saveDeal(new FlashDealData(
                variantId: $variant->getId(),
                dealPrice: $dealPrice,
                startsAt: Carbon::now()->subMinutes(5),
                endsAt: Carbon::now()->addHours(2 + 2 * $index),
                quantityLimit: self::UNITS,
                isActive: true,
            ));
        }

        // Deal prices are synced by a queued job; a seeder is not a request, so it puts them on the SKUs now.
        $syncPrices();
        $setWidget(true);

        $this->command?->info('Flash deals added for '.$products->count().' products; the home page «پیشنهاد لحظه‌ای» row is on.');
    }
}
