<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Filament\MarketingSkillPage;

/**
 * The latest run of the hutana-google-trends skill: seasonal demand, wording, rising queries, brands and regions in Iran from Google Trends.
 */
final class MarketingGoogleTrendsPage extends MarketingSkillPage
{
    public static function skill(): MarketingSkill
    {
        return MarketingSkill::GoogleTrends;
    }
}
