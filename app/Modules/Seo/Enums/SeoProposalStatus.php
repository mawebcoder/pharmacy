<?php

declare(strict_types=1);

namespace App\Modules\Seo\Enums;

use App\Modules\Shared\Contracts\HasLabel;
use App\Modules\Shared\Enums\LabelledEnum;

/**
 * Where a staged change (SEO field, synonym group, tag or category move) stands: waiting for an admin, rejected,
 * applied to the site, or stale (the live value changed after it was proposed, so it was not applied). Since the merge
 * into marketing_suggestions (owner, 2026-12-29) the stored values are the marketing statuses (proposed, dismissed,
 * applied, stale); the MCP tools keep their own words (pending, rejected, applied, stale) through apiName and fromApi.
 */
enum SeoProposalStatus: string implements HasLabel
{
    use LabelledEnum;

    case Pending = 'proposed';
    case Rejected = 'dismissed';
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

    /**
     * The word the MCP tools use for this status.
     */
    public function apiName(): string
    {
        return match ($this) {
            self::Pending => 'pending',
            self::Rejected => 'rejected',
            self::Applied => 'applied',
            self::Stale => 'stale',
        };
    }

    public static function fromApi(string $name): self
    {
        foreach (self::cases() as $case) {
            if ($case->apiName() === $name) {
                return $case;
            }
        }

        return self::from($name);
    }

    /**
     * @return list<string>
     */
    public static function apiNames(): array
    {
        return array_map(fn (self $status): string => $status->apiName(), self::cases());
    }
}
