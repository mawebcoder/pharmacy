<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Jobs;

use App\Modules\Catalog\Events\ProductsSearchFieldsChanged;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Orders\Queries\ProductSales;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Nightly popularity (roadmap S39, owner 2026-11-27): each product's units in paid orders of the last 30 days into
 * products.sales_30d, for «پرفروش‌ترین»; and every product's and SKU's units sold over all time into units_sold (owner,
 * 2026-12-02), which ranks products with the same score and picks the SKU a card shows. A cancelled order no longer
 * counts. Only rows whose count changed are saved, and only those products re-indexed. Scheduled in CatalogServiceProvider.
 */
final class RecalculateProductSales implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public const int DAYS = 30;

    public function __construct()
    {
        // With the other search work, so the default queue's order and SMS jobs never wait behind it.
        $this->onQueue('search');
    }

    public function handle(ProductSales $sales): void
    {
        $changed = [
            ...self::store(Product::class, Product::COLUMN_SALES_30D, $sales->unitsSince(now()->subDays(self::DAYS))),
            ...self::store(Product::class, Product::COLUMN_UNITS_SOLD, $sales->allTimeUnitsByProduct()),
        ];
        $variantsChanged = self::store(ProductVariant::class, ProductVariant::COLUMN_UNITS_SOLD, $sales->allTimeUnitsByVariant());

        if ($variantsChanged !== []) {
            // A SKU's sales can change which SKU its product shows.
            $changed = [...$changed, ...ProductVariant::withTrashed()->whereKey($variantsChanged)->pluck(ProductVariant::COLUMN_PRODUCT_ID)->map(intval(...))->all()];
        }

        if ($changed !== []) {
            ProductsSearchFieldsChanged::dispatch(array_values(array_unique($changed)));
        }
    }

    /**
     * Writes the counts that changed into one column; rows no longer counted go back to 0.
     *
     * @param  class-string<Product|ProductVariant>  $model
     * @param  array<int, int>  $units  id => units
     * @return list<int> the ids whose count changed
     */
    private static function store(string $model, string $column, array $units): array
    {
        $current = array_map(intval(...), $model::withTrashed()
            ->where(fn ($query) => $query->where($column, '>', 0)->orWhereKey(array_keys($units)))
            ->pluck($column, 'id')
            ->all());
        $changed = [];

        foreach ($current as $id => $was) {
            $now = $units[$id] ?? 0;

            if ($now !== $was) {
                $model::withTrashed()->whereKey($id)->update([$column => $now]);
                $changed[] = (int) $id;
            }
        }

        return $changed;
    }
}
