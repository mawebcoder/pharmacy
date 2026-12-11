<?php

declare(strict_types=1);

namespace App\Modules\Seo\Enums;

use App\Modules\Shared\Contracts\HasLabel;
use App\Modules\Shared\Enums\LabelledEnum;
use App\Modules\Shared\Support\AdminNavigation;
use Filament\Support\Icons\Heroicon;

/**
 * The marketing skills in .claude/skills that save their runs on the server (marketing_save_analysis). Each run is a
 * new MarketingAnalysis tagged with its skill, and each skill has its own page in the marketing panel showing its
 * latest run as stats, charts and tables. The value is the skill's folder name.
 */
enum MarketingSkill: string implements HasLabel
{
    use LabelledEnum;

    case GoogleStackDataGatherer = 'google-stack-data-gatherer';
    case AppDbDataGatherer = 'app-db-data-gatherer';
    case GoogleTrends = 'hutana-google-trends';
    case SearchSeoStrategist = 'search-seo-strategist';
    case AnalyticsAttributionCro = 'analytics-attribution-cro';
    case PaidAcquisitionGrowth = 'paid-acquisition-growth';
    case MerchantCenterShopping = 'merchant-center-shopping';
    case LocalReputationGbp = 'local-reputation-gbp';
    case ProfitUnitEconomics = 'profit-unit-economics';
    case ProductUxCodebaseGrowth = 'product-ux-codebase-growth';
    case LandingPages = 'hutana-landing-pages';
    case AnalyticsEvents = 'hutana-analytics-events';
    case TagManager = 'hutana-tag-manager';
    case MarketingAnalysis = 'hutana-marketing-analysis';

    public function label(): string
    {
        return match ($this) {
            self::GoogleStackDataGatherer => 'داده‌های گوگل',
            self::AppDbDataGatherer => 'داده‌های سایت و پایگاه داده',
            self::GoogleTrends => 'روندهای گوگل',
            self::SearchSeoStrategist => 'راهبرد سئو',
            self::AnalyticsAttributionCro => 'آنالیتیکس و نرخ تبدیل',
            self::PaidAcquisitionGrowth => 'تبلیغات کلیکی و رشد',
            self::MerchantCenterShopping => 'مرچنت سنتر و شاپینگ',
            self::LocalReputationGbp => 'سئوی محلی و اعتبار',
            self::ProfitUnitEconomics => 'سود و اقتصاد واحد',
            self::ProductUxCodebaseGrowth => 'تجربهٔ کاربری و کد',
            self::LandingPages => 'صفحات فرود',
            self::AnalyticsEvents => 'رویدادهای آنالیتیکس',
            self::TagManager => 'کانتینر تگ منیجر',
            self::MarketingAnalysis => 'تحلیل جامع بازاریابی',
        };
    }

    public function icon(): Heroicon
    {
        return match ($this) {
            self::GoogleStackDataGatherer => Heroicon::OutlinedCloudArrowDown,
            self::AppDbDataGatherer => Heroicon::OutlinedCircleStack,
            self::GoogleTrends => Heroicon::OutlinedArrowTrendingUp,
            self::SearchSeoStrategist => Heroicon::OutlinedMagnifyingGlass,
            self::AnalyticsAttributionCro => Heroicon::OutlinedFunnel,
            self::PaidAcquisitionGrowth => Heroicon::OutlinedMegaphone,
            self::MerchantCenterShopping => Heroicon::OutlinedShoppingBag,
            self::LocalReputationGbp => Heroicon::OutlinedMapPin,
            self::ProfitUnitEconomics => Heroicon::OutlinedBanknotes,
            self::ProductUxCodebaseGrowth => Heroicon::OutlinedCodeBracket,
            self::LandingPages => Heroicon::OutlinedWindow,
            self::AnalyticsEvents => Heroicon::OutlinedCursorArrowRays,
            self::TagManager => Heroicon::OutlinedPuzzlePiece,
            self::MarketingAnalysis => Heroicon::OutlinedDocumentChartBar,
        };
    }

    /**
     * The header its page sits under in the marketing sidebar: the Google tool it reads, or the reports and the site.
     */
    public function navigationParent(): string
    {
        return match ($this) {
            self::GoogleStackDataGatherer, self::MarketingAnalysis => AdminNavigation::MARKETING_REPORTS,
            self::AnalyticsAttributionCro, self::AnalyticsEvents => AdminNavigation::MARKETING_ANALYTICS,
            self::GoogleTrends => AdminNavigation::MARKETING_TRENDS,
            self::TagManager => AdminNavigation::MARKETING_TAG_MANAGER,
            self::PaidAcquisitionGrowth => AdminNavigation::MARKETING_ADS,
            self::MerchantCenterShopping => AdminNavigation::MARKETING_MERCHANT,
            self::LocalReputationGbp => AdminNavigation::MARKETING_BUSINESS_PROFILE,
            self::AppDbDataGatherer, self::SearchSeoStrategist, self::ProfitUnitEconomics, self::ProductUxCodebaseGrowth, self::LandingPages => AdminNavigation::MARKETING_SITE,
        };
    }

    /**
     * The panel page's address under /admin.
     */
    public function slug(): string
    {
        return 'marketing/skills/'.$this->value;
    }
}
