<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Filament\MarketingSkillPage;

/**
 * The latest run of the hutana-entertaining-marketing skill: trending and tested entertaining formats from same-scope stores, each with its evidence level, psychology and path to the cart.
 */
final class MarketingEntertainingMarketingPage extends MarketingSkillPage
{
    public static function skill(): MarketingSkill
    {
        return MarketingSkill::EntertainingMarketing;
    }
}
