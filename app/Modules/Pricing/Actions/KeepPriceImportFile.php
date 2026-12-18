<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Actions;

use App\Modules\Pricing\Filament\Imports\PriceImporter;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Keeps every uploaded price file for the record (owner, 2026-12-18): when Filament saves a price import, the CSV it
 * read from Livewire's temporary upload is copied to the price imports disk (config filesystems.price_imports_disk:
 * the default disk, the object storage in production), private, and the import's file_path points there. A copy that
 * fails is reported and the import goes on with the temporary path.
 */
final class KeepPriceImportFile
{
    public const string DIRECTORY = 'price-imports';

    public static function disk(): string
    {
        return (string) (config('filesystems.price_imports_disk') ?: config('filesystems.default'));
    }

    public function __invoke(Import $import): void
    {
        if ($import->importer !== PriceImporter::class || ! is_file($import->file_path)) {
            return;
        }

        $path = self::DIRECTORY.'/'.now()->format('Y/m').'/'.Str::uuid7()->toString().'.csv';
        $source = fopen($import->file_path, 'rb');

        if ($source === false) {
            return;
        }

        try {
            Storage::disk(self::disk())->writeStream($path, $source, ['visibility' => 'private']);
            $import->file_path = $path;
        } catch (Throwable $exception) {
            report($exception);
        } finally {
            fclose($source);
        }
    }
}
