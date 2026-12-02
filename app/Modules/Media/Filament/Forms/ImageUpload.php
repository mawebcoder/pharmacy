<?php

declare(strict_types=1);

namespace App\Modules\Media\Filament\Forms;

use App\Modules\Media\Rules\ImageMatchesPreset;
use App\Modules\Media\Support\ImagePreset;
use App\Modules\Shared\Support\PersianDigits;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Throwable;

/**
 * An admin upload field for one image collection, validated by its preset (roadmap D14.2, D13.10).
 * The Filament media plugin stores the file when the form is saved; processing then runs on the "media" queue.
 * The preview is always the uploaded original itself, on create, edit and view pages alike, so the admin sees exactly
 * what was uploaded, never a generated size (owner, 2026-12-02). It always comes from a
 * signed, expiring link straight to the bucket, not from the CDN (owner, 2026-12-02): the widget fetches the file by XHR,
 * which ArvanCloud's bot protection on the CDN answers with its challenge page. The visibility only picks the preview
 * link; the media library still stores the files with the disk's own (public) visibility. A disk that cannot sign
 * links, such as the local "media" disk, falls back to the plain address.
 * Each saved image has a download button, whose signed link asks the bucket to send the original as an attachment under
 * its uploaded name (a cross-origin link ignores the "download" attribute), and opens full screen when clicked
 * (media::filament.image-viewer, owner 2026-12-02).
 */
final class ImageUpload
{
    public static function make(string $collection, string $preset): SpatieMediaLibraryFileUpload
    {
        $settings = ImagePreset::named($preset);

        return SpatieMediaLibraryFileUpload::make($collection)
            ->collection($collection)
            ->visibility('private')
            // image() turns on the preview; the preset's own types then replace its "image/*".
            ->image()
            ->acceptedFileTypes($settings->mimes)
            ->maxSize($settings->maxKilobytes)
            ->rules([new ImageMatchesPreset($settings)])
            ->imagePreviewHeight('120')
            ->openable()
            ->downloadable()
            ->getDownloadableFileUrlUsing(fn (SpatieMediaLibraryFileUpload $component, string $file): ?string => self::downloadUrl($component, $file))
            // Crop, rotate and flip before saving. A preset with a fixed ratio offers only that crop, so a photo can be
            // cut to fit instead of being refused; SVGs stay vector (the editor would turn them into pixels).
            ->imageEditor()
            ->imageEditorAspectRatioOptions(self::aspectRatios($settings))
            ->editableSvgs(false)
            ->helperText(self::helperText($settings));
    }

    private static function downloadUrl(SpatieMediaLibraryFileUpload $component, string $uuid): ?string
    {
        $record = $component->getRecord();
        $media = $record instanceof HasMedia
            ? $record->getMedia($component->getCollection() ?? 'default')->first(fn (Media $media): bool => strtolower($media->uuid) === strtolower($uuid))
            : null;

        if ($media === null) {
            return null;
        }

        // The Content-Disposition header refuses slashes and percent signs in a file name.
        $fileName = str_replace(['/', '\\', '%'], '-', filled($media->name) ? Str::finish($media->name, '.'.$media->extension) : $media->file_name);

        try {
            return $media->getTemporaryUrl(
                now()->addMinutes((int) config('filament.temporary_file_url_expiry_minutes', 30))->endOfHour(),
                '',
                ['ResponseContentDisposition' => HeaderUtils::makeDisposition('attachment', $fileName, Str::ascii($fileName) ?: $media->file_name)],
            );
        } catch (Throwable) {
            // A disk that cannot sign links (the local "media" disk) is on this site's own address, where "download" works.
            return $media->getUrl();
        }
    }

    /**
     * @return list<string|null>
     */
    private static function aspectRatios(ImagePreset $preset): array
    {
        return $preset->ratio === null ? [null, '1:1'] : ["{$preset->minWidth}:{$preset->minHeight}"];
    }

    private static function helperText(ImagePreset $preset): string
    {
        $size = PersianDigits::toPersian($preset->minWidth).'×'.PersianDigits::toPersian($preset->minHeight);
        $longest = PersianDigits::toPersian(max($preset->minWidth, $preset->minHeight));
        $text = match (true) {
            $preset->padToSquare && $preset->trimBeforePadding => "ضلع بلندتر دست‌کم {$longest} پیکسل، با هر نسبتی؛ حاشیه حذف و تصویر روی زمینه سفید مربع می‌شود.",
            $preset->padToSquare => "ضلع بلندتر دست‌کم {$longest} پیکسل، با هر نسبتی؛ تصویر بدون برش و کشیدگی روی زمینه سفید مربع می‌شود.",
            default => "دست‌کم {$size} پیکسل با همین نسبت ابعاد.",
        };

        return $text.' حداکثر '.PersianDigits::toPersian($preset->maxKilobytes).' کیلوبایت'
            .($preset->acceptsSvg() ? '؛ SVG ترجیح دارد.' : '.');
    }
}
