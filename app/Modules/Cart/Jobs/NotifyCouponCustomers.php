<?php

declare(strict_types=1);

namespace App\Modules\Cart\Jobs;

use App\Modules\Cart\Actions\ValidateCoupon;
use App\Modules\Cart\Enums\CouponType;
use App\Modules\Cart\Models\Coupon;
use App\Modules\Identity\Actions\NotifyCustomer;
use App\Modules\Identity\Queries\CustomerContact;
use App\Modules\Notifications\Messages\CustomerMessage;
use App\Modules\Shared\Support\PersianDigits;
use App\Modules\Shared\Support\Toman;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/**
 * «اطلاع به مشتری‌های اختصاص‌یافته» on the coupon form (owner, 2026-12-02): tells each customer the coupon is assigned
 * to, once, while it is valid for them (active, dates, first order, total and own limits), in their «اعلان‌ها». It is
 * advertising, which the site never texts (owner, 2026-12-12). Customers already told, or for whom it is not valid now,
 * are skipped.
 */
final class NotifyCouponCustomers implements ShouldQueue
{
    use Queueable;

    /**
     * The kind of the «اعلان‌ها» message.
     */
    public const string NOTICE = 'coupon_offer';

    public function __construct(public int $couponId) {}

    public function handle(ValidateCoupon $validate, CustomerContact $contacts, NotifyCustomer $notify): void
    {
        $coupon = Coupon::query()->find($this->couponId);

        if (! $coupon instanceof Coupon) {
            return;
        }

        $customerIds = DB::table(Coupon::CUSTOMERS_TABLE)
            ->where('coupon_id', $coupon->getId())
            ->whereNull('notified_at')
            ->pluck('customer_id')
            ->map(intval(...))
            ->all();

        // The rules and the contacts in a few queries for everyone, never one per customer.
        $valid = $validate->customersFor($coupon, array_values($customerIds));
        $contactOf = $contacts->forMany($valid);
        $told = [];
        $notifications = [];

        foreach ($valid as $customerId) {
            $contact = $contactOf[$customerId] ?? null;

            if ($contact === null) {
                continue;
            }

            $name = $contact['name'] ?? 'مشتری';
            $notifications[$customerId] = new CustomerMessage(self::NOTICE, 'کد تخفیف برای شما', "{$name} عزیز، کد تخفیف {$coupon->getCode()} (".self::offer($coupon).') برای شما فعال است؛ در صفحه پرداخت آن را می‌بینید.', route('cart'));
            $told[] = $customerId;
        }

        $notify->many($notifications);
        DB::table(Coupon::CUSTOMERS_TABLE)->where('coupon_id', $coupon->getId())->whereIn('customer_id', $told)->update(['notified_at' => now()]);
    }

    /**
     * What the coupon takes off, for the message: «۱۵٪ تخفیف», «۵۰٬۰۰۰ تومان تخفیف» or «ارسال رایگان».
     */
    private static function offer(Coupon $coupon): string
    {
        return match ($coupon->getType()) {
            CouponType::Percent => PersianDigits::toPersian($coupon->getValue()).'٪ تخفیف',
            CouponType::Fixed => Toman::format($coupon->getValue()).' تخفیف',
            CouponType::FreeShipping => 'ارسال رایگان',
        };
    }
}
