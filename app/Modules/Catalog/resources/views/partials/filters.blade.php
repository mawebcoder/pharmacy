{{--
    Filter groups of a product list (roadmap B9.3): collapsible groups; long lists get a search box. No counts beside
    the options (owner, 2026-11-15: they shifted the panel as they changed).
    Used in the desktop sidebar and in the phone/tablet slide. Changes apply at once (wire:model.live).
    Variables: $result (ListingResult), $idPrefix (unique per copy of the panel).
--}}
@use('App\Modules\Catalog\Livewire\ProductListing')
@use('App\Modules\Shared\Support\PersianDigits')
@use('App\Modules\Shared\Support\Toman')

<div class="divide-y divide-line-200">
    @foreach ($result->facets as $group)
        <details class="group py-3" open>
            @include('catalog::partials.filter-summary', [
                'label' => $group->label,
                'group' => $group->key,
                'active' => $group->key === 'brand' ? $this->brands !== [] : $this->selectedAttributeValues($group->key) !== [],
            ])

            <div x-data="{ search: '' }" class="space-y-1 pt-1">
                @if (count($group->options) > 8)
                    <label class="sr-only" for="{{ $idPrefix }}-search-{{ $group->key }}">جستجو در {{ $group->label }}</label>
                    <input
                        id="{{ $idPrefix }}-search-{{ $group->key }}"
                        type="search"
                        x-model="search"
                        placeholder="جستجو در {{ $group->label }}"
                        class="mb-2 h-10 w-full rounded-md border-0 bg-surface-50 px-3 text-sm ring-1 ring-line-300 focus:ring-2 focus:ring-primary-700"
                    >
                @endif

                <ul class="max-h-64 space-y-1 overflow-y-auto">
                    @foreach ($group->options as $option)
                        @php($isBrand = $group->key === 'brand')
                        @php($isChecked = $isBrand ? in_array($option->id, $this->brands) : in_array($option->id, $this->selectedAttributeValues($group->key), true))
                        <li x-show="search === '' || @js($option->label).includes(search)" wire:key="{{ $idPrefix }}-{{ $group->key }}-{{ $option->id }}-{{ (int) $isChecked }}">
                            <label class="flex min-h-10 cursor-pointer items-center gap-3 rounded-md px-1 text-sm text-ink-900 hover:bg-surface-50">
                                {{-- Our own box, not the browser's (owner, 2026-11-30). --}}
                                <span class="relative grid size-5 shrink-0 place-items-center">
                                    <input
                                        type="checkbox"
                                        value="{{ $option->id }}"
                                        @if ($isBrand) wire:model.live="brands" @else wire:click="toggleAttributeValue(@js($group->key), {{ $option->id }})" @checked($isChecked) @endif
                                        class="peer size-5 cursor-pointer appearance-none rounded-md border-2 border-line-300 bg-card transition-colors checked:border-primary-700 checked:bg-primary-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700 motion-reduce:transition-none"
                                    >
                                    <x-heroicon-m-check class="pointer-events-none absolute size-4 text-white opacity-0 peer-checked:opacity-100" aria-hidden="true" />
                                </span>
                                <span class="flex-1">{{ $option->label }}</span>
                            </label>
                        </li>
                    @endforeach
                </ul>
            </div>
        </details>
    @endforeach

    @if ($result->priceFloor !== null && $result->priceCeiling !== null)
        <details class="group py-3" open>
            @include('catalog::partials.filter-summary', ['label' => 'محدوده قیمت', 'group' => 'price', 'active' => $this->minPrice !== null || $this->maxPrice !== null])
            {{-- From the cheapest to the dearest of the products the other filters leave (owner, 2026-11-30); see priceRange. --}}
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
        </details>
    @endif

    {{-- Only the steps some listed product reaches, and the picked one so it can be cleared (owner, 2026-11-30); all of
         them when search is down and the discounts are unknown. --}}
    @php($discountSteps = $result->degraded ? ProductListing::DISCOUNT_STEPS : array_values(array_filter(ProductListing::DISCOUNT_STEPS, fn (int $step): bool => $step <= ($result->maxDiscount ?? 0) || $step === $this->discount)))
    @if ($discountSteps !== [])
        <details class="group py-3" open>
            @include('catalog::partials.filter-summary', ['label' => 'تخفیف', 'group' => 'discount', 'active' => $this->discount !== null])
            <div class="flex flex-wrap gap-2 pt-1">
                {{-- A second click on the picked step clears it (owner, 2026-11-15); a radio alone cannot be unticked. --}}
                @foreach ($discountSteps as $step)
                    <label class="cursor-pointer">
                        <input type="radio" name="{{ $idPrefix }}-discount" value="{{ $step }}" wire:model.live="discount" x-on:click="if (Number($wire.discount) === {{ $step }}) { $event.preventDefault(); setTimeout(() => document.querySelectorAll('input[name$=-discount]').forEach((radio) => (radio.checked = false))); $wire.set('discount', null) }" class="peer sr-only">
                        <span class="flex h-9 items-center rounded-full border border-line-200 px-3 text-sm text-ink-900 peer-checked:border-primary-700 peer-checked:bg-primary-700 peer-checked:text-white peer-focus-visible:outline-2 peer-focus-visible:outline-primary-700">
                            {{ PersianDigits::toPersian($step) }}٪ و بیشتر
                        </span>
                    </label>
                @endforeach
            </div>
        </details>
    @endif

    <div class="space-y-1 py-3">
        @foreach (['inStock' => 'فقط کالاهای موجود'] as $property => $label)
            {{-- On or off, so a switch (owner, 2026-11-30). --}}
            <label class="flex min-h-11 cursor-pointer items-center justify-between gap-3 text-sm text-ink-900">
                <span>{{ $label }}</span>
                <input type="checkbox" role="switch" wire:model.live="{{ $property }}" class="peer sr-only">
                <span
                    class="relative h-6 w-11 shrink-0 rounded-full bg-line-300 transition-colors peer-checked:bg-primary-700 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-primary-700 after:absolute after:top-0.5 after:start-0.5 after:size-5 after:rounded-full after:bg-card after:shadow-sm after:transition-transform peer-checked:after:-translate-x-5 motion-reduce:transition-none motion-reduce:after:transition-none"
                    aria-hidden="true"
                ></span>
            </label>
        @endforeach
    </div>
</div>
