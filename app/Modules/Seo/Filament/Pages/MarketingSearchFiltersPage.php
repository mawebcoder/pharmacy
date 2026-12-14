<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Filament\MarketingSkillPage;

/**
 * The latest run of the hutana-search-filters skill: the product lists' filters and sort, filter use, zero-result searches, filtered URLs' index rules and the filter combinations worth a landing page.
 */
final class MarketingSearchFiltersPage extends MarketingSkillPage
{
    public static function skill(): MarketingSkill
    {
        return MarketingSkill::SearchFilters;
    }
}
