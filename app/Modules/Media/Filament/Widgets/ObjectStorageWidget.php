<?php

declare(strict_types=1);

namespace App\Modules\Media\Filament\Widgets;

use App\Modules\Media\MediaServiceProvider;
use App\Modules\Media\Queries\ObjectStorageUsage;
use App\Modules\Shared\Support\JalaliDate;
use App\Modules\Shared\Support\PersianDigits;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;

/**
 * The cards of «فضای ذخیره‌سازی» (ObjectStoragePage, owner 2026-12-13), for super admins: the size and object count of the
 * image disk (the ArvanCloud bucket in production) and its largest folders, measured hourly. The cards open the
 * bucket's page in the ArvanCloud panel when ARVAN_STORAGE_PANEL_URL is set.
 */
final class ObjectStorageWidget extends StatsOverviewWidget
{
    protected static bool $isDiscovered = false;

    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        return auth('admin')->user()?->can(MediaServiceProvider::VIEW_OBJECT_STORAGE) ?? false;
    }

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        $usage = app(ObjectStorageUsage::class)->current();
        $panelUrl = (string) config('filesystems.object_storage_panel_url');
        $panelUrl = $panelUrl === '' ? null : $panelUrl;

        if ($usage === null) {
            return [Stat::make('حجم فایل‌ها', 'در حال اندازه‌گیری')
                ->description('چند دقیقه دیگر صفحه را تازه کنید.')
                ->icon(Heroicon::OutlinedCircleStack)
                ->url($panelUrl, shouldOpenInNewTab: true)
                ->color('gray')];
        }

        $place = $usage['is_object_storage'] ? 'فضای ابری آروان' : 'دیسک '.$usage['disk'];
        $checkedAt = ($usage['failed'] ? 'آخرین اندازه‌گیری ناموفق بود؛ ' : 'به‌روز شده ').JalaliDate::display(Carbon::parse($usage['checked_at']), 'H:i');
        $folders = array_slice($usage['folders'], 0, 3);

        return [
            Stat::make('حجم فایل‌ها', $this->size($usage['bytes']))
                ->description($place.'. '.$checkedAt)
                ->descriptionIcon($usage['failed'] ? Heroicon::ExclamationTriangle : null)
                ->icon(Heroicon::OutlinedCircleStack)
                ->url($panelUrl, shouldOpenInNewTab: true)
                ->color($usage['failed'] ? 'warning' : 'info'),
            Stat::make('تعداد فایل‌ها', PersianDigits::toPersian(number_format($usage['objects'])))
                ->description('اصل تصویرها و اندازه‌های ساخته‌شده از آن‌ها')
                ->icon(Heroicon::OutlinedPhoto)
                ->url($panelUrl, shouldOpenInNewTab: true)
                ->color('gray'),
            Stat::make('بزرگ‌ترین پوشه‌ها', $folders === [] ? '—' : $this->size($folders[0]['bytes']))
                ->description($folders === [] ? 'فایلی نیست.' : implode('، ', array_map(
                    fn (array $folder): string => $folder['name'].': '.$this->size($folder['bytes']),
                    $folders,
                )))
                ->icon(Heroicon::OutlinedFolder)
                ->url($panelUrl, shouldOpenInNewTab: true)
                ->color('gray'),
        ];
    }

    private function size(int $bytes): string
    {
        return PersianDigits::toPersian(Number::fileSize($bytes, maxPrecision: 1));
    }
}
