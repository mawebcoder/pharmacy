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
 * URL Inspection for a snapshot BuildSearchConsoleSnapshot saved, BATCH pages per job (owner, 2026-12-23): each job
 * takes about a minute, so a deploy or a Horizon restart never waits long for it, and other jobs on the "reports" and
 * "media" worker run in between. Each job queues the next until every page is inspected, then marks the snapshot ready.
 */
final class InspectSearchConsolePages implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    /** Pages per job: Google answers one inspection in about six seconds. */
    public const int BATCH = 10;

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

        $data = $snapshot->getData();
        /** @var list<string> $paths */
        $paths = $data['inspection_paths'] ?? [];
        /** @var list<array<string, mixed>> $inspected */
        $inspected = $data['inspections'] ?? [];

        try {
            $inspected = [...$inspected, ...$report->inspect(array_slice($paths, count($inspected), self::BATCH))];
        } catch (SeoProposalRefused $refused) {
            BuildSearchConsoleSnapshot::markFailed($snapshot, BuildSearchConsoleSnapshot::reason($refused));

            return;
        }

        $data['inspections'] = $inspected;

        if (count($inspected) < count($paths)) {
            $snapshot->setData($data)->save();
            self::dispatch($snapshot->getId());

            return;
        }

        unset($data['inspection_paths']);
        $snapshot->setData($data)->setStatus(SearchConsoleSnapshotStatus::Ready)->setFinishedAt(now())->save();
    }

    /**
     * An unexpected error (a timeout, a bug) still leaves the snapshot failed rather than running forever.
     */
    public function failed(?Throwable $exception): void
    {
        $snapshot = SearchConsoleSnapshot::query()->find($this->snapshotId);

        if ($snapshot !== null && ! $snapshot->getStatus()->isFinished()) {
            BuildSearchConsoleSnapshot::markFailed($snapshot, BuildSearchConsoleSnapshot::UNEXPECTED_FAILURE);
        }
    }
}
