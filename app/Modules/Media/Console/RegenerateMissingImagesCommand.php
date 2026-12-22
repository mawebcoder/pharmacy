<?php

declare(strict_types=1);

namespace App\Modules\Media\Console;

use App\Modules\Media\Enums\MediaStatus;
use App\Modules\Media\Models\Media;
use Illuminate\Console\Command;
use Spatie\MediaLibrary\Conversions\FileManipulator;

/**
 * Queues the images whose files are missing (owner, 2026-12-23), run by hand on the server or from «فرمان‌ها», never
 * from the deploy scripts: after a preset gains a size or format, or for an image stuck in processing or failed. What
 * is missing is read from each record, without a storage call, so an image that has all its files queues nothing.
 * «media-library:regenerate --only-missing» queued a job for every image on each deploy instead.
 */
final class RegenerateMissingImagesCommand extends Command
{
    protected $signature = 'media:regenerate-missing
        {--ids= : Only these media ids, comma separated}
        {--dry-run : List what would be queued without queuing it}';

    protected $description = 'Queue processing for images that are missing files of their preset, or not ready';

    public function handle(FileManipulator $fileManipulator): int
    {
        $ids = array_values(array_filter(array_map(intval(...), explode(',', (string) $this->option('ids')))));
        $dryRun = (bool) $this->option('dry-run');
        $queued = 0;

        Media::query()
            ->when($ids !== [], fn ($query) => $query->whereKey($ids))
            ->chunkById(100, function ($chunk) use ($fileManipulator, $dryRun, &$queued): void {
                /** @var Media $media */
                foreach ($chunk as $media) {
                    $missing = $media->missingConversionNames();
                    $isReady = $media->getStatus() === MediaStatus::Ready;

                    if ($missing === [] && $isReady) {
                        continue;
                    }

                    $this->line(sprintf('#%d %s %s: %s', $media->getKey(), class_basename((string) $media->getAttribute('model_type')), $media->getAttribute('collection_name'), $isReady ? count($missing).' files missing' : $media->getStatus()->value));
                    $queued++;

                    if (! $dryRun) {
                        // A ready image only gets its missing files; one not ready goes through the whole pipeline again.
                        $fileManipulator->createDerivedFiles($media, $isReady ? $missing : [], onlyMissing: $isReady);
                    }
                }
            });

        $this->components->info($dryRun ? "{$queued} images would be queued." : "{$queued} images queued.");

        return self::SUCCESS;
    }
}
