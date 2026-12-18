<?php

declare(strict_types=1);

namespace App\Modules\Content\Queries;

use App\Modules\Catalog\Queries\FlashDealProducts;
use App\Modules\Content\Enums\LinkType;
use App\Modules\Content\Enums\MenuLocation;
use App\Modules\Content\Models\Menu;
use App\Modules\Content\Models\MenuItem;
use Illuminate\Support\Facades\Cache;

/**
 * The links of a menu as the storefront shows them (roadmap S29; owner 2026-11-17): its heading and its active items
 * whose target is live, in order. Cached per location (D15 «menus»); cleared when a menu, an item or a page changes,
 * and kept at most ten minutes so a catalog item that is hidden drops out on its own. A «منوی برندها» item has brands
 * set: the menus open the brands list there (BrandMenu) instead of following the link. A «پیشنهادهای لحظه‌ای» item has
 * deals set: the phone menu shows the live deals' countdown beside it, and every menu leaves it out while no flash deal
 * is live (owner, 2026-12-19); that is checked on each request, outside the cache, so it follows the deals at once.
 */
final readonly class MenuLinks
{
    private const string CACHE_KEY = 'content:menu:v3:';

    public function __construct(private FlashDealProducts $flashDeals) {}

    /**
     * @return array{title: string|null, links: list<array{label: string, href: string, icon: string|null, newTab: bool, brands: bool, deals: bool}>}
     */
    public function for(MenuLocation $location): array
    {
        $menu = Cache::remember(self::CACHE_KEY.$location->value, now()->addMinutes(10), fn (): array => $this->build($location));

        $hasDealsLink = collect($menu['links'])->contains(fn (array $link): bool => $link['deals']);

        if ($hasDealsLink && $this->flashDeals->countdownEnd() === null) {
            $menu['links'] = array_values(array_filter($menu['links'], fn (array $link): bool => ! $link['deals']));
        }

        return $menu;
    }

    public static function forget(): void
    {
        foreach (MenuLocation::cases() as $location) {
            Cache::forget(self::CACHE_KEY.$location->value);
        }
    }

    /**
     * @return array{title: string|null, links: list<array{label: string, href: string, icon: string|null, newTab: bool, brands: bool, deals: bool}>}
     */
    private function build(MenuLocation $location): array
    {
        $menu = Menu::query()
            ->where(Menu::COLUMN_LOCATION, $location)
            ->with(['items' => fn ($query) => $query->where(MenuItem::COLUMN_IS_ACTIVE, true)])
            ->first();

        if (! $menu instanceof Menu) {
            return ['title' => null, 'links' => []];
        }

        $links = [];

        foreach ($menu->getItems() as $item) {
            $href = $item->linkUrl();

            if ($href !== null) {
                $links[] = ['label' => $item->getTitle(), 'href' => $href, 'icon' => $item->getIcon()?->value, 'newTab' => $item->opensInNewTab(), 'brands' => $item->getLinkType() === LinkType::BrandsList, 'deals' => $item->getLinkType() === LinkType::Deals];
            }
        }

        return ['title' => $menu->getTitle(), 'links' => $links];
    }
}
