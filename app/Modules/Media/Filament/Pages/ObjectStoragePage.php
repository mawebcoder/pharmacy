<?php

declare(strict_types=1);

namespace App\Modules\Media\Filament\Pages;

use App\Modules\Media\Filament\Widgets\ObjectStorageWidget;
use App\Modules\Media\Jobs\MeasureObjectStorage;
use App\Modules\Media\MediaServiceProvider;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * «فضای ذخیره‌سازی» in «محتوا» (owner, 2026-12-13), for super admins: the size, object count and largest folders of the
 * image disk (the ArvanCloud bucket in production), measured hourly or on «اندازه‌گیری دوباره».
 */
final class ObjectStoragePage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCircleStack;

    protected static string|UnitEnum|null $navigationGroup = 'محتوا';

    protected static ?int $navigationSort = 90;

    protected static ?string $navigationLabel = 'فضای ذخیره‌سازی';

    protected static ?string $title = 'فضای ذخیره‌سازی';

    protected static ?string $slug = 'object-storage';

    public static function canAccess(): bool
    {
        return auth('admin')->user()?->can(MediaServiceProvider::VIEW_OBJECT_STORAGE) ?? false;
    }

    protected function getHeaderWidgets(): array
    {
        return [ObjectStorageWidget::class];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('measure')
                ->label('اندازه‌گیری دوباره')
                ->icon(Heroicon::OutlinedArrowPath)
                ->action(function (): void {
                    MeasureObjectStorage::dispatch();

                    Notification::make()
                        ->title('اندازه‌گیری در صف است؛ چند دقیقه دیگر صفحه را تازه کنید.')
                        ->success()
                        ->send();
                }),
        ];
    }
}
