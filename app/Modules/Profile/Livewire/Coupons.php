<?php

declare(strict_types=1);

namespace App\Modules\Profile\Livewire;

use App\Modules\Cart\Queries\CheckoutCart;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * «کدهای تخفیف» in the account (owner, 2026-12-02): the coupons assigned to the customer that are valid for them now,
 * as checkout lists them, each with a copy button; the menu shows how many there are.
 */
final class Coupons extends Component
{
    public function render(CheckoutCart $carts): View
    {
        return view('profile::livewire.coupons', [
            'coupons' => $carts->assignedCoupons((int) auth('customer')->id()),
        ])->title('کدهای تخفیف');
    }
}
