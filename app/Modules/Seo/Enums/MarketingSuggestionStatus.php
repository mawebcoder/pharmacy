<?php

declare(strict_types=1);

namespace App\Modules\Seo\Enums;

use App\Modules\Shared\Contracts\HasLabel;
use App\Modules\Shared\Enums\LabelledEnum;

/**
 * Where a marketing suggestion stands. Only bookkeeping: no status changes the site; an admin makes the change itself
 * in the panel and then marks the suggestion applied. Proposed → approved or dismissed; approved → applied or
 * dismissed; applied and dismissed are final.
 */
enum MarketingSuggestionStatus: string implements HasLabel
{
    use LabelledEnum;

    case Proposed = 'proposed';
    case Approved = 'approved';
    case Applied = 'applied';
    case Dismissed = 'dismissed';
    case Stale = 'stale';

    public function label(): string
    {
        return match ($this) {
            self::Proposed => 'پیشنهادشده',
            self::Approved => 'تأییدشده',
            self::Applied => 'اجراشده',
            self::Dismissed => 'کنارگذاشته',
            self::Stale => 'کهنه',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Proposed => 'warning',
            self::Approved => 'info',
            self::Applied => 'success',
            self::Dismissed, self::Stale => 'gray',
        };
    }

    public function canBecome(self $next): bool
    {
        return in_array($next, $this->next(), true);
    }

    /**
     * @return list<self>
     */
    public function next(): array
    {
        return match ($this) {
            self::Proposed => [self::Approved, self::Dismissed],
            self::Approved => [self::Applied, self::Dismissed],
            self::Applied, self::Dismissed, self::Stale => [],
        };
    }

    /**
     * Approving and marking applied are the owner's decisions: through the MCP server only after the user's yes in chat.
     */
    public function needsConfirmation(): bool
    {
        return in_array($this, [self::Approved, self::Applied], true);
    }
}
