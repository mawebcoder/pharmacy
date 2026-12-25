<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Filament\MarketingSkillPage;

/**
 * The latest run of the hutana-pricing-strategy skill: price position against the market, SKU price actions, the discount ladder and near-expiry clearance.
 */
final class MarketingPricingStrategyPage extends MarketingSkillPage
{
    public static function skill(): MarketingSkill
    {
        return MarketingSkill::PricingStrategy;
    }
}
