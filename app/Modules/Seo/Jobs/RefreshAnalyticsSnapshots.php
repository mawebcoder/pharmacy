<?php

declare(strict_types=1);

namespace App\Modules\Seo\Jobs;

use App\Modules\Seo\Actions\RequestAnalyticsRefresh;
use App\Modules\Seo\Actions\RequestTagManagerRefresh;
use App\Modules\Seo\Models\AnalyticsSnapshot;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * The GA4 and Tag Manager pages' nightly refresh (owner, 2026-12-19): queues a fresh GA4 fetch for every period length
 * against the period before, and a fresh read of the GTM container, so each page opens on the day's data. The
 * year-over-year comparison stays a manual «به‌روزرسانی از گوگل». About 200 GA4 reports a night, far inside its quota.
 */
final class RefreshAnalyticsSnapshots implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public function handle(RequestAnalyticsRefresh $requestAnalytics, RequestTagManagerRefresh $requestTagManager): void
    {
        foreach (RequestAnalyticsRefresh::DAYS as $days) {
            $requestAnalytics($days, AnalyticsSnapshot::COMPARE_PREVIOUS, null);
        }

        $requestTagManager(null);
    }
}
