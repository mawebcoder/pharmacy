<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Queries;

use App\Modules\Catalog\Enums\TagMenuGroup;
use App\Modules\Catalog\Enums\TagType;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\Tag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

/**
 * «خرید بر اساس نیاز» (owner, 2026-12-14): the need tags listed on /needs, which the menus link to once, under their
 * menu group in TagMenuGroup's order, each group in the tags' «ترتیب». A tag shows only with a group and at least
 * MIN_PRODUCTS products for sale, so a thin page never gets a site-wide link; empty groups are left out. Cached for ten
 * minutes, like the brands menu, so a tag whose products stop selling drops out on its own.
 */
final class NeedMenu
{
    public const string CACHE_KEY = 'catalog:need-menu';

    public const int MIN_PRODUCTS = 3;

    /**
     * @return list<array{label: string, links: list<array{name: string, url: string, count: int}>}>
     */
    public function groups(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addMinutes(10), fn (): array => $this->build());
    }

    /**
     * @return list<array{label: string, links: list<array{name: string, url: string, count: int}>}>
     */
    private function build(): array
    {
        $tags = Tag::query()
            ->where(Tag::COLUMN_TYPE, TagType::Need)
            ->whereNotNull(Tag::COLUMN_MENU_GROUP)
            ->withCount(['products' => fn (Builder $products): Builder => self::forSale($products)])
            ->orderBy(Tag::COLUMN_SORT)
            ->orderBy(Tag::COLUMN_ID)
            ->get()
            ->filter(fn (Tag $tag): bool => (int) $tag->getAttribute('products_count') >= self::MIN_PRODUCTS);

        $groups = [];

        foreach (TagMenuGroup::cases() as $group) {
            $links = array_values($tags
                ->filter(fn (Tag $tag): bool => $tag->getMenuGroup() === $group)
                ->map(fn (Tag $tag): array => [
                    'name' => $tag->getNameFa(),
                    'url' => route('tags.show', $tag),
                    'count' => (int) $tag->getAttribute('products_count'),
                ])
                ->all());

            if ($links !== []) {
                $groups[] = ['label' => $group->label(), 'links' => $links];
            }
        }

        return $groups;
    }

    /**
     * @param  Builder<Product>  $products
     * @return Builder<Product>
     */
    private static function forSale(Builder $products): Builder
    {
        return $products->sellable();
    }
}
