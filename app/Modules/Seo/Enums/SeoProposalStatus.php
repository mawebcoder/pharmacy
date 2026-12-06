<?php

declare(strict_types=1);

namespace App\Modules\Seo\Enums;

use App\Modules\Shared\Contracts\HasLabel;
use App\Modules\Shared\Enums\LabelledEnum;

/**
 * Where a proposed SEO change stands: waiting for an admin, rejected, applied to the site, or stale (the live value
 * changed after it was proposed, so it was not applied).
 */
enum SeoProposalStatus: string implements HasLabel
{
    use LabelledEnum;

    case Pending = 'pending';
    case Rejected = 'rejected';
    case Applied = 'applied';
    case Stale = 'stale';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'در انتظار بررسی',
            self::Rejected => 'ردشده',
            self::Applied => 'اعمال‌شده',
            self::Stale => 'کهنه',
        };
    }
}
