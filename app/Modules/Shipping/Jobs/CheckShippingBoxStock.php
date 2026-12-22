<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Jobs;

use App\Modules\Identity\Actions\NotifySuperAdmins;
use App\Modules\Settings\Queries\StoreSettings;
use App\Modules\Shared\Support\PersianDigits;
use App\Modules\Shipping\Models\ShippingBox;
use App\Modules\Shipping\Queries\BoxStock;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Every morning (owner, 2026-12-22): tells super admins, under the admin panel's bell, which active counted boxes have
 * fewer in stock than «هشدار کمبود کارتن», so they are bought before the packer has to skip them.
 */
final class CheckShippingBoxStock implements ShouldQueue
{
    use Queueable;

    public function handle(BoxStock $stock, StoreSettings $settings, NotifySuperAdmins $notifySuperAdmins): void
    {
        $threshold = $settings->lowBoxStockBelow();
        $low = array_filter($stock->levels(), fn (int $level): bool => $level < $threshold);

        if ($low === []) {
            return;
        }

        $boxes = ShippingBox::query()->active()->whereKey(array_keys($low))->orderBy(ShippingBox::COLUMN_SORT)->get();

        if ($boxes->isEmpty()) {
            return;
        }

        $notifySuperAdmins(Notification::make()
            ->title('موجودی کارتن کم است')
            ->body($boxes->map(fn (ShippingBox $box): string => $box->getName().': '.PersianDigits::toPersian((string) $low[$box->getId()]).' عدد')->implode('، ').'. پیش از تمام شدن، کارتن بخرید و خرید را در «خریدهای کارتن» ثبت کنید.')
            ->icon('heroicon-o-archive-box')
            ->warning()
            ->toDatabase());
    }
}
