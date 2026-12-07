<?php

declare(strict_types=1);

namespace App\Modules\Seo\Enums;

use App\Modules\Shared\Contracts\HasLabel;
use App\Modules\Shared\Enums\LabelledEnum;

/**
 * What a collection proposal does: create a new collection with its products, or add products to the end of an
 * existing one. Nothing is ever removed or deleted.
 */
enum CollectionProposalAction: string implements HasLabel
{
    use LabelledEnum;

    case Create = 'create';
    case AddProducts = 'add_products';

    public function label(): string
    {
        return match ($this) {
            self::Create => 'کالکشن جدید',
            self::AddProducts => 'افزودن محصول',
        };
    }
}
