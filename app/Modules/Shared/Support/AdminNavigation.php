<?php

declare(strict_types=1);

namespace App\Modules\Shared\Support;

use Filament\Navigation\NavigationItem;
use Filament\Support\Icons\Heroicon;

/**
 * The sub-groups of the admin sidebar (owner, 2026-12-10): inside each group, related pages sit under a header that has
 * no page of its own and always shows its pages. A page joins a header with
 * `protected static ?string $navigationParentItem = AdminNavigation::…;`. A header shows only while one of its pages
 * is visible to the admin; pages without a header stay at the top of their group. Marketing is grouped by Google tool.
 */
final class AdminNavigation
{
    public const string CATALOG_PRODUCTS = 'محصول و ویژگی';

    public const string CATALOG_TAXONOMY = 'دسته‌بندی و برند';

    public const string CATALOG_MERCHANDISING = 'برچسب و کالکشن';

    public const string PRICING_SUPPLY = 'تأمین‌کننده و قیمت';

    public const string SALES_ORDERS = 'سفارش و مرجوعی';

    public const string SALES_PURCHASING = 'تأمین سفارش';

    public const string SALES_PROMOTIONS = 'تخفیف و کوپن';

    public const string SHIPPING_SETUP = 'تنظیمات ارسال';

    public const string CONTENT_HOME = 'صفحهٔ اصلی و بنر';

    public const string CONTENT_PAGES = 'صفحه، منو و پرسش';

    public const string CONTENT_SEARCH = 'جستجوی سایت';

    public const string MARKETING_REPORTS = 'جمع‌بندی و پیشنهادها';

    public const string MARKETING_SEARCH_CONSOLE = 'سرچ کنسول';

    public const string MARKETING_ANALYTICS = 'گوگل آنالیتیکس';

    public const string MARKETING_TAG_MANAGER = 'گوگل تگ منیجر';

    public const string MARKETING_TRENDS = 'گوگل ترندز';

    public const string MARKETING_ADS = 'گوگل ادز';

    public const string MARKETING_MERCHANT = 'مرچنت سنتر';

    public const string MARKETING_BUSINESS_PROFILE = 'گوگل بیزینس پروفایل';

    public const string MARKETING_SITE = 'سئو، سایت و سود';

    public const string SYSTEM_STORE = 'پیکربندی فروشگاه';

    public const string SYSTEM_ACCESS = 'مدیران و دسترسی';

    public const string SYSTEM_LOGS = 'گزارش‌های سیستم';

    public const string SYSTEM_SEO = 'سئو و جستجو';

    /**
     * The headers, in sidebar order within each group.
     *
     * @return list<NavigationItem>
     */
    public static function headers(): array
    {
        $header = fn (string $label, string $group, Heroicon $icon, int $sort): NavigationItem => NavigationItem::make($label)
            ->group($group)
            ->icon($icon)
            ->sort($sort);

        return [
            $header(self::CATALOG_PRODUCTS, 'کاتالوگ', Heroicon::OutlinedCube, 1),
            $header(self::CATALOG_TAXONOMY, 'کاتالوگ', Heroicon::OutlinedRectangleStack, 2),
            $header(self::CATALOG_MERCHANDISING, 'کاتالوگ', Heroicon::OutlinedTag, 3),
            $header(self::PRICING_SUPPLY, 'قیمت‌گذاری', Heroicon::OutlinedTruck, 1),
            $header(self::SALES_ORDERS, 'فروش', Heroicon::OutlinedShoppingBag, 1),
            $header(self::SALES_PURCHASING, 'فروش', Heroicon::OutlinedClipboardDocumentList, 2),
            $header(self::SALES_PROMOTIONS, 'فروش', Heroicon::OutlinedReceiptPercent, 3),
            $header(self::SHIPPING_SETUP, 'ارسال', Heroicon::OutlinedMapPin, 1),
            $header(self::CONTENT_HOME, 'محتوا', Heroicon::OutlinedHome, 1),
            $header(self::CONTENT_PAGES, 'محتوا', Heroicon::OutlinedDocumentText, 2),
            $header(self::CONTENT_SEARCH, 'محتوا', Heroicon::OutlinedMagnifyingGlass, 3),
            $header(self::MARKETING_REPORTS, 'بازاریابی', Heroicon::OutlinedDocumentChartBar, 1),
            $header(self::MARKETING_SEARCH_CONSOLE, 'بازاریابی', Heroicon::OutlinedMagnifyingGlassCircle, 2),
            $header(self::MARKETING_ANALYTICS, 'بازاریابی', Heroicon::OutlinedChartBar, 3),
            $header(self::MARKETING_TAG_MANAGER, 'بازاریابی', Heroicon::OutlinedPuzzlePiece, 4),
            $header(self::MARKETING_TRENDS, 'بازاریابی', Heroicon::OutlinedArrowTrendingUp, 5),
            $header(self::MARKETING_ADS, 'بازاریابی', Heroicon::OutlinedMegaphone, 6),
            $header(self::MARKETING_MERCHANT, 'بازاریابی', Heroicon::OutlinedShoppingCart, 7),
            $header(self::MARKETING_BUSINESS_PROFILE, 'بازاریابی', Heroicon::OutlinedMapPin, 8),
            $header(self::MARKETING_SITE, 'بازاریابی', Heroicon::OutlinedCodeBracketSquare, 9),
            $header(self::SYSTEM_STORE, 'سیستم', Heroicon::OutlinedBuildingStorefront, 1),
            $header(self::SYSTEM_ACCESS, 'سیستم', Heroicon::OutlinedUserGroup, 2),
            $header(self::SYSTEM_LOGS, 'سیستم', Heroicon::OutlinedClipboardDocumentCheck, 3),
            $header(self::SYSTEM_SEO, 'سیستم', Heroicon::OutlinedGlobeAlt, 4),
        ];
    }
}
