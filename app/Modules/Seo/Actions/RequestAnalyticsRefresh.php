<?php

declare(strict_types=1);

namespace App\Modules\Seo\Actions;

use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Enums\SearchConsoleSnapshotStatus;
use App\Modules\Seo\Jobs\BuildAnalyticsSnapshot;
use App\Modules\Seo\Mcp\Support\SearchConsolePeriod;
use App\Modules\Seo\Models\AnalyticsSnapshot;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * «به‌روزرسانی از گوگل» on the GA4 pages of the marketing panel (owner, 2026-12-19): queues a fresh fetch of Google
 * Analytics 4 for the last `days` days (ending yesterday) against the chosen comparison, and answers with its snapshot.
 * A second click while one is still queued or running for the same choice answers with that one; one stuck for longer
 * than STUCK_MINUTES is marked failed and replaced. Also called by the nightly refresh and by the MCP tool
 * marketing_refresh_google_reports, so every marketing skill run refreshes the pages.
 */
final readonly class RequestAnalyticsRefresh
{
    /** The period lengths the GA4 pages offer, in days. */
    public const array DAYS = [7, 28, 90, 180, 365];

    public const int STUCK_MINUTES = 20;

    public function __invoke(int $days, string $compareTo, ?AdminUser $requestedBy): AnalyticsSnapshot
    {
        if (! in_array($days, self::DAYS, true) || ! in_array($compareTo, [AnalyticsSnapshot::COMPARE_PREVIOUS, AnalyticsSnapshot::COMPARE_YEAR], true)) {
            throw new InvalidArgumentException("Unsupported Google Analytics period: {$days} days against {$compareTo}.");
        }

        $unfinished = AnalyticsSnapshot::unfinished($days, $compareTo);

        if ($unfinished !== null && $unfinished->getCreatedAt()?->gt(now()->subMinutes(self::STUCK_MINUTES))) {
            return $unfinished;
        }

        $unfinished?->setStatus(SearchConsoleSnapshotStatus::Failed)->setError('دریافت بیش از '.self::STUCK_MINUTES.' دقیقه طول کشید و کنار گذاشته شد.')->setFinishedAt(now())->save();

        $period = SearchConsolePeriod::lastDays($days, CarbonImmutable::yesterday()->toDateString());
        $baseline = $compareTo === AnalyticsSnapshot::COMPARE_YEAR ? $period->yearBefore() : $period->previous();

        $snapshot = (new AnalyticsSnapshot)
            ->setStatus(SearchConsoleSnapshotStatus::Pending)
            ->setDays($days)
            ->setCompareTo($compareTo)
            ->setPeriods($period, $baseline)
            ->setRequestedBy($requestedBy?->getKey());
        $snapshot->save();

        BuildAnalyticsSnapshot::dispatch($snapshot->getId());

        return $snapshot;
    }
}
