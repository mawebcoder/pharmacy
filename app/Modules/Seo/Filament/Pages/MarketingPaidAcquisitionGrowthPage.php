<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Filament\MarketingSkillPage;

/**
 * The latest run of the paid-acquisition-growth skill: campaigns, search terms, policy, CPA and ROAS against break-even.
 */
final class MarketingPaidAcquisitionGrowthPage extends MarketingSkillPage
{
    public static function skill(): MarketingSkill
    {
        return MarketingSkill::PaidAcquisitionGrowth;
    }
}
