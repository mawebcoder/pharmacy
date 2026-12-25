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
    case ProfitUnitEconomics = 'profit-unit-economics';
    case PageSpeed = 'hutana-page-speed';
    case ProductUxCodebaseGrowth = 'product-ux-codebase-growth';
    case Categories = 'hutana-categories';
    case InternalLinks = 'hutana-internal-links';
    case SearchFilters = 'hutana-search-filters';
    case LandingPages = 'hutana-landing-pages';
    case KeywordStrategy = 'hutana-keyword-strategy';
    case GuideContent = 'hutana-guide-content';
    case HomepageLayout = 'hutana-homepage-layout';
    case Sitemap = 'hutana-sitemap';
    case AnalyticsEvents = 'hutana-analytics-events';
    case TagManager = 'hutana-tag-manager';
    case MarketingPsychology = 'hutana-marketing-psychology';
    case SalesGrowth = 'hutana-sales-growth';
    case PricingStrategy = 'hutana-pricing-strategy';
    case EntertainingMarketing = 'hutana-entertaining-marketing';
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
            self::ProfitUnitEconomics => 'سود و اقتصاد واحد',
            self::PageSpeed => 'سرعت سایت',
            self::ProductUxCodebaseGrowth => 'تجربهٔ کاربری و کد',
            self::Categories => 'مدیریت دسته‌بندی',
            self::InternalLinks => 'لینک‌سازی داخلی',
            self::SearchFilters => 'فیلترهای جستجو',
            self::LandingPages => 'صفحات فرود',
            self::KeywordStrategy => 'راهبرد کلمات کلیدی',
            self::GuideContent => 'راهنماهای آموزشی',
            self::HomepageLayout => 'صفحهٔ اصلی',
            self::Sitemap => 'نقشهٔ سایت',
            self::AnalyticsEvents => 'رویدادهای آنالیتیکس',
            self::TagManager => 'کانتینر تگ منیجر',
            self::MarketingPsychology => 'روان‌شناسی بازاریابی',
            self::SalesGrowth => 'فروش و افزایش سفارش',
            self::PricingStrategy => 'راهبرد قیمت‌گذاری',
            self::EntertainingMarketing => 'بازاریابی سرگرم‌کننده',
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
            self::ProfitUnitEconomics => Heroicon::OutlinedBanknotes,
            self::PageSpeed => Heroicon::OutlinedBolt,
            self::ProductUxCodebaseGrowth => Heroicon::OutlinedCodeBracket,
            self::Categories => Heroicon::OutlinedSquares2x2,
            self::InternalLinks => Heroicon::OutlinedLink,
            self::SearchFilters => Heroicon::OutlinedFunnel,
            self::LandingPages => Heroicon::OutlinedWindow,
            self::KeywordStrategy => Heroicon::OutlinedKey,
            self::GuideContent => Heroicon::OutlinedBookOpen,
            self::HomepageLayout => Heroicon::OutlinedHome,
            self::Sitemap => Heroicon::OutlinedMap,
            self::AnalyticsEvents => Heroicon::OutlinedCursorArrowRays,
            self::TagManager => Heroicon::OutlinedPuzzlePiece,
            self::MarketingPsychology => Heroicon::OutlinedLightBulb,
            self::SalesGrowth => Heroicon::OutlinedShoppingCart,
            self::PricingStrategy => Heroicon::OutlinedReceiptPercent,
            self::EntertainingMarketing => Heroicon::OutlinedSparkles,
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
            self::InternalLinks => AdminNavigation::MARKETING_INTERNAL_LINKS,
            self::GuideContent => AdminNavigation::MARKETING_CONTENT,
            self::AppDbDataGatherer, self::SearchSeoStrategist, self::EcommerceSeo, self::ProfitUnitEconomics, self::PageSpeed, self::ProductUxCodebaseGrowth, self::Categories, self::SearchFilters, self::LandingPages, self::KeywordStrategy, self::HomepageLayout, self::Sitemap, self::MarketingPsychology, self::SalesGrowth, self::PricingStrategy, self::EntertainingMarketing => AdminNavigation::MARKETING_SITE,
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
