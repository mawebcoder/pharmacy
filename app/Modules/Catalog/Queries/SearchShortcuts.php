<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Queries;

use App\Modules\Catalog\Enums\TagType;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Tag;
use App\Modules\Settings\Queries\StoreSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * The categories and brands the admin pins to the search panel in «تنظیمات فروشگاه» › «جستجو» (owner, 2026-11-15),
 * shown when the box is empty and when the text matches no category or brand. Only what the storefront shows is
 * returned (visible categories and active brands with a product for sale), in the admin's order, with their icons and logos.
 * The empty box also offers «خرید بر اساس مشکل» and «جستجو بر اساس ماده مؤثره» (owner, 2026-12-14): the need menu's
 * concerns and the featured ingredients, each with NeedMenu::MIN_PRODUCTS products for sale.
 */
final readonly class SearchShortcuts
{
    public const int MAX_TAGS = 8;

    public const string INGREDIENTS_CACHE_KEY = 'catalog:search-ingredients';

    public function __construct(private StoreSettings $settings, private CategoryTree $tree, private NeedMenu $needMenu) {}

    /**
     * The need menu's first concerns, in its order.
     *
     * @return list<array{name: string, url: string}>
     */
    public function needs(): array
    {
        $links = array_merge(...array_map(fn (array $group): array => $group['links'], $this->needMenu->groups()));

        return array_map(fn (array $link): array => ['name' => $link['name'], 'url' => $link['url']], array_slice($links, 0, self::MAX_TAGS));
    }

    /**
     * The featured ingredient tags in their chip order, cached for ten minutes like the need menu.
     *
     * @return list<array{name: string, url: string}>
     */
    public function ingredients(): array
    {
        return Cache::remember(self::INGREDIENTS_CACHE_KEY, now()->addMinutes(10), fn (): array => Tag::query()
            ->featured()
            ->where(Tag::COLUMN_TYPE, TagType::Nutrient)
            ->whereHas('products', fn (Builder $products) => $products->sellable(), '>=', NeedMenu::MIN_PRODUCTS)
            ->limit(self::MAX_TAGS)
            ->get()
            ->map(fn (Tag $tag): array => ['name' => $tag->getNameFa(), 'url' => route('tags.show', $tag)])
            ->values()
            ->all());
    }

    /**
     * @return Collection<int, Category>
     */
    public function categories(): Collection
    {
        $ids = array_values(array_intersect($this->settings->searchCategoryIds(), $this->tree->visibleIds()));

        return self::inOrder(Category::query()->withProductsForSale()->whereKey($ids)->get(), $ids);
    }

    /**
     * @return Collection<int, Brand>
     */
    public function brands(): Collection
    {
        $ids = $this->settings->searchBrandIds();

        return self::inOrder(Brand::query()->active()->withProductsForSale()->with('media')->whereKey($ids)->get(), $ids);
    }

    /**
     * @template TModel of Model
     *
     * @param  Collection<int, TModel>  $models
     * @param  list<int>  $ids
     * @return Collection<int, TModel>
     */
    public static function inOrder(Collection $models, array $ids): Collection
    {
        $byId = $models->keyBy(fn (Model $model): int => (int) $model->getKey());

        return new Collection(array_values(array_filter(array_map(fn (int $id): ?Model => $byId->get($id), $ids))));
    }
}
