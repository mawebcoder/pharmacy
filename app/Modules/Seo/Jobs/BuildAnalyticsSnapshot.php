<?php

declare(strict_types=1);

namespace App\Modules\Seo\Jobs;

use App\Modules\Seo\Enums\SearchConsoleSnapshotStatus;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Models\AnalyticsSnapshot;
use App\Modules\Seo\Queries\AnalyticsReport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Throwable;

/**
 * Fills one «به‌روزرسانی از گوگل» of the GA4 pages: asks Google Analytics 4 for every report (AnalyticsReport) and
 * saves it as ready, or saves why it failed, so the pages keep showing the last ready snapshot. On the "reports" queue
 * (the slow-jobs worker): about forty reports per refresh.
 */
final class BuildAnalyticsSnapshot implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 1;

    public int $timeout = 900;

    public function __construct(public readonly int $snapshotId)
    {
        $this->onQueue('reports');
    }

    public function handle(AnalyticsReport $report): void
    {
        $snapshot = AnalyticsSnapshot::query()->find($this->snapshotId);

        if ($snapshot === null || $snapshot->getStatus()->isFinished()) {
            return;
        }

        $snapshot->setStatus(SearchConsoleSnapshotStatus::Running)->setStartedAt(now())->save();

        try {
            $data = $report->build($snapshot->getPeriod(), $snapshot->getBaseline());
        } catch (SeoProposalRefused $refused) {
            $this->fail($snapshot, self::reason($refused));

            return;
        }

        $snapshot->setStatus(SearchConsoleSnapshotStatus::Ready)
            ->setProperty((string) $data['property'])
            ->setData($data)
            ->setError(null)
            ->setFinishedAt(now())
            ->save();
    }

    /**
     * An unexpected error (a timeout, a bug) still leaves the snapshot failed rather than queued forever.
     */
    public function failed(?Throwable $exception): void
    {
        $snapshot = AnalyticsSnapshot::query()->find($this->snapshotId);

        if ($snapshot !== null && ! $snapshot->getStatus()->isFinished()) {
            $this->fail($snapshot, 'دریافت داده از گوگل آنالیتیکس با خطای پیش‌بینی‌نشده متوقف شد؛ گزارش خطا ثبت شد.');
        }
    }

    /**
     * Why GA4 gave nothing, in Persian for the panel, with Google's own words where it answered.
     */
    public static function reason(SeoProposalRefused $refused): string
    {
        return match ($refused->reason) {
            'phase_not_enabled' => 'گوگل آنالیتیکس وصل نیست: GA4_PROPERTY_ID یا کلید حساب سرویس (GA4_CREDENTIALS یا GSC_CREDENTIALS) روی سرور تنظیم نیست.',
            'google_analytics_unreachable' => 'گوگل از سرور در دسترس نبود؛ اگر گوگل نشانی سرور را رد می‌کند، GA4_PROXY را تنظیم کنید.',
            default => 'گوگل آنالیتیکس خطا داد: '.$refused->getMessage(),
        };
    }

    private function fail(AnalyticsSnapshot $snapshot, string $error): void
    {
        $snapshot->setStatus(SearchConsoleSnapshotStatus::Failed)->setError($error)->setFinishedAt(now())->save();
    }
}
