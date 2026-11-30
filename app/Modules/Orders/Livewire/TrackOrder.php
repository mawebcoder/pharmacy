<?php

declare(strict_types=1);

namespace App\Modules\Orders\Livewire;

use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Queries\TrackedOrder;
use App\Modules\Shared\Livewire\Concerns\ChecksRecaptcha;
use App\Modules\Shared\Livewire\Concerns\ThrottlesForms;
use App\Modules\Shared\Support\Recaptcha;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * «پیگیری سفارش» at /track (roadmap S24): order number and mobile show the order's status, its history and the
 * carrier's tracking code, without signing in. Nothing else of the order is shown. A wrong number and a wrong mobile
 * get the same answer. Each visitor has 10 tries a minute (the «forms» token bucket, ThrottlesForms) and passes
 * reCAPTCHA (owner, 2026-11-30).
 */
final class TrackOrder extends Component
{
    use ChecksRecaptcha;
    use ThrottlesForms;

    public string $number = '';

    public string $mobile = '';

    #[Locked]
    public ?int $foundOrderId = null;

    public function track(TrackedOrder $orders): void
    {
        $this->resetErrorBag();

        if (! $this->passesFormThrottle('track_order', 'number')) {
            $this->foundOrderId = null;

            return;
        }

        $this->validate([
            'number' => ['required', 'string', 'max:30'],
            'mobile' => ['required', 'string', 'max:16'],
        ], attributes: ['number' => 'شماره سفارش', 'mobile' => 'موبایل']);

        if (! $this->passesRecaptcha(Recaptcha::ACTION_TRACK_ORDER, 'number')) {
            $this->foundOrderId = null;

            return;
        }

        $this->foundOrderId = $orders->find($this->number, $this->mobile)?->getId();

        if ($this->foundOrderId === null) {
            $this->addError('number', 'سفارشی با این شماره و موبایل پیدا نشد.');
        }
    }

    public function render(): View
    {
        $order = $this->foundOrderId === null ? null : Order::query()->with('statusLogs')->find($this->foundOrderId);

        return view('orders::livewire.track-order', ['order' => $order])->title('پیگیری سفارش');
    }
}
