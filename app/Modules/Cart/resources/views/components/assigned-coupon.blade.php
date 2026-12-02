{{--
    One of the customer's own coupons (assigned in the admin, valid for them; owner, 2026-12-02): what it takes off, the
    minimum order, the most a percent takes off and its end date, then the code. Checkout wraps it in a button that fills
    the coupon field; «کدهای تخفیف» in the account adds a copy button. <x-cart::assigned-coupon :offer="$offer" />
--}}
@props(['offer'])

@use('App\Modules\Cart\Enums\CouponType')
@use('App\Modules\Shared\Support\JalaliDate')
@use('App\Modules\Shared\Support\PersianDigits')
@use('App\Modules\Shared\Support\Toman')

<x-heroicon-s-ticket class="size-5 shrink-0 text-primary-700" />
<span class="min-w-0 flex-1">
    <span class="block text-sm font-bold text-primary-800">
        @switch($offer->type)
            @case(CouponType::Percent)
                {{ PersianDigits::toPersian($offer->value) }}٪ تخفیف
                @break
            @case(CouponType::Fixed)
                {{ Toman::format($offer->value) }} تخفیف
                @break
            @default
                ارسال رایگان
        @endswitch
    </span>
    {{-- The minimum order it needs and, for a capped percent, the most it takes off (owner, 2026-12-02). --}}
    <span class="mt-1 block space-y-0.5 text-xs text-ink-500">
        <span class="block">حداقل خرید: {{ $offer->minOrderAmount > 0 ? Toman::format($offer->minOrderAmount) : 'ندارد' }}</span>
        @if ($offer->type === CouponType::Percent)
            <span class="block">حداکثر تخفیف: {{ $offer->maxDiscount ? Toman::format($offer->maxDiscount) : 'بدون سقف' }}</span>
        @endif
        @if ($offer->endsAt)
            <span class="block">اعتبار تا {{ JalaliDate::display($offer->endsAt) }}</span>
        @endif
    </span>
</span>
<span dir="ltr" class="shrink-0 rounded-md bg-card px-2 py-1 font-mono text-sm font-bold tracking-wider text-ink-900">{{ $offer->code }}</span>
