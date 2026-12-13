<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Filament\Widgets;

use App\Modules\Shared\Support\JalaliDate;
use App\Modules\Shared\Support\PersianDigits;
use App\Modules\Shared\Support\Toman;
use App\Modules\Shipping\Enums\TipaxParcelStage;
use App\Modules\Shipping\Enums\TipaxShipmentKind;
use App\Modules\Shipping\Queries\TipaxDashboard;
use App\Modules\Shipping\ShippingServiceProvider;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

/**
 * «تیپاکس» on the admin dashboard (owner, 2026-12-12), for staff who see orders: boxes on the way, waiting for pickup,
 * stuck, sent back, returns coming in, parcels Tipax is ready to collect and registrations that failed this week.
 * Super admins also see the wallet (red below TIPAX_LOW_WALLET_BELOW, linked to the charge page when set), the
 * balance, and what the boxes out cost at Tipax against what customers paid for shipping.
 */
final class TipaxStatsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected ?string $pollingInterval = null;

    protected ?string $heading = 'تیپاکس';

    public static function canView(): bool
    {
        return auth('admin')->user()?->can('ViewAny:Order') ?? false;
    }

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        $dashboard = app(TipaxDashboard::class);
        $parcels = $dashboard->parcels();
        $service = $dashboard->service();
        $checkedAt = 'به‌روز شده '.JalaliDate::display(Carbon::parse($parcels['checked_at']), 'H:i');
        $stages = array_count_values(array_map(fn (array $parcel): string => (string) $parcel['stage'], $parcels['parcels']));
        $returns = count(array_filter($parcels['parcels'], fn (array $parcel): bool => $parcel['kind'] === TipaxShipmentKind::Return->value));
        $stuck = count(array_filter($parcels['parcels'], fn (array $parcel): bool => $parcel['is_stuck']));

        $stats = [
            $this->count('در راه', $stages[TipaxParcelStage::PickedUp->value] ?? 0, $parcels['tracked'] ? $checkedAt : 'تیپاکس پاسخ نداد؛ '.$checkedAt, Heroicon::OutlinedTruck, 'info'),
            $this->count('در انتظار جمع‌آوری', $stages[TipaxParcelStage::AwaitingPickup->value] ?? 0, 'ثبت شده، هنوز به تیپاکس تحویل نشده', Heroicon::OutlinedArchiveBox, 'warning'),
            $this->count('گیرکرده', $stuck, 'بیش از '.PersianDigits::toPersian((int) config('shipping.tipax.dashboard.stuck_pickup_days')).' روز در انتظار جمع‌آوری یا '.PersianDigits::toPersian((int) config('shipping.tipax.dashboard.stuck_transit_days')).' روز در راه', Heroicon::OutlinedClock, 'danger'),
            $this->count('عودت به فرستنده', $stages[TipaxParcelStage::SentBack->value] ?? 0, 'بسته‌هایی که تیپاکس برگشت زده است', Heroicon::OutlinedArrowUturnLeft, 'danger'),
            $this->count('مرجوعی در راه انبار', $returns, 'جمع‌آوری از مشتری', Heroicon::OutlinedArrowPathRoundedSquare, 'info'),
            $service['ready_for_pickup'] === null
                ? Stat::make('آماده جمع‌آوری تیپاکس', 'نامشخص')->description('تیپاکس پاسخ نداد.')->icon(Heroicon::OutlinedHandRaised)->color('warning')
                : $this->count('آماده جمع‌آوری تیپاکس', $service['ready_for_pickup'], 'در فهرست جمع‌آوری پیک تیپاکس', Heroicon::OutlinedHandRaised, 'info'),
            $this->count('ثبت ناموفق (۷ روز)', $parcels['failed_registrations'], 'سفارش‌هایی که تیپاکس ثبت نکرد', Heroicon::OutlinedExclamationTriangle, 'danger'),
        ];

        if (auth('admin')->user()?->can(ShippingServiceProvider::VIEW_TIPAX_ACCOUNT) ?? false) {
            $account = $dashboard->account();
            $stats[] = $this->wallet($account['wallet']);
            $stats[] = $this->amount('مانده حساب تیپاکس', $account['remain'], 'از حساب تیپاکس');
            $stats[] = $this->cost($account['out_cost'], $account['out_charged']);
        }

        return $stats;
    }

    private function count(string $label, int $count, string $description, Heroicon $icon, string $color): Stat
    {
        return Stat::make($label, PersianDigits::toPersian($count))
            ->description($description)
            ->icon($icon)
            ->color($count > 0 ? $color : 'gray');
    }

    private function amount(string $label, ?int $rial, string $description): Stat
    {
        return Stat::make($label, $rial === null ? 'نامشخص' : Toman::format($rial))
            ->description($rial === null ? 'تیپاکس پاسخ نداد.' : $description)
            ->icon(Heroicon::OutlinedWallet)
            ->color($rial === null ? 'warning' : 'gray');
    }

    private function wallet(?int $rial): Stat
    {
        $threshold = (int) config('shipping.tipax.dashboard.low_wallet_below');
        $chargeUrl = (string) config('shipping.tipax.dashboard.wallet_charge_url');
        $isLow = $rial !== null && $rial < $threshold;
        $description = $isLow ? 'کمتر از '.Toman::format($threshold).'، کیف پول را شارژ کنید.' : 'از حساب تیپاکس';

        return $this->amount('کیف پول تیپاکس', $rial, $description.($chargeUrl === '' ? '' : ' برای شارژ روی کارت بزنید.'))
            ->url($chargeUrl === '' ? null : $chargeUrl, shouldOpenInNewTab: true)
            ->descriptionIcon($isLow ? Heroicon::ExclamationTriangle : null)
            ->color($rial === null ? 'warning' : ($isLow ? 'danger' : 'success'));
    }

    private function cost(?int $costRial, int $chargedRial): Stat
    {
        if ($costRial === null) {
            return $this->amount('هزینه تیپاکس بسته‌های در راه', null, '');
        }

        $isLoss = $costRial > $chargedRial;

        return Stat::make('هزینه تیپاکس بسته‌های در راه', Toman::format($costRial))
            ->description('از مشتری گرفته شده: '.Toman::format($chargedRial).($isLoss ? '؛ '.Toman::format($costRial - $chargedRial).' بیشتر از دریافتی' : ''))
            ->descriptionIcon($isLoss ? Heroicon::ArrowTrendingDown : Heroicon::ArrowTrendingUp)
            ->icon(Heroicon::OutlinedBanknotes)
            ->color($isLoss ? 'danger' : 'success');
    }
}
