<?php

declare(strict_types=1);

namespace App\Modules\Seo\Actions;

use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Enums\SearchConsoleSnapshotStatus;
use App\Modules\Seo\Jobs\BuildTagManagerSnapshot;
use App\Modules\Seo\Models\TagManagerSnapshot;

/**
 * «به‌روزرسانی از گوگل» on «کانتینر زنده» (owner, 2026-12-19): queues a fresh read of the Google Tag Manager container
 * and answers with its snapshot. A second click while one is still queued or running answers with that one; one stuck
 * for longer than STUCK_MINUTES is marked failed and replaced. Also called nightly and by marketing_refresh_google_reports.
 */
final readonly class RequestTagManagerRefresh
{
    public const int STUCK_MINUTES = 10;

    public function __invoke(?AdminUser $requestedBy): TagManagerSnapshot
    {
        $unfinished = TagManagerSnapshot::unfinished();

        if ($unfinished !== null && $unfinished->getCreatedAt()?->gt(now()->subMinutes(self::STUCK_MINUTES))) {
            return $unfinished;
        }

        $unfinished?->setStatus(SearchConsoleSnapshotStatus::Failed)->setError('خواندن کانتینر بیش از '.self::STUCK_MINUTES.' دقیقه طول کشید و کنار گذاشته شد.')->setFinishedAt(now())->save();

        $snapshot = (new TagManagerSnapshot)
            ->setStatus(SearchConsoleSnapshotStatus::Pending)
            ->setRequestedBy($requestedBy?->getKey());
        $snapshot->save();

        BuildTagManagerSnapshot::dispatch($snapshot->getId());

        return $snapshot;
    }
}
