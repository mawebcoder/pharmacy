<?php

declare(strict_types=1);

namespace App\Modules\Catalog;

use App\Modules\Catalog\Events\AttributeValueSearchFieldsChanged;
use App\Modules\Catalog\Events\BrandSearchFieldsChanged;
use App\Modules\Catalog\Events\CategorySearchFieldsChanged;
use App\Modules\Catalog\Events\ProductsSearchFieldsChanged;
use App\Modules\Catalog\Events\SubcategorySearchFieldsChanged;
use App\Modules\Catalog\Events\TagSearchFieldsChanged;
use App\Modules\Catalog\Jobs\ClearNewProductFlags;
use App\Modules\Catalog\Jobs\RecalculateProductSales;
use App\Modules\Catalog\Jobs\SyncFlashDeals;
use App\Modules\Catalog\Listeners\NotifyAdminOfImportChunk;
use App\Modules\Catalog\Listeners\QueueProductReindex;
use App\Modules\Catalog\Listeners\QueueStockAlertNotifications;
use App\Modules\Catalog\Listeners\SavePendingStockAlert;
use App\Modules\Catalog\Listeners\SavePendingWishlistProduct;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Identity\Events\CustomerLoggedIn;
use App\Modules\Shared\ModuleServiceProvider;
use Filament\Actions\Imports\Events\ImportChunkProcessed;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;

final class CatalogServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        // A guest's heart click is saved once they sign in (roadmap S20).
        Event::listen(CustomerLoggedIn::class, SavePendingWishlistProduct::class);
        // «خبرم کن» pressed as a guest starts once they sign in (owner, 2026-12-02).
        Event::listen(CustomerLoggedIn::class, SavePendingStockAlert::class);
        // A SKU back in stock or discounted texts the customers waiting with «خبرم کن» (owner, 2026-12-02).
        ProductVariant::saved(fn (ProductVariant $variant) => app(QueueStockAlertNotifications::class)->handle($variant));
        // Catalog import (owner, 2026-11-27): the admin hears about failed rows after each chunk.
        Event::listen(ImportChunkProcessed::class, NotifyAdminOfImportChunk::class);

        // Product search documents are rebuilt from these events only, in bulk (owner, 2026-11-27): a product's
        // document also copies its SKUs, links, brand and categories, so Scout's save-time indexing would be both
        // early (before the links are saved) and incomplete. Brands and categories keep Scout's own syncing.
        Product::disableSearchSyncing();
        Event::listen([
            BrandSearchFieldsChanged::class,
            CategorySearchFieldsChanged::class,
            SubcategorySearchFieldsChanged::class,
            TagSearchFieldsChanged::class,
            AttributeValueSearchFieldsChanged::class,
            ProductsSearchFieldsChanged::class,
        ], QueueProductReindex::class);

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            // Flash deals that started or ended put or take their price on the SKU (roadmap S28).
            $schedule->job(new SyncFlashDeals)->everyMinute()->onOneServer();
            // The search indexes are checked against the database every night and every product re-pushed, so a lost
            // update cannot stay lost (owner, 2026-11-28: nightly, not hourly); after the 03:45 popularity count.
            $schedule->command('search:reconcile')->dailyAt('04:00')->timezone((string) config('app.display_timezone'))->onOneServer()->withoutOverlapping();
            // Units sold in the last 30 days, for ranking and «پرفروش‌ترین» (S39).
            $schedule->job(new RecalculateProductSales)->dailyAt('03:45')->timezone((string) config('app.display_timezone'))->onOneServer();
            // The «جدید» flags turned on two weeks ago go off at midnight (owner, 2026-12-02).
            $schedule->job(new ClearNewProductFlags)->dailyAt('00:00')->timezone((string) config('app.display_timezone'))->onOneServer();
        });
    }
}
