<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Filament\MarketingSkillPage;

/**
 * The latest run of the profit-unit-economics skill: margins, break-even CPA and ROAS, basket size, repeat value and stock.
 */
final class MarketingProfitUnitEconomicsPage extends MarketingSkillPage
{
    public static function skill(): MarketingSkill
    {
        return MarketingSkill::ProfitUnitEconomics;
    }
}
