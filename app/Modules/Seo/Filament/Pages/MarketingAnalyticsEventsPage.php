<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Filament\MarketingSkillPage;

/**
 * The latest run of the hutana-analytics-events skill: the GA4 events the site sends and the ones suggested, staged and approved.
 */
final class MarketingAnalyticsEventsPage extends MarketingSkillPage
{
    public static function skill(): MarketingSkill
    {
        return MarketingSkill::AnalyticsEvents;
    }
}
