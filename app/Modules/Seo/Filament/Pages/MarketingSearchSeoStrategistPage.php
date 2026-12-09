<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Filament\MarketingSkillPage;

/**
 * The latest run of the search-seo-strategist skill: technical SEO, keywords, landing-page types, main keyword per page and YMYL trust.
 */
final class MarketingSearchSeoStrategistPage extends MarketingSkillPage
{
    public static function skill(): MarketingSkill
    {
        return MarketingSkill::SearchSeoStrategist;
    }
}
