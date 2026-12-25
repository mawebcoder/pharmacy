<?php

declare(strict_types=1);

namespace App\Modules\Seo\Enums;

use App\Modules\Shared\Contracts\HasLabel;
use App\Modules\Shared\Enums\LabelledEnum;

/**
 * Who carries out a marketing suggestion (owner, 2026-12-12): the skill in .claude/skills that applies it when the
 * user gives it the suggestion's id. Every new suggestion gets its related skill (owner, 2026-12-17), which explains it
 * and applies it after the user's yes, or guides the admin when no tool can; Manual is kept only for older rows. The
 * value is the skill's folder name.
 */
enum MarketingSuggestionFixer: string implements HasLabel
{
    use LabelledEnum;

    case SeoOptimize = 'hutana-seo-optimize';
    case Tags = 'hutana-tags';
    case SearchSynonyms = 'hutana-search-synonyms';
    case GuideContent = 'hutana-guide-content';
    case ArticleResearcher = 'hutana-article-researcher';
    case AnalyticsEvents = 'hutana-analytics-events';
    case TagManager = 'hutana-tag-manager';
    case ProductUxCodebaseGrowth = 'product-ux-codebase-growth';
    case AnalyticsAttributionCro = 'analytics-attribution-cro';
    case Categories = 'hutana-categories';
    case SearchFilters = 'hutana-search-filters';
    case InternalLinks = 'hutana-internal-links';
    case LandingPages = 'hutana-landing-pages';
    case HomepageLayout = 'hutana-homepage-layout';
    case Sitemap = 'hutana-sitemap';
    case AiVisibility = 'hutana-ai-visibility';
    case Collections = 'hutana-collections';
    case ProductFaq = 'hutana-product-faq';
    case MarketingPsychology = 'hutana-marketing-psychology';
    case SalesGrowth = 'hutana-sales-growth';
    case PricingStrategy = 'hutana-pricing-strategy';
    case EntertainingMarketing = 'hutana-entertaining-marketing';
    case Manual = 'manual';

    /**
     * The skills a suggestion can be saved with or handed to: every case but Manual.
     *
     * @return list<string>
     */
    public static function skillValues(): array
    {
        return array_values(array_map(fn (self $fixer): string => $fixer->value, array_filter(self::cases(), fn (self $fixer): bool => $fixer !== self::Manual)));
    }

    /**
     * Value => label of the skills, for the panel's assign form.
     *
     * @return array<string, string>
     */
    public static function skillOptions(): array
    {
        return array_intersect_key(self::options(), array_flip(self::skillValues()));
    }

    /**
     * Whether the given skill may read this suggestion to fix it: its own fixer, or hutana-guide-content for a guide
     * handed to hutana-article-researcher, since both write the same guide page (owner, 2026-12-24).
     */
    public function canBeFixedBy(self $skill): bool
    {
        return $skill === $this || ($this === self::ArticleResearcher && $skill === self::GuideContent);
    }

    public function label(): string
    {
        return $this === self::Manual ? 'دستی (مدیر مسئول)' : $this->value;
    }

    /**
     * What it does, for the guide and the agent.
     */
    public function scope(): string
    {
        return match ($this) {
            self::SeoOptimize => 'عنوان، توضیح متا، متن صفحه، متن جایگزین عکس، لینک داخلی، و جابه‌جایی محصول‌ها بین زیردسته‌ها.',
            self::Tags => 'برچسب تازه و برچسب زدن محصول‌ها.',
            self::SearchSynonyms => 'مترادف‌های جستجوی سایت.',
            self::GuideContent => 'نوشتن راهنمای آموزشی روی صفحهٔ ثابتی که مدیر ساخته است؛ انتشار با مدیر، پس از بازبینی پزشکی متن.',
            self::ArticleResearcher => 'پژوهش علمی و نوشتن مقالهٔ مستند با منابع تأییدشده برای صفحهٔ یک راهنما؛ متن پس از تأیید شما و تأیید متن ویرایش‌شده ثبت می‌شود.',
            self::AnalyticsEvents => 'رویدادهای Google Analytics در کد سایت و رویدادهای کلیدی GA4.',
            self::TagManager => 'تگ، تریگر و متغیر گوگل تگ منیجر و انتشار کانتینر؛ با راهنمای قدم‌به‌قدم که کاربر در GTM دنبال می‌کند.',
            self::ProductUxCodebaseGrowth => 'تغییرهای کد: سئوی فنی، سرعت، داده‌های ساختاریافته و مسیر خرید، روی شاخهٔ dev.',
            self::AnalyticsAttributionCro => 'تنظیم‌های GA4 به‌جز رویدادهای کلیدی، مثل نگهداری داده، فیلترها و اتصال سرچ کنسول؛ با راهنمای قدم‌به‌قدم.',
            self::Categories => 'دسته و زیردستهٔ تازه، ادغام، غیرفعال کردن یا ترتیب دسته‌ها، منو و بنر آن‌ها؛ با راهنمای قدم‌به‌قدم در پنل.',
            self::SearchFilters => 'فیلترها، ویژگی‌های قابل فیلتر و دادهٔ آن‌ها، و مرتب‌سازی فهرست محصولات.',
            self::InternalLinks => 'ریدایرکت‌ها و لینک‌های بیرون از متن صفحه، مثل منو، فوتر و دادهٔ پنل.',
            self::LandingPages => 'صفحهٔ فرود تازه و تنظیم آن در پنل.',
            self::HomepageLayout => 'ویجت‌های صفحهٔ اصلی و ترتیب آن‌ها در «چیدمان صفحه اصلی».',
            self::Sitemap => 'ثبت نقشهٔ سایت در سرچ کنسول و Bing و غیرفعال کردن صفحه‌های کم‌محتوا.',
            self::AiVisibility => 'تنظیم‌های جستجوی هوش مصنوعی، مثل Bing Webmaster Tools، IndexNow و اطلاعات برند در حساب‌ها.',
            self::Collections => 'کالکشن تازه و محصول‌هایی که به کالکشن اضافه می‌شوند؛ مدیر آن را در پنل می‌سازد.',
            self::ProductFaq => 'پرسش‌های متداول یک محصول؛ مدیر آن‌ها را در «پرسش‌های متداول» همان محصول در پنل اضافه می‌کند.',
            self::MarketingPsychology => 'اعتمادسازی و کارهای بیرون از کد، مثل متن‌های اعتماد که مدیر می‌نویسد، درخواست نظر پس از تحویل و بسته‌بندی؛ با راهنمای قدم‌به‌قدم در پنل.',
            self::SalesGrowth => 'کمپین‌های فروش، پیامک‌هایی که مدیر از پنل می‌فرستد، ترتیب سفارش موجودی و درخواست نظر؛ با راهنمای قدم‌به‌قدم در پنل.',
            self::PricingStrategy => 'قیمت فروش، تخفیف، حراج، عمق پیشنهاد شگفت‌انگیز، کد تخفیف، آستانهٔ ارسال رایگان و قیمت بسته‌ها؛ مدیر آن را در فرم قیمت کالا اعمال می‌کند.',
            self::EntertainingMarketing => 'محتوای سرگرم‌کننده بیرون از کد، مثل ویدیوی کوتاه، پخش زنده، چالش با محتوای خریداران، یادداشت داخل بسته و برنامهٔ نمونه؛ با برنامهٔ محتوا و راهنمای قدم‌به‌قدم.',
            self::Manual => 'فقط پیشنهادهای قدیمی؛ پیشنهاد تازه همیشه مهارت مربوط به خودش را دارد.',
        };
    }
}
