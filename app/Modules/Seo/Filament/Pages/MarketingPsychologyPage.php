<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Filament\MarketingSkillPage;

/**
 * The latest run of the hutana-marketing-psychology skill: the shopper journey's trust, choice and motivation, with the behavioural principle and exact wording for each change.
 */
final class MarketingPsychologyPage extends MarketingSkillPage
{
    public static function skill(): MarketingSkill
    {
        return MarketingSkill::MarketingPsychology;
    }
}
