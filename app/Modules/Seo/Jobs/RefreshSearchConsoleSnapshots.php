<?php

declare(strict_types=1);

namespace App\Modules\Seo\Jobs;

use App\Modules\Seo\Actions\RequestSearchConsoleRefresh;
use App\Modules\Seo\Models\SearchConsoleSnapshot;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * The marketing panel's nightly refresh (owner, 2026-12-09; at 04:00 Tehran time since 2026-12-23, when deploys are
 * unlikely): queues a fresh Search Console fetch for every period length against the period before, so each page opens
 * on the day's data. The year-over-year comparison stays a manual «به‌روزرسانی از گوگل». About 100 URL inspections a
 * night, well within Google's 2,000 a day: the five snapshots share each page's answer (SearchConsoleReport::inspect).
 */
final class RefreshSearchConsoleSnapshots implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public function handle(RequestSearchConsoleRefresh $requestRefresh): void
    {
        foreach (RequestSearchConsoleRefresh::DAYS as $days) {
            $requestRefresh($days, SearchConsoleSnapshot::COMPARE_PREVIOUS, null);
        }
    }
}
