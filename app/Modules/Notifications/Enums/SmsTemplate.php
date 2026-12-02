<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Enums;

use App\Modules\Shared\Contracts\HasLabel;
use App\Modules\Shared\Enums\LabelledEnum;

/**
 * SMS templates (roadmap D11.6, S37): each is a pattern (Melli Payamak) or template (Kavenegar) approved in the
 * provider's panel; the message's variables fill it in order (Kavenegar: %token%, %token2%, %token3%).
 */
enum SmsTemplate: string implements HasLabel
{
    use LabelledEnum;

    case Otp = 'otp';
    // The order was paid: [customer name, order number] (owner, 2026-11-19).
    case OrderPaid = 'order_paid';
    // Handed to Tipax: [customer name, order number, tracking code]; the latest status is in the account (owner, 2026-11-19).
    case OrderOnTheWay = 'order_on_the_way';
    // Cancelled by the customer or an admin: [customer name, order number] (owner, 2026-11-19).
    case OrderCancelled = 'order_cancelled';
    // Its return registered with Tipax: [customer name, order number, return tracking code] (owner, 2026-11-19).
    case OrderReturn = 'order_return';
    // To staff: a customer asked for a return from their account: [customer name, order number, return number] (owner, 2026-11-19).
    case ReturnRequested = 'return_requested';
    // An order staff placed in the panel, or its link sent again: [customer name, order number, payment link] (owner, 2026-11-19).
    case OrderPaymentLink = 'order_payment_link';
    // A refund approved: [customer name, order number, amount in toman] (owner, 2026-11-19).
    case RefundPaid = 'refund_paid';
    // «خبرم کن»: the product is back in stock: [customer name, product name] (owner, 2026-12-02).
    case StockBackInStock = 'stock_back_in_stock';
    // «خبرم کن»: the product the customer waits for got a discount: [customer name, product name, percent] (owner, 2026-12-02).
    case StockDiscount = 'stock_discount';
    // A coupon assigned to the customer: [customer name, code, what it takes off] (owner, 2026-12-02).
    case CouponOffer = 'coupon_offer';

    public function label(): string
    {
        return match ($this) {
            self::Otp => 'کد ورود',
            self::OrderPaid => 'پرداخت سفارش',
            self::OrderOnTheWay => 'ارسال سفارش',
            self::OrderCancelled => 'لغو سفارش',
            self::OrderReturn => 'مرجوعی سفارش',
            self::ReturnRequested => 'درخواست مرجوعی (به کارکنان)',
            self::OrderPaymentLink => 'لینک پرداخت سفارش',
            self::RefundPaid => 'بازگشت وجه',
            self::StockBackInStock => 'موجود شدن کالا (خبرم کن)',
            self::StockDiscount => 'تخفیف کالا (خبرم کن)',
            self::CouponOffer => 'کد تخفیف اختصاصی',
        };
    }

    /**
     * What the customer reads in «اعلان‌ها» for this SMS (owner, 2026-11-21), from the same variables; null for messages
     * not kept for customers (sign-in codes, messages to staff).
     *
     * @param  list<string>  $args
     * @return array{title: string, body: string}|null
     */
    public function customerMessage(array $args): ?array
    {
        [$name, $number, $third] = array_pad($args, 3, '');

        return match ($this) {
            self::Otp, self::ReturnRequested => null,
            self::OrderPaid => ['title' => 'سفارش پرداخت شد', 'body' => "{$name} عزیز، سفارش {$number} پرداخت و ثبت شد. آخرین وضعیت آن را در «سفارش‌ها» ببینید."],
            self::OrderOnTheWay => ['title' => 'سفارش ارسال شد', 'body' => "سفارش {$number} به سرویس ارسال تحویل شد. کد رهگیری: {$third}"],
            self::OrderCancelled => ['title' => 'سفارش لغو شد', 'body' => "سفارش {$number} لغو شد. اگر پرداخت کرده بودید، مبلغ پس از تأیید بازگردانده می‌شود."],
            self::OrderReturn => ['title' => 'مرجوعی ثبت شد', 'body' => "مرجوعی سفارش {$number} ثبت شد و کالاها از آدرس شما جمع‌آوری می‌شوند. کد رهگیری: {$third}"],
            self::OrderPaymentLink => ['title' => 'پرداخت سفارش', 'body' => "سفارش {$number} در انتظار پرداخت است؛ از صفحه سفارش، «پرداخت» را بزنید."],
            self::RefundPaid => ['title' => 'بازگشت وجه', 'body' => "{$third} بابت سفارش {$number} به حساب شما بازگردانده شد."],
            self::StockBackInStock => ['title' => 'کالا موجود شد', 'body' => "{$name} عزیز، «{$number}» که منتظرش بودید موجود شد."],
            self::StockDiscount => ['title' => 'کالا تخفیف خورد', 'body' => "{$name} عزیز، «{$number}» که منتظرش هستید {$third}٪ تخفیف خورد."],
            self::CouponOffer => ['title' => 'کد تخفیف برای شما', 'body' => "{$name} عزیز، کد تخفیف {$number} ({$third}) برای شما فعال است؛ در صفحه پرداخت آن را می‌بینید."],
        };
    }

    /**
     * Whether its variables are secret (never written to logs).
     */
    public function isSecret(): bool
    {
        return match ($this) {
            self::Otp => true,
            self::OrderPaid, self::OrderOnTheWay, self::OrderCancelled, self::OrderReturn, self::ReturnRequested, self::OrderPaymentLink, self::RefundPaid,
            self::StockBackInStock, self::StockDiscount, self::CouponOffer => false,
        };
    }

    /**
     * How long a queued SMS may still be tried: a sign-in code is useless after a minute, order news is not.
     */
    public function expiresAfterSeconds(): int
    {
        return match ($this) {
            self::Otp => 60,
            self::OrderPaid, self::OrderOnTheWay, self::OrderCancelled, self::OrderReturn, self::ReturnRequested, self::OrderPaymentLink, self::RefundPaid,
            self::StockBackInStock, self::StockDiscount, self::CouponOffer => 3600,
        };
    }
}
