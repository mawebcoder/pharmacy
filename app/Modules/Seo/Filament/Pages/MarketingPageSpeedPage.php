<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Filament\MarketingSkillPage;

/**
 * The latest run of the hutana-page-speed skill: real users' Core Web Vitals, their weekly trend and Lighthouse causes per page type.
 */
final class MarketingPageSpeedPage extends MarketingSkillPage
{
    public static function skill(): MarketingSkill
    {
        return MarketingSkill::PageSpeed;
    }
}
