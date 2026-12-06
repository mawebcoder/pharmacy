<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Queries;

use App\Modules\Catalog\Models\Brand;
use Collator;
use Illuminate\Support\Facades\Cache;

/**
 * The brands list of the header mega menu and the mobile menu (owner, 2026-11-30, replacing the /brands page): active
 * brands with a product for sale, sorted by Persian name, each linking to its brand page (/brands/{slug}), the
 * indexable page, not the noindex list filtered by the brand (owner, 2026-12-06).
 * Cached for ten minutes, like the menus, so a brand whose last product stops selling drops out on its own.
 */
final class BrandMenu
{
    public const string CACHE_KEY = 'catalog:brand-menu';

    /**
     * @return list<array{name: string, url: string}>
     */
    public function links(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addMinutes(10), fn (): array => $this->build());
    }

    /**
     * @return list<array{name: string, url: string}>
     */
    private function build(): array
    {
        $collator = new Collator('fa');

        $brands = Brand::query()->active()->withProductsForSale()->get([Brand::COLUMN_ID, Brand::COLUMN_NAME_FA, Brand::COLUMN_SLUG])->all();
        usort($brands, fn (Brand $a, Brand $b): int => (int) $collator->compare($a->getNameFa(), $b->getNameFa()));

        return array_map(fn (Brand $brand): array => [
            'name' => $brand->getNameFa(),
            'url' => route('brands.show', $brand->getSlug()),
        ], $brands);
    }
}
