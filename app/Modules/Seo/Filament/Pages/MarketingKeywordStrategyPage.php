<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Filament\MarketingSkillPage;

/**
 * The latest run of the hutana-keyword-strategy skill: the keyword map (each target keyword with its intent, scores, owner page and content) and, in measure mode, how the keywords move in Search Console.
 */
final class MarketingKeywordStrategyPage extends MarketingSkillPage
{
    public static function skill(): MarketingSkill
    {
        return MarketingSkill::KeywordStrategy;
    }
}
