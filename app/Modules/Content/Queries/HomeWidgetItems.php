<?php

declare(strict_types=1);

namespace App\Modules\Content\Queries;

use App\Modules\Catalog\Queries\CollectionProducts;
use App\Modules\Catalog\Queries\FlashDealProducts;
use App\Modules\Catalog\Queries\HomeItems;
use App\Modules\Content\Enums\BannerPlace;
use App\Modules\Content\Enums\HomeWidgetType;
use App\Modules\Content\Models\HomeWidget;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * What each home widget shows now (roadmap D3.6, S14). A widget is shown only with at least one item (owner,
 * 2026-11-07): a slider needs a visible banner, a collection rail an in-stock product of a visible collection, and
 * brands, categories and tags an active item, a flash deal row a live deal (S28). The trust block has no items and is
 * always shown; so has «بازدیدهای اخیر», whose products the browser sends (catalog RecentlyViewed).
 */
final readonly class HomeWidgetItems
{
    public function __construct(
        private PlaceBanners $placeBanners,
        private HomeItems $homeItems,
        private CollectionProducts $collectionProducts,
        private FlashDealProducts $flashDeals,
    ) {}

    /**
     * The live widgets that have something to show, in the admin's order, each with its items (null for trust).
     *
     * @return list<array{widget: HomeWidget, items: Collection<int, Model>|null}>
     */
    public function shown(): array
    {
        $shown = [];

        foreach (HomeWidget::query()->live()->get() as $widget) {
            $items = $this->for($widget);

            if (! $items instanceof Collection || $items->isNotEmpty()) {
                $shown[] = ['widget' => $widget, 'items' => $items];
            }
        }

        return $shown;
    }

    /**
     * At most 6 items in order, or null for a widget without items (trust, recently viewed).
     *
     * @return Collection<int, Model>|null
     */
    public function for(HomeWidget $widget): ?Collection
    {
        /** @var Collection<int, Model>|null $items */
        $items = match ($widget->getType()) {
            HomeWidgetType::Slider => $this->placeBanners->for(BannerPlace::HomeWidget, $widget->getId()),
            HomeWidgetType::Banner => $this->placeBanners->for(BannerPlace::HomeWidget, $widget->getId())->take(1)->values(),
            HomeWidgetType::Collection => $widget->getCollectionId() === null ? new Collection : $this->collectionProducts->forCollection($widget->getCollectionId()),
            HomeWidgetType::Brands => $this->homeItems->brands($widget->getItemIds()),
            HomeWidgetType::Categories => $this->homeItems->categories($widget->getItemIds()),
            HomeWidgetType::Tags => $this->homeItems->tags($widget->getItemIds()),
            HomeWidgetType::Trust, HomeWidgetType::RecentlyViewed => null,
            HomeWidgetType::FlashDeal => $this->flashDeals->live(HomeWidgetType::MAX_ITEMS),
        };

        return $items;
    }

    /**
     * The collection rails of the home page by collection id, for the admin: each collection's rail that is shown
     * now, else a live one that has nothing to show, else the first one by order, with why it is hidden (null when
     * shown). A collection without a rail is left out.
     *
     * @return array<int, array{widget: HomeWidget, hidden_reason: ?string}>
     */
    public function collectionRails(): array
    {
        $rails = [];
        $rank = fn (array $rail): int => match (true) {
            $rail['hidden_reason'] === null => 0,
            $rail['widget']->isLive() => 1,
            default => 2,
        };
        $widgets = HomeWidget::query()
            ->where(HomeWidget::COLUMN_TYPE, HomeWidgetType::Collection)
            ->orderBy(HomeWidget::COLUMN_SORT)
            ->orderBy(HomeWidget::COLUMN_ID)
            ->get();

        foreach ($widgets as $widget) {
            $collectionId = $widget->getCollectionId();

            if ($collectionId === null) {
                continue;
            }

            $rail = ['widget' => $widget, 'hidden_reason' => $this->hiddenReason($widget)];

            if (! isset($rails[$collectionId]) || $rank($rail) < $rank($rails[$collectionId])) {
                $rails[$collectionId] = $rail;
            }
        }

        return $rails;
    }

    /**
     * Why a widget is not on the home page now, in Persian for the admin, or null when it is shown.
     */
    public function hiddenReason(HomeWidget $widget): ?string
    {
        if (! $widget->isLive()) {
            return $widget->isActive() ? 'خارج از زمان‌بندی' : 'غیرفعال';
        }

        $items = $this->for($widget);

        if (! $items instanceof Collection || $items->isNotEmpty()) {
            return null;
        }

        return match ($widget->getType()) {
            HomeWidgetType::Slider, HomeWidgetType::Banner => 'هیچ بنر فعالی ندارد',
            HomeWidgetType::Collection => $widget->getCollectionId() !== null && $this->homeItems->collection($widget->getCollectionId())?->getId() !== null
                ? 'کالکشن محصول موجودی ندارد'
                : 'کالکشن فعال نیست',
            HomeWidgetType::FlashDeal => 'پیشنهاد لحظه‌ای در حال اجرایی نیست',
            default => 'هیچ‌کدام از موارد انتخاب‌شده فعال نیست',
        };
    }
}
