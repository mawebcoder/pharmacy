<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Filament\MarketingSkillPage;

/**
 * The latest run of the hutana-ai-visibility skill: how AI assistants answer about what Hutana sells, AI crawler visits and what agents can read.
 */
final class MarketingAiVisibilityPage extends MarketingSkillPage
{
    public static function skill(): MarketingSkill
    {
        return MarketingSkill::AiVisibility;
    }
}
