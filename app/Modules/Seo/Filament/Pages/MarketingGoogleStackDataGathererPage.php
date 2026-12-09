<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Filament\MarketingSkillPage;

/**
 * The latest run of the google-stack-data-gatherer skill: Search Console today; GA4, Tag Manager, Ads, Business Profile and Merchant Center once connected.
 */
final class MarketingGoogleStackDataGathererPage extends MarketingSkillPage
{
    public static function skill(): MarketingSkill
    {
        return MarketingSkill::GoogleStackDataGatherer;
    }
}
