<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Enums;

use App\Modules\Shared\Contracts\HasLabel;
use App\Modules\Shared\Enums\LabelledEnum;

/**
 * A collection's SEO lifecycle (collection SEO strategy, owner 2026-12-08). An evergreen collection («دائمی») is
 * indexed and hidden like any page outside its schedule. A seasonal one («فصلی») keeps its address all year: outside
 * its schedule the page stays up with an off-season note, so the ranking it earned carries to the next season. A
 * temporary one («موقت»: a campaign or a pick of the week) is never indexed and, once it ends, sends visitors on with
 * a permanent redirect instead of a 404.
 */
enum CollectionKind: string implements HasLabel
{
    use LabelledEnum;

    case Evergreen = 'evergreen';
    case Seasonal = 'seasonal';
    case Temporary = 'temporary';

    public function label(): string
    {
        return match ($this) {
            self::Evergreen => 'دائمی',
            self::Seasonal => 'فصلی',
            self::Temporary => 'موقت',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Evergreen => 'success',
            self::Seasonal => 'info',
            self::Temporary => 'gray',
        };
    }
}
