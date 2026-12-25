<?php

declare(strict_types=1);

namespace App\Modules\Media\Jobs;

use App\Modules\Media\Queries\ObjectStorageUsage;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Every hour, on «اندازه‌گیری دوباره», and when «فضای ذخیره‌سازی» has no measurement yet (owner, 2026-12-13): lists
 * the image disk and keeps its size and object count for that page.
 */
final class MeasureObjectStorage implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 600;

    public int $tries = 1;

    public function __construct()
    {
        $this->onQueue('maintenance');
    }

    public function handle(ObjectStorageUsage $usage): void
    {
        $usage->measure();
    }
}
