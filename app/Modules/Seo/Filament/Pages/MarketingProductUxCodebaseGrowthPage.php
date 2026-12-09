<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Filament\MarketingSkillPage;

/**
 * The latest run of the product-ux-codebase-growth skill: URL hygiene, rendering, schema, Core Web Vitals and conversion UX in the code.
 */
final class MarketingProductUxCodebaseGrowthPage extends MarketingSkillPage
{
    public static function skill(): MarketingSkill
    {
        return MarketingSkill::ProductUxCodebaseGrowth;
    }
}
