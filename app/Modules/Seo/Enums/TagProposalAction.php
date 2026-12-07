<?php

declare(strict_types=1);

namespace App\Modules\Seo\Enums;

use App\Modules\Shared\Contracts\HasLabel;
use App\Modules\Shared\Enums\LabelledEnum;

/**
 * What a tag proposal does: create a new tag, optionally with its products, or attach products to an existing one.
 * Nothing is ever detached, renamed or deleted.
 */
enum TagProposalAction: string implements HasLabel
{
    use LabelledEnum;

    case Create = 'create';
    case AttachProducts = 'attach_products';

    public function label(): string
    {
        return match ($this) {
            self::Create => 'برچسب جدید',
            self::AttachProducts => 'افزودن محصول',
        };
    }
}
