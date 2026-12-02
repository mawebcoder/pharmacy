<?php

declare(strict_types=1);

namespace App\Modules\Media;

use App\Modules\Media\Listeners\PrepareAddedImage;
use App\Modules\Shared\ModuleServiceProvider;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Event;
use Spatie\MediaLibrary\MediaCollections\Events\MediaHasBeenAddedEvent;

final class MediaServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        Event::listen(MediaHasBeenAddedEvent::class, PrepareAddedImage::class);

        // Admin image upload fields open their saved image full screen (ImageUpload).
        FilamentView::registerRenderHook(PanelsRenderHook::BODY_END, fn (): View => view('media::filament.image-viewer'));
    }
}
