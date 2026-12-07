<?php

declare(strict_types=1);

namespace App\Modules\Seo\Enums;

use App\Modules\Shared\Contracts\HasLabel;
use App\Modules\Shared\Enums\LabelledEnum;

/**
 * What a search synonym proposal does: add a group (or new synonyms to the group with the same term), or remove a
 * whole group.
 */
enum SynonymProposalAction: string implements HasLabel
{
    use LabelledEnum;

    case Add = 'add';
    case Remove = 'remove';

    public function label(): string
    {
        return match ($this) {
            self::Add => 'افزودن',
            self::Remove => 'حذف',
        };
    }
}
