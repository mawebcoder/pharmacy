<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Filament\MarketingSkillPage;

/**
 * The latest run of the hutana-homepage-layout skill: which home page widgets to show, in what order, with their headings and items.
 */
final class MarketingHomepageLayoutPage extends MarketingSkillPage
{
    public static function skill(): MarketingSkill
    {
        return MarketingSkill::HomepageLayout;
    }
}
