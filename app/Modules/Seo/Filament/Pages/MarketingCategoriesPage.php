<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Filament\MarketingSkillPage;

/**
 * The latest run of the hutana-categories skill: the category tree, misplaced products, the query each category page owns and the categories to add, merge, rename or reorder.
 */
final class MarketingCategoriesPage extends MarketingSkillPage
{
    public static function skill(): MarketingSkill
    {
        return MarketingSkill::Categories;
    }
}
