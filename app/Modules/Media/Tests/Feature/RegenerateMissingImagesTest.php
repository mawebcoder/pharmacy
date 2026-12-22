<?php

declare(strict_types=1);

use App\Modules\Catalog\Models\Brand;
use App\Modules\Media\Actions\AttachImage;
use App\Modules\Media\Enums\MediaStatus;
use App\Modules\Media\Jobs\ProcessImage;
use App\Modules\Media\Models\Media;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake(originalsDisk());
    Storage::fake(variantsDisk());
});

function brandLogo(): Media
{
    Queue::fake();

    return app(AttachImage::class)(Brand::factory()->create(), Brand::IMAGE_LOGO, testImage(800, 800));
}

/**
 * The image and the only-missing flag a queued job carries (both protected on medialibrary's job).
 *
 * @return array{0: Media, 1: bool}
 */
function queuedImage(ProcessImage $job): array
{
    return (fn (): array => [$this->media, $this->onlyMissing])->call($job);
}

function markReady(Media $media, int $leaveMissing = 0): Media
{
    $names = $media->missingConversionNames();

    foreach (array_slice($names, $leaveMissing) as $name) {
        $media->markAsConversionGenerated($name);
    }

    $media->setStatus(MediaStatus::Ready)->save();

    return $media;
}

it('queues nothing for an image that has all its files', function (): void {
    markReady(brandLogo());
    Queue::fake();

    $this->artisan('media:regenerate-missing')->expectsOutputToContain('0 images queued.')->assertSuccessful();

    Queue::assertNothingPushed();
});

it('queues an image that is missing files, and one stuck in processing', function (): void {
    $partial = markReady(brandLogo(), leaveMissing: 1);
    $stuck = brandLogo();
    Queue::fake();

    $this->artisan('media:regenerate-missing')->expectsOutputToContain('2 images queued.')->assertSuccessful();

    Queue::assertPushedOn('media', ProcessImage::class, fn (ProcessImage $job): bool => queuedImage($job)[0]->is($partial) && queuedImage($job)[1]);
    Queue::assertPushedOn('media', ProcessImage::class, fn (ProcessImage $job): bool => queuedImage($job)[0]->is($stuck) && ! queuedImage($job)[1]);
});

it('lists without queuing on a dry run, and takes only the given ids', function (): void {
    $first = brandLogo();
    brandLogo();
    Queue::fake();

    $this->artisan('media:regenerate-missing', ['--ids' => (string) $first->getKey(), '--dry-run' => true])
        ->expectsOutputToContain('1 images would be queued.')
        ->assertSuccessful();

    Queue::assertNothingPushed();
});
