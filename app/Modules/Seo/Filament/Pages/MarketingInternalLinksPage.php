<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Filament\MarketingSkillPage;

/**
 * The latest run of the hutana-internal-links skill: the internal link graph, orphan and deep pages, broken or redirected links, and the links to add.
 */
final class MarketingInternalLinksPage extends MarketingSkillPage
{
    public static function skill(): MarketingSkill
    {
        return MarketingSkill::InternalLinks;
    }
}
