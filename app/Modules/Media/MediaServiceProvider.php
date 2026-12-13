<?php

declare(strict_types=1);

namespace App\Modules\Media;

use App\Modules\Media\Jobs\MeasureObjectStorage;
use App\Modules\Media\Listeners\PrepareAddedImage;
use App\Modules\Shared\ModuleServiceProvider;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Spatie\MediaLibrary\MediaCollections\Events\MediaHasBeenAddedEvent;

final class MediaServiceProvider extends ModuleServiceProvider
{
    /**
     * Seeing the image disk's size («فضای ذخیره‌سازی»): super admins only (they pass every gate).
     */
    public const string VIEW_OBJECT_STORAGE = 'viewObjectStorage';

    public function boot(): void
    {
        parent::boot();

        Event::listen(MediaHasBeenAddedEvent::class, PrepareAddedImage::class);

        // Admin image upload fields open their saved image full screen (ImageUpload).
        FilamentView::registerRenderHook(PanelsRenderHook::BODY_END, fn (): View => view('media::filament.image-viewer'));

        Gate::define(self::VIEW_OBJECT_STORAGE, fn (): bool => false);

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            // «فضای ذخیره‌سازی» in «محتوا» (owner, 2026-12-13).
            $schedule->job(new MeasureObjectStorage)->hourly()->onOneServer();
        });
    }
}
