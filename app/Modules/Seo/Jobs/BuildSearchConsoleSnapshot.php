<?php

declare(strict_types=1);

namespace App\Modules\Seo\Jobs;

use App\Modules\Seo\Enums\SearchConsoleSnapshotStatus;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Models\SearchConsoleSnapshot;
use App\Modules\Seo\Queries\SearchConsoleReport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Throwable;

/**
 * Fills one «به‌روزرسانی از گوگل» of the marketing panel: asks Google for every dataset (SearchConsoleReport) and saves
 * it as ready, or saves why it failed, so the panel keeps showing the last ready snapshot. On the "reports" queue (the
 * slow-jobs worker): URL Inspection asks Google once per page.
 */
final class BuildSearchConsoleSnapshot implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 1;

    public int $timeout = 1500;

    public function __construct(public readonly int $snapshotId)
    {
        $this->onQueue('reports');
    }

    public function handle(SearchConsoleReport $report): void
    {
        $snapshot = SearchConsoleSnapshot::query()->find($this->snapshotId);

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
        $snapshot = SearchConsoleSnapshot::query()->find($this->snapshotId);

        if ($snapshot !== null && ! $snapshot->getStatus()->isFinished()) {
            $this->fail($snapshot, 'دریافت داده از گوگل با خطای پیش‌بینی‌نشده متوقف شد؛ گزارش خطا ثبت شد.');
        }
    }

    /**
     * Why Google gave nothing, in Persian for the panel, with Google's own words where it answered.
     */
    public static function reason(SeoProposalRefused $refused): string
    {
        return match ($refused->reason) {
            'phase_not_enabled' => 'Search Console وصل نیست: کلید حساب سرویس (GSC_CREDENTIALS) روی سرور تنظیم یا خوانا نیست.',
            'search_console_unreachable' => 'گوگل از سرور در دسترس نبود؛ اگر گوگل نشانی سرور را رد می‌کند، GSC_PROXY را تنظیم کنید.',
            default => 'گوگل خطا داد: '.$refused->getMessage(),
        };
    }

    private function fail(SearchConsoleSnapshot $snapshot, string $error): void
    {
        $snapshot->setStatus(SearchConsoleSnapshotStatus::Failed)->setError($error)->setFinishedAt(now())->save();
    }
}
