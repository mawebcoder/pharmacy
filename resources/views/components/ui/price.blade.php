{{--
    Price block (roadmap B9.4, B10). Prices are rial; shown in toman with Persian digits.
    <x-ui.price :price="$variant->price" :old="$variant->official_price" />
    - discounted: old price struck through with a discount badge, then the new price
    - free (0): "رایگان" in the success colour
    - size: sm, md (default), lg, or card (product cards: price first, old price below; sm price on phones). On cards
      «تومان» is smaller and lighter than the number, so the eye lands on the number (owner, 2026-12-25); the product
      page, cart and checkout keep it full size.
--}}
@props([
    'price',
    'old' => null,
    'size' => 'md',
])

@use('App\Modules\Shared\Support\PersianDigits')
@use('App\Modules\Shared\Support\Toman')

@php
    $price = (int) $price;
    $discount = $old !== null ? Toman::discountPercent((int) $old, $price) : 0;
    $priceSize = match ($size) {
        'sm' => 'text-sm',
        'card' => 'text-sm md:text-base',
        'lg' => 'text-xl',
        default => 'text-base',
    };
@endphp

@if ($size === 'card')
    {{-- Product cards: the price, then the old price and discount on a second line. --}}
    <div {{ $attributes->class('flex flex-col items-start') }}>
        @if ($price === 0)
            <span @class(['font-bold text-success-600', $priceSize])>رایگان</span>
        @else
            <span @class(['font-bold whitespace-nowrap text-ink-900', $priceSize])>{{ Toman::format($price, withUnit: false) }} <span class="text-[11px] font-normal text-ink-500">تومان</span></span>
        @endif
        @if ($discount > 0)
            <span class="flex h-5 items-center gap-1">
                <del class="text-xs whitespace-nowrap text-ink-500"><span class="sr-only">قیمت قبلی:</span>@toman($old)</del>
                <span class="rounded-full bg-accent-500 px-1.5 text-xs leading-5 font-bold text-ink-900">{{ PersianDigits::toPersian($discount) }}٪<span class="sr-only"> تخفیف</span></span>
            </span>
        @endif
    </div>
@else
<div {{ $attributes->class('flex flex-col items-start') }}>
    @if ($discount > 0)
        <div class="flex flex-wrap items-center gap-x-2">
            <del class="text-sm whitespace-nowrap text-ink-500">
                <span class="sr-only">قیمت قبلی:</span>
                @toman($old)
            </del>
            <span class="rounded-full bg-accent-500 px-2 text-xs leading-5 font-bold text-ink-900">
                {{ PersianDigits::toPersian($discount) }}٪
                <span class="sr-only">تخفیف</span>
            </span>
        </div>
    @endif

    @if ($price === 0)
        <span @class(['font-bold text-success-600', $priceSize])>رایگان</span>
    @else
        <span @class(['font-bold whitespace-nowrap text-ink-900', $priceSize])>@toman($price)</span>
    @endif
</div>
@endif
