<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Jobs;

use App\Modules\Identity\Actions\NotifySuperAdmins;
use App\Modules\Shared\Support\Toman;
use App\Modules\Shipping\Exceptions\TipaxRequestFailed;
use App\Modules\Shipping\Queries\TipaxDashboard;
use App\Modules\Shipping\Tipax\TipaxClient;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Every morning (owner, 2026-12-12): asks Tipax for the wallet and tells super admins, under the admin panel's bell,
 * when it is below TIPAX_LOW_WALLET_BELOW, with a «شارژ کیف پول» link when TIPAX_WALLET_CHARGE_URL is set. Nothing when
 * Tipax is not set up or does not answer.
 */
final class CheckTipaxWallet implements ShouldQueue
{
    use Queueable;

    public function handle(TipaxClient $tipax, TipaxDashboard $dashboard, NotifySuperAdmins $notifySuperAdmins): void
    {
        if (! $tipax->isConfigured()) {
            return;
        }

        try {
            $wallet = $dashboard->walletNow();
        } catch (TipaxRequestFailed) {
            return;
        }

        if ($wallet >= (int) config('shipping.tipax.dashboard.low_wallet_below')) {
            return;
        }

        $chargeUrl = (string) config('shipping.tipax.dashboard.wallet_charge_url');

        $notifySuperAdmins(Notification::make()
            ->title('موجودی کیف پول تیپاکس کم است')
            ->body('مانده کیف پول تیپاکس: '.Toman::format($wallet).'. پیش از تمام شدن، کیف پول را شارژ کنید تا ثبت سفارش‌ها متوقف نشود.')
            ->icon('heroicon-o-wallet')
            ->danger()
            ->actions($chargeUrl === '' ? [] : [
                Action::make('charge')->label('شارژ کیف پول')->url($chargeUrl, shouldOpenInNewTab: true),
            ])
            ->toDatabase());
    }
}
