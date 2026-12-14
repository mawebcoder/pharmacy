<?php

declare(strict_types=1);

namespace App\Modules\Seo\Enums;

use App\Modules\Shared\Contracts\HasLabel;
use App\Modules\Shared\Enums\LabelledEnum;

/**
 * Who carries out a marketing suggestion (owner, 2026-12-12): the skill in .claude/skills that applies it when the
 * user gives it the suggestion's id, or Manual when no skill can and the assigned admin does it by hand. The value is
 * the skill's folder name.
 */
enum MarketingSuggestionFixer: string implements HasLabel
{
    use LabelledEnum;

    case SeoOptimize = 'hutana-seo-optimize';
    case Tags = 'hutana-tags';
    case SearchSynonyms = 'hutana-search-synonyms';
    case GuideContent = 'hutana-guide-content';
    case AnalyticsEvents = 'hutana-analytics-events';
    case TagManager = 'hutana-tag-manager';
    case ProductUxCodebaseGrowth = 'product-ux-codebase-growth';
    case Manual = 'manual';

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
            self::GuideContent => 'نوشتن راهنمای آموزشی روی صفحهٔ ثابتی که مدیر ساخته است؛ انتشار با مدیر، پس از بازبینی داروساز.',
            self::AnalyticsEvents => 'رویدادهای Google Analytics در کد سایت و رویدادهای کلیدی GA4.',
            self::TagManager => 'تگ، تریگر و متغیر گوگل تگ منیجر و انتشار کانتینر.',
            self::ProductUxCodebaseGrowth => 'تغییرهای کد: سئوی فنی، سرعت، داده‌های ساختاریافته و مسیر خرید، روی شاخهٔ dev.',
            self::Manual => 'کاری که هیچ مهارتی انجام نمی‌دهد، مثل تنظیم Bing یا کالکشن؛ مدیر مسئول آن را در پنل یا حساب گوگل انجام می‌دهد.',
        };
    }
}
