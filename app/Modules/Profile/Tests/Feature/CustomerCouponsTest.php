<?php

declare(strict_types=1);

use App\Modules\Cart\Models\Coupon;
use App\Modules\Identity\Models\Customer;
use Illuminate\Support\Facades\DB;

/*
| «کدهای تخفیف» in the account (owner, 2026-12-02): the coupons assigned to the customer that are valid for them, as
| checkout lists them, with their count on the account menus.
*/

it('lists the customer\'s assigned, valid coupons with a copy button, and counts them on the menus', function (): void {
    $customer = Customer::factory()->named()->create();
    $mine = Coupon::factory()->percent(15, maxDiscount: 2_000_000)->create([Coupon::COLUMN_CODE => 'MINE-15']);
    $expired = Coupon::factory()->create([Coupon::COLUMN_CODE => 'MINE-OLD', Coupon::COLUMN_ENDS_AT => now()->subDay()]);
    Coupon::factory()->create([Coupon::COLUMN_CODE => 'OPEN-ALL']);
    foreach ([$mine, $expired] as $coupon) {
        DB::table(Coupon::CUSTOMERS_TABLE)->insert(['coupon_id' => $coupon->getId(), 'customer_id' => $customer->getId()]);
    }

    $this->actingAs($customer, 'customer')
        ->get(route('account.coupons'))
        ->assertOk()
        ->assertSee(['کدهای تخفیف', 'MINE-15', '۱۵٪ تخفیف', 'حداکثر تخفیف: ۲۰۰٬۰۰۰ تومان', 'کپی کد MINE-15'])
        ->assertDontSee(['MINE-OLD', 'OPEN-ALL'])
        ->assertSee('aria-label="1 کد فعال"', false);
});

it('shows an empty page and no count when nothing is assigned', function (): void {
    $this->actingAs(Customer::factory()->create(), 'customer')
        ->get(route('account.coupons'))
        ->assertOk()
        ->assertSee('فعلاً کد تخفیفی برای شما نیست.')
        ->assertDontSee('کد فعال"', false);
});
