<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Filament\MarketingSkillPage;

/**
 * The latest run of the hutana-tag-manager skill: the site's container snippet and dataLayer pushes, the GTM container audit and the target container to build.
 */
final class MarketingTagManagerPage extends MarketingSkillPage
{
    public static function skill(): MarketingSkill
    {
        return MarketingSkill::TagManager;
    }
}
