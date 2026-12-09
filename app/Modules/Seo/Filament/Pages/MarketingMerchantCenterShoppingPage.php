<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Filament\MarketingSkillPage;

/**
 * The latest run of the merchant-center-shopping skill: feed health, disapprovals, titles, attributes and margin labels.
 */
final class MarketingMerchantCenterShoppingPage extends MarketingSkillPage
{
    public static function skill(): MarketingSkill
    {
        return MarketingSkill::MerchantCenterShopping;
    }
}
