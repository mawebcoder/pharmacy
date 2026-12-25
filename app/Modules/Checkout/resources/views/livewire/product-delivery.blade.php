{{-- «ارسال و تحویل» in the product page's buy box (owner, 2026-12-25): see App\Modules\Checkout\Livewire\ProductDelivery. --}}
@use('App\Modules\Shared\Support\Toman')
@use('App\Modules\Shipping\Support\DeliveryTime')

@php
    $selectClass = 'h-11 w-full rounded-card border border-line-300 bg-card px-3 text-sm text-ink-900 focus:outline-2 focus:outline-primary-700 disabled:bg-surface-50 disabled:text-ink-500';
    $linkClass = 'inline-flex min-h-11 items-center gap-1 font-medium text-primary-700 hover:underline focus-visible:outline-2 focus-visible:outline-primary-700';
    $approximate = fn (int $price): string => $freeShipping || $price === 0 ? '' : '، حدود '.Toman::format($price);
@endphp

<section aria-labelledby="delivery-info" data-test="product-delivery" class="rounded-card border border-line-200 p-3 text-sm leading-7 text-ink-900">
    <h2 id="delivery-info" class="flex items-center gap-1.5 font-bold"><x-heroicon-s-truck class="size-5 shrink-0 text-primary-700" />ارسال و تحویل</h2>

    @if ($cityName !== null)
        <p>ارسال به <strong>{{ $cityName }}</strong>: {{ DeliveryTime::label($cityId) }}</p>
        <p>هزینه ارسال: @if ($freeShipping)<strong class="text-success-600">رایگان</strong>@elseif ($cityPrice > 0)<strong>حدود {{ Toman::format($cityPrice) }}</strong>@else در مرحلهٔ پرداخت محاسبه می‌شود.@endif</p>
        @if (! $freeShipping && $cityPrice > 0)
            <p class="text-xs text-ink-500">مبلغ دقیق بر اساس وزن سفارش، در مرحلهٔ پرداخت مشخص می‌شود.</p>
        @endif
    @else
        <ul class="space-y-0.5">
            <li>تهران و کرج: {{ DeliveryTime::label(DeliveryTime::TEHRAN_CITY_ID) }}{{ $approximate($tehranKarajPrice) }}</li>
            <li>سایر شهرها: {{ DeliveryTime::otherCitiesLabel() }}{{ $approximate($otherCitiesPrice) }}</li>
        </ul>
        @if ($freeShipping)
            <p class="font-medium text-success-600">ارسال این سفارش رایگان است.</p>
        @elseif ($tehranKarajPrice > 0 || $otherCitiesPrice > 0)
            <p class="text-xs text-ink-500">مبلغ دقیق بر اساس شهر و وزن سفارش، در مرحلهٔ پرداخت مشخص می‌شود.</p>
        @else
            <p class="text-ink-500">هزینه ارسال بر اساس شهر و وزن سفارش، در مرحلهٔ پرداخت محاسبه می‌شود.</p>
        @endif
    @endif

    @if (! $freeShipping && $freeShippingThreshold > 0)
        <p class="text-xs text-ink-500">فقط {{ Toman::format($remainingForFreeShipping) }} خرید بیشتر تا ارسال رایگان</p>
    @endif

    @if ($picking)
        <div class="mt-2 grid gap-2 sm:grid-cols-2">
            <div class="space-y-1">
                <label for="delivery-province" class="block text-xs font-medium text-ink-500">استان</label>
                <select id="delivery-province" wire:model.live.number="pickProvinceId" class="{{ $selectClass }}">
                    <option value="">انتخاب استان</option>
                    @foreach ($provinces as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="space-y-1">
                <label for="delivery-city" class="block text-xs font-medium text-ink-500">شهر</label>
                <select id="delivery-city" wire:model.live.number="pickCityId" @disabled($cities === []) class="{{ $selectClass }}">
                    <option value="">{{ $pickProvinceId === null ? 'ابتدا استان را انتخاب کنید' : 'انتخاب شهر' }}</option>
                    @foreach ($cities as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <button type="button" wire:click="cancelPicking" class="{{ $linkClass }}">انصراف</button>
    @else
        <button type="button" wire:click="startPicking" class="{{ $linkClass }}">
            <x-heroicon-s-map-pin class="size-4" />
            {{ $cityName === null ? 'انتخاب شهر' : 'تغییر شهر' }}
        </button>
    @endif
</section>
