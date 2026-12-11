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
    case EcommerceSeo = 'hutana-ecommerce-seo';
    case AiVisibility = 'hutana-ai-visibility';
    case AnalyticsAttributionCro = 'analytics-attribution-cro';
    case LocalReputationGbp = 'local-reputation-gbp';
    case ProfitUnitEconomics = 'profit-unit-economics';
    case PageSpeed = 'hutana-page-speed';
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
            self::EcommerceSeo => 'سئوی فروشگاهی',
            self::AiVisibility => 'دیده‌شدن در هوش مصنوعی',
            self::AnalyticsAttributionCro => 'آنالیتیکس و نرخ تبدیل',
            self::LocalReputationGbp => 'سئوی محلی و اعتبار',
            self::ProfitUnitEconomics => 'سود و اقتصاد واحد',
            self::PageSpeed => 'سرعت سایت',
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
            self::EcommerceSeo => Heroicon::OutlinedShoppingBag,
            self::AiVisibility => Heroicon::OutlinedSparkles,
            self::AnalyticsAttributionCro => Heroicon::OutlinedFunnel,
            self::LocalReputationGbp => Heroicon::OutlinedMapPin,
            self::ProfitUnitEconomics => Heroicon::OutlinedBanknotes,
            self::PageSpeed => Heroicon::OutlinedBolt,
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
            self::AiVisibility => AdminNavigation::MARKETING_AI,
            self::LocalReputationGbp => AdminNavigation::MARKETING_BUSINESS_PROFILE,
            self::AppDbDataGatherer, self::SearchSeoStrategist, self::EcommerceSeo, self::ProfitUnitEconomics, self::PageSpeed, self::ProductUxCodebaseGrowth, self::LandingPages => AdminNavigation::MARKETING_SITE,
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
