<?php

declare(strict_types=1);

namespace App\Modules\Media\Queries;

use App\Modules\Media\Jobs\MeasureObjectStorage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use League\Flysystem\FileAttributes;
use League\Flysystem\FilesystemException;

/**
 * «فضای ذخیره‌سازی» in «محتوا» (owner, 2026-12-13): how much the image disk (FILESYSTEM_DISK, the
 * ArvanCloud bucket in production) holds, in all and per top folder. Listing the bucket is slow, so MeasureObjectStorage
 * measures it hourly and the page reads what it kept.
 */
final readonly class ObjectStorageUsage
{
    public const string CACHE_KEY = 'media:object-storage-usage';

    private const string MEASURING_KEY = 'media:object-storage-measuring';

    /**
     * The last measurement, or null before the first one (a measurement is then queued).
     *
     * @return array{disk: string, is_object_storage: bool, bytes: int, objects: int, folders: list<array{name: string, bytes: int, objects: int}>, failed: bool, checked_at: string}|null
     */
    public function current(): ?array
    {
        /** @var array{disk: string, is_object_storage: bool, bytes: int, objects: int, folders: list<array{name: string, bytes: int, objects: int}>, failed: bool, checked_at: string}|null $usage */
        $usage = Cache::get(self::CACHE_KEY);

        if ($usage === null && Cache::add(self::MEASURING_KEY, true, now()->addMinutes(10))) {
            MeasureObjectStorage::dispatch();
        }

        return $usage;
    }

    /**
     * Lists every object on the disk and keeps the totals. A disk that does not answer keeps the last totals, marked failed.
     *
     * @return array{disk: string, is_object_storage: bool, bytes: int, objects: int, folders: list<array{name: string, bytes: int, objects: int}>, failed: bool, checked_at: string}
     */
    public function measure(): array
    {
        $disk = (string) config('media-library.disk_name');
        $folders = [];

        try {
            foreach (Storage::disk($disk)->getDriver()->listContents('', true) as $item) {
                if (! $item instanceof FileAttributes) {
                    continue;
                }

                $name = str_contains($item->path(), '/') ? Str::before($item->path(), '/') : '/';
                $folders[$name] ??= ['name' => $name, 'bytes' => 0, 'objects' => 0];
                $folders[$name]['bytes'] += (int) $item->fileSize();
                $folders[$name]['objects']++;
            }
        } catch (FilesystemException) {
            /** @var array{disk: string, is_object_storage: bool, bytes: int, objects: int, folders: list<array{name: string, bytes: int, objects: int}>, failed: bool, checked_at: string} $last */
            $last = Cache::get(self::CACHE_KEY) ?? $this->empty($disk);
            $usage = [...$last, 'failed' => true, 'checked_at' => now()->toIso8601String()];
            Cache::forever(self::CACHE_KEY, $usage);
            Cache::forget(self::MEASURING_KEY);

            return $usage;
        }

        $folders = array_values($folders);
        usort($folders, fn (array $a, array $b): int => $b['bytes'] <=> $a['bytes']);

        $usage = [
            ...$this->empty($disk),
            'bytes' => array_sum(array_column($folders, 'bytes')),
            'objects' => array_sum(array_column($folders, 'objects')),
            'folders' => $folders,
        ];

        Cache::forever(self::CACHE_KEY, $usage);
        Cache::forget(self::MEASURING_KEY);

        return $usage;
    }

    /**
     * @return array{disk: string, is_object_storage: bool, bytes: int, objects: int, folders: list<array{name: string, bytes: int, objects: int}>, failed: bool, checked_at: string}
     */
    private function empty(string $disk): array
    {
        return [
            'disk' => $disk,
            'is_object_storage' => config("filesystems.disks.{$disk}.driver") === 's3',
            'bytes' => 0,
            'objects' => 0,
            'folders' => [],
            'failed' => false,
            'checked_at' => now()->toIso8601String(),
        ];
    }
}
