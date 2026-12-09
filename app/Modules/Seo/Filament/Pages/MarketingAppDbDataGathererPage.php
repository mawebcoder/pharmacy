<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Filament\MarketingSkillPage;

/**
 * The latest run of the app-db-data-gatherer skill: routes, rendering, tracking hooks, catalog, prices, stock and orders, read-only.
 */
final class MarketingAppDbDataGathererPage extends MarketingSkillPage
{
    public static function skill(): MarketingSkill
    {
        return MarketingSkill::AppDbDataGatherer;
    }
}
