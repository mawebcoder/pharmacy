<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Filament\MarketingSkillPage;

/**
 * The latest run of the local-reputation-gbp skill: Business Profile listing, reviews, local posts and NAP and schema alignment.
 */
final class MarketingLocalReputationGbpPage extends MarketingSkillPage
{
    public static function skill(): MarketingSkill
    {
        return MarketingSkill::LocalReputationGbp;
    }
}
