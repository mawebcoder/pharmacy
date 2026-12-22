<?php

declare(strict_types=1);

namespace App\Modules\Content\Enums;

use App\Modules\Shared\Contracts\HasLabel;
use App\Modules\Shared\Enums\LabelledEnum;

/**
 * The kind of catalog page an article leads to, its hub (owner, 2026-12-15). The hub's page lists the article under
 * «مجلهٔ سلامت».
 */
enum PageHubType: string implements HasLabel
{
    use LabelledEnum;

    case Category = 'category';
    case Subcategory = 'subcategory';
    case Tag = 'tag';

    public function label(): string
    {
        return match ($this) {
            self::Category => 'دسته‌بندی',
            self::Subcategory => 'زیردسته',
            self::Tag => 'برچسب',
        };
    }
}
