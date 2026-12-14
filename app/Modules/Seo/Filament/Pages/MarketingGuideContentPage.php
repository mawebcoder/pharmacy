<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Filament\MarketingSkillPage;

/**
 * The latest run of the hutana-guide-content skill: the guides Hutana should publish for its informational keywords, each with its question, hub, products and outline.
 */
final class MarketingGuideContentPage extends MarketingSkillPage
{
    public static function skill(): MarketingSkill
    {
        return MarketingSkill::GuideContent;
    }
}
