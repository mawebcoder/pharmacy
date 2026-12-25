<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Filament\MarketingSkillPage;

/**
 * The latest run of the hutana-sales-growth skill: sales health, where orders are lost, cross-sell pairs, levers, the sales calendar and SMS sequences.
 */
final class MarketingSalesGrowthPage extends MarketingSkillPage
{
    public static function skill(): MarketingSkill
    {
        return MarketingSkill::SalesGrowth;
    }
}
