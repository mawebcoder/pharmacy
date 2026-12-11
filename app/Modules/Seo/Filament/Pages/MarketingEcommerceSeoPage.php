<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Filament\MarketingSkillPage;

/**
 * The latest run of the hutana-ecommerce-seo skill: product and listing page SEO, product structured data, filters and stock pages.
 */
final class MarketingEcommerceSeoPage extends MarketingSkillPage
{
    public static function skill(): MarketingSkill
    {
        return MarketingSkill::EcommerceSeo;
    }
}
