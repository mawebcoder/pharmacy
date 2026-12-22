<?php

declare(strict_types=1);

namespace App\Modules\Seo\Jobs;

use App\Modules\Seo\Enums\SearchConsoleSnapshotStatus;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Models\TagManagerSnapshot;
use App\Modules\Seo\Queries\TagManagerReport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Throwable;

/**
 * Fills one «به‌روزرسانی از گوگل» of «کانتینر زنده»: reads the Google Tag Manager container (TagManagerReport) and saves
 * it as ready, or saves why it failed, so the page keeps showing the last ready read. Read-only towards GTM.
 */
final class BuildTagManagerSnapshot implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 1;

    public int $timeout = 300;

    public function __construct(public readonly int $snapshotId)
    {
        $this->onQueue('reports');
    }

    public function handle(TagManagerReport $report): void
    {
        $snapshot = TagManagerSnapshot::query()->find($this->snapshotId);

        if ($snapshot === null || $snapshot->getStatus()->isFinished()) {
            return;
        }

        $snapshot->setStatus(SearchConsoleSnapshotStatus::Running)->setStartedAt(now())->save();

        try {
            $data = $report->build();
        } catch (SeoProposalRefused $refused) {
            $this->fail($snapshot, self::reason($refused));

            return;
        }

        $snapshot->setStatus(SearchConsoleSnapshotStatus::Ready)
            ->setContainer((string) $data['container'])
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
        $snapshot = TagManagerSnapshot::query()->find($this->snapshotId);

        if ($snapshot !== null && ! $snapshot->getStatus()->isFinished()) {
            $this->fail($snapshot, 'خواندن کانتینر تگ منیجر با خطای پیش‌بینی‌نشده متوقف شد؛ گزارش خطا ثبت شد.');
        }
    }

    /**
     * Why Tag Manager gave nothing, in Persian for the panel, with Google's own words where it answered.
     */
    public static function reason(SeoProposalRefused $refused): string
    {
        return match ($refused->reason) {
            'phase_not_enabled' => 'تگ منیجر وصل نیست: GTM_ACCOUNT_ID، GTM_CONTAINER_ID یا کلید حساب سرویس روی سرور تنظیم نیست.',
            default => 'تگ منیجر خطا داد: '.$refused->getMessage(),
        };
    }

    private function fail(TagManagerSnapshot $snapshot, string $error): void
    {
        $snapshot->setStatus(SearchConsoleSnapshotStatus::Failed)->setError($error)->setFinishedAt(now())->save();
    }
}
