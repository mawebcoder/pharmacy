<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Filament\MarketingSkillPage;

/**
 * The latest run of the analytics-attribution-cro skill: tracking health, funnels, segments and conversion experiments.
 */
final class MarketingAnalyticsAttributionCroPage extends MarketingSkillPage
{
    public static function skill(): MarketingSkill
    {
        return MarketingSkill::AnalyticsAttributionCro;
    }
}
