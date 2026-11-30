{{--
    The price filter: from the cheapest to the dearest of the products the other filters leave (owner, 2026-11-30); see
    priceRange. Variables: $result (ListingResult), $idPrefix.
--}}
@use('App\Modules\Shared\Support\Toman')

<div
    x-data="priceRange({ floor: {{ Toman::fromRial($result->priceFloor) }}, ceiling: {{ Toman::fromRial($result->priceCeiling) }} })"
    x-effect="sync()"
    wire:key="{{ $idPrefix }}-price-{{ $result->priceFloor }}-{{ $result->priceCeiling }}"
    class="space-y-3 pt-1"
>
    @foreach (['min' => 'از', 'max' => 'تا'] as $side => $sideLabel)
        <label class="flex items-center gap-3 text-sm text-ink-500">
            <span class="w-5 shrink-0">{{ $sideLabel }}</span>
            <input
                x-ref="{{ $side }}"
                type="text"
                inputmode="numeric"
                dir="ltr"
                autocomplete="off"
                aria-label="قیمت {{ $sideLabel }} (تومان)"
                x-on:input="type($event, '{{ $side }}')"
                x-on:blur="settle()"
                class="h-11 min-w-0 flex-1 border-0 border-b border-line-200 bg-transparent px-1 text-center text-lg font-bold text-ink-900 focus:border-primary-700 focus:ring-0 focus:outline-none"
            >
            <span class="shrink-0 text-xs">تومان</span>
        </label>
    @endforeach

    @if ($result->priceCeiling > $result->priceFloor)
        <div class="price-range relative h-6">
            <div class="absolute inset-x-2.5 top-1/2 h-1 -translate-y-1/2 rounded-full bg-line-200"></div>
            <div
                class="absolute top-1/2 h-1 -translate-y-1/2 rounded-full bg-primary-700"
                x-bind:style="{ insetInlineStart: `calc(10px + (100% - 20px) * ${percent(min) / 100})`, insetInlineEnd: `calc(10px + (100% - 20px) * ${(100 - percent(max)) / 100})` }"
            ></div>
            <input type="range" aria-label="کمترین قیمت" min="{{ Toman::fromRial($result->priceFloor) }}" max="{{ Toman::fromRial($result->priceCeiling) }}" x-bind:value="min" x-on:input="slide('min', $event.target.value)">
            <input type="range" aria-label="بیشترین قیمت" min="{{ Toman::fromRial($result->priceFloor) }}" max="{{ Toman::fromRial($result->priceCeiling) }}" x-bind:value="max" x-on:input="slide('max', $event.target.value)">
        </div>
        <div class="flex justify-between text-xs text-ink-500">
            <span>ارزان‌ترین</span>
            <span>گران‌ترین</span>
        </div>
    @endif
</div>
