<?php

declare(strict_types=1);

namespace App\Modules\Seo\Actions;

use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Enums\SearchConsoleSnapshotStatus;
use App\Modules\Seo\Jobs\BuildSearchConsoleSnapshot;
use App\Modules\Seo\Mcp\Support\SearchConsolePeriod;
use App\Modules\Seo\Models\SearchConsoleSnapshot;
use InvalidArgumentException;

/**
 * «به‌روزرسانی از گوگل» in the marketing panel: queues a fresh fetch of Search Console for the last `days` days (ending
 * three days ago) against the chosen comparison, and answers with its snapshot. A second click while one is still
 * queued or running for the same choice answers with that one instead of asking Google twice; one stuck for longer than
 * STUCK_MINUTES is marked failed and replaced.
 */
final readonly class RequestSearchConsoleRefresh
{
    /** The period lengths the panel offers, in days (16 months is as far back as Google keeps data). */
    public const array DAYS = [7, 28, 90, 180, 480];

    public const int STUCK_MINUTES = 30;

    public function __invoke(int $days, string $compareTo, ?AdminUser $requestedBy): SearchConsoleSnapshot
    {
        if (! in_array($days, self::DAYS, true) || ! in_array($compareTo, [SearchConsoleSnapshot::COMPARE_PREVIOUS, SearchConsoleSnapshot::COMPARE_YEAR], true)) {
            throw new InvalidArgumentException("Unsupported Search Console period: {$days} days against {$compareTo}.");
        }

        $unfinished = SearchConsoleSnapshot::unfinished($days, $compareTo);

        if ($unfinished !== null && $unfinished->getCreatedAt()?->gt(now()->subMinutes(self::STUCK_MINUTES))) {
            return $unfinished;
        }

        $unfinished?->setStatus(SearchConsoleSnapshotStatus::Failed)->setError('دریافت بیش از '.self::STUCK_MINUTES.' دقیقه طول کشید و کنار گذاشته شد.')->setFinishedAt(now())->save();

        $period = SearchConsolePeriod::lastDays($days);
        $baseline = $compareTo === SearchConsoleSnapshot::COMPARE_YEAR ? $period->yearBefore() : $period->previous();

        $snapshot = (new SearchConsoleSnapshot)
            ->setStatus(SearchConsoleSnapshotStatus::Pending)
            ->setDays($days)
            ->setCompareTo($compareTo)
            ->setPeriods($period, $baseline)
            ->setRequestedBy($requestedBy?->getKey());
        $snapshot->save();

        BuildSearchConsoleSnapshot::dispatch($snapshot->getId());

        return $snapshot;
    }
}
