<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Filament\MarketingSkillPage;

/**
 * The latest run of the hutana-sitemap skill: what sitemap.xml lists, what it misses or should drop, how Google reads and indexes each section, and the changes to make.
 */
final class MarketingSitemapPage extends MarketingSkillPage
{
    public static function skill(): MarketingSkill
    {
        return MarketingSkill::Sitemap;
    }
}
