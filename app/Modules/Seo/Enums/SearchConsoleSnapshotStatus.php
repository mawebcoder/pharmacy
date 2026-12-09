<?php

declare(strict_types=1);

namespace App\Modules\Seo\Enums;

use App\Modules\Shared\Contracts\HasLabel;
use App\Modules\Shared\Enums\LabelledEnum;

/**
 * Where a «به‌روزرسانی از گوگل» stands: queued, fetching from Google, ready to show, or failed (the error says why).
 */
enum SearchConsoleSnapshotStatus: string implements HasLabel
{
    use LabelledEnum;

    case Pending = 'pending';
    case Running = 'running';
    case Ready = 'ready';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'در صف',
            self::Running => 'در حال دریافت از گوگل',
            self::Ready => 'آماده',
            self::Failed => 'ناموفق',
        };
    }

    public function isFinished(): bool
    {
        return $this === self::Ready || $this === self::Failed;
    }
}
