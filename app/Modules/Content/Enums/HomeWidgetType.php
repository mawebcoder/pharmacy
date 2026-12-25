<?php

declare(strict_types=1);

namespace App\Modules\Content\Enums;

use App\Modules\Shared\Contracts\HasLabel;
use App\Modules\Shared\Enums\LabelledEnum;

/**
 * Kinds of home page widget (roadmap D3.6, S14). Each shows at most 6 items. S28 adds flash deals (bundles follow in
 * S28b). A single banner is one banner, without the slider's arrows (owner, 2026-11-30). «بازدیدهای اخیر» shows the
 * products this browser viewed last, only to a visitor who viewed some (owner, 2026-12-26).
 */
enum HomeWidgetType: string implements HasLabel
{
    use LabelledEnum;

    case Slider = 'slider';
    case Banner = 'banner';
    case Collection = 'collection';
    case Brands = 'brands';
    case Categories = 'categories';
    case Tags = 'tags';
    case Trust = 'trust';
    case FlashDeal = 'flash_deal';
    case RecentlyViewed = 'recently_viewed';

    public const int MAX_ITEMS = 6;

    public function label(): string
    {
        return match ($this) {
            self::Slider => 'اسلایدر بنر',
            self::Banner => 'بنر تکی',
            self::Collection => 'ردیف محصولات یک کالکشن',
            self::Brands => 'برندها',
            self::Categories => 'دسته‌بندی‌ها',
            self::Tags => 'برچسب‌ها (نیازها و مواد مغذی)',
            self::Trust => 'اعتماد (مجوزها، داروساز، ارسال، مرجوعی)',
            self::FlashDeal => 'پیشنهاد لحظه‌ای (با شمارش معکوس)',
            self::RecentlyViewed => 'بازدیدهای اخیر (فقط برای بازدیدکننده‌ای که محصولی دیده)',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Slider => 'heroicon-o-photo',
            self::Banner => 'heroicon-o-rectangle-group',
            self::Collection => 'heroicon-o-rectangle-stack',
            self::Brands => 'heroicon-o-tag',
            self::Categories => 'heroicon-o-squares-2x2',
            self::Tags => 'heroicon-o-hashtag',
            self::Trust => 'heroicon-o-shield-check',
            self::FlashDeal => 'heroicon-o-bolt',
            self::RecentlyViewed => 'heroicon-o-clock',
        };
    }

    /**
     * Whether the widget shows banners placed in it (BannerPlace::HomeWidget).
     */
    public function hasBanners(): bool
    {
        return $this === self::Slider || $this === self::Banner;
    }

    /**
     * Whether the widget waits by itself until the visitor scrolls near it (the browser holds what it shows), so the
     * home page never defers it behind a placeholder.
     */
    public function loadsOnScroll(): bool
    {
        return $this === self::RecentlyViewed;
    }

    /**
     * The settings key holding the widget's chosen item ids, in order.
     */
    public function itemsKey(): ?string
    {
        return match ($this) {
            self::Brands => 'brand_ids',
            self::Categories => 'category_ids',
            self::Tags => 'tag_ids',
            default => null,
        };
    }
}
