<?php

declare(strict_types=1);

namespace App\Modules\Seo\Enums;

use App\Modules\Shared\Contracts\HasLabel;
use App\Modules\Shared\Enums\LabelledEnum;

/**
 * What a Google Tag Manager change proposal creates in the workspace (hutana-tag-manager, owner 2026-12-11). Applied in
 * this order, so a tag's triggers and a trigger's variables exist before it.
 */
enum GtmChangeKind: string implements HasLabel
{
    use LabelledEnum;

    case BuiltInVariable = 'built_in_variable';
    case Variable = 'variable';
    case Trigger = 'trigger';
    case Tag = 'tag';

    public function label(): string
    {
        return match ($this) {
            self::BuiltInVariable => 'متغیر داخلی',
            self::Variable => 'متغیر',
            self::Trigger => 'تریگر',
            self::Tag => 'تگ',
        };
    }

    /**
     * Its place when a batch is applied: built-in variables, variables, triggers, then tags.
     */
    public function applyOrder(): int
    {
        return match ($this) {
            self::BuiltInVariable => 1,
            self::Variable => 2,
            self::Trigger => 3,
            self::Tag => 4,
        };
    }
}
