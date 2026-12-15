<?php

declare(strict_types=1);

namespace App\Modules\Content\Enums;

use App\Modules\Shared\Contracts\HasLabel;
use App\Modules\Shared\Enums\LabelledEnum;

/**
 * What a static page is (owner, 2026-12-15): a plain page («درباره ما», «شرایط استفاده», …) or an article, a buying or
 * comparison guide listed at /guides with its dates, reviewer, hub and products.
 */
enum PageType: string implements HasLabel
{
    use LabelledEnum;

    case Page = 'page';
    case Article = 'article';

    public function label(): string
    {
        return match ($this) {
            self::Page => 'صفحه ساده',
            self::Article => 'مقاله / راهنما',
        };
    }
}
