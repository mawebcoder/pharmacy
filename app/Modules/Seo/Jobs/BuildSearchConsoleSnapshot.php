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
 * it, or saves why it failed, so the panel keeps showing the last ready snapshot. On the "reports" queue (the slow-jobs
 * worker). URL Inspection asks Google once per page, so it is left to InspectSearchConsolePages, a page batch at a time,
 * which marks the snapshot ready (owner, 2026-12-23: one 11-minute job held up every deploy and Horizon restart).
 */
final class BuildSearchConsoleSnapshot implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public const string UNEXPECTED_FAILURE = 'دریافت داده از گوگل با خطای پیش‌بینی‌نشده متوقف شد؛ گزارش خطا ثبت شد.';

    public int $tries = 1;

    public int $timeout = 300;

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
            self::markFailed($snapshot, self::reason($refused));

            return;
        }

        $snapshot->setProperty((string) $data['property'])->setData($data)->setError(null);

        if ($data['inspection_paths'] === []) {
            $snapshot->setStatus(SearchConsoleSnapshotStatus::Ready)->setFinishedAt(now())->save();

            return;
        }

        $snapshot->save();
        InspectSearchConsolePages::dispatch($snapshot->getId());
    }

    /**
     * An unexpected error (a timeout, a bug) still leaves the snapshot failed rather than queued forever.
     */
    public function failed(?Throwable $exception): void
    {
        $snapshot = SearchConsoleSnapshot::query()->find($this->snapshotId);

        if ($snapshot !== null && ! $snapshot->getStatus()->isFinished()) {
            self::markFailed($snapshot, self::UNEXPECTED_FAILURE);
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

    public static function markFailed(SearchConsoleSnapshot $snapshot, string $error): void
    {
        $snapshot->setStatus(SearchConsoleSnapshotStatus::Failed)->setError($error)->setFinishedAt(now())->save();
    }
}
