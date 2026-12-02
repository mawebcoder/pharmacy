{{--
    Filter groups of a product list (roadmap B9.3). No counts beside the options (owner, 2026-11-15: they shifted the
    panel as they changed). Changes apply at once (wire:model.live).
    Desktop sidebar: collapsible groups, each collapsed unless it has a value (owner, 2026-11-30); after that the
    shopper's open or closed stays as they left it (wire:ignore.self keeps Livewire's redraws off the <details>).
    Phone/tablet slide ($idPrefix 'sheet'; owner, 2026-11-30): only the first level, one row per group with what is
    picked; a tap slides that group's options in over the list, with a return arrow back to it (no «بازنشانی» there). Which panel is open lives in
    Alpine, so it stays open while a change loads.
    Variables: $result (ListingResult), $idPrefix (unique per copy of the panel).
--}}
@use('App\Modules\Catalog\Livewire\ProductListing')
@use('App\Modules\Shared\Support\PersianDigits')
@use('App\Modules\Shared\Support\Toman')

@php
    $drillDown = $idPrefix === 'sheet';
    $sections = [];

    foreach ($result->facets as $group) {
        $selected = $group->key === 'brand' ? array_map(intval(...), $this->brands) : $this->selectedAttributeValues($group->key);
        $sections[] = [
            'key' => $group->key,
            'label' => $group->label,
            'active' => $selected !== [],
            'summary' => implode('، ', array_map(fn ($option): string => $option->label, array_values(array_filter($group->options, fn ($option): bool => in_array($option->id, $selected, true))))),
            'view' => 'catalog::partials.filter-options',
            'data' => ['group' => $group, 'scroll' => ! $drillDown],
        ];
    }

    if ($result->priceFloor !== null && $result->priceCeiling !== null) {
        $priceParts = array_filter([
            $this->minPrice === null ? null : 'از '.Toman::format(Toman::toRial($this->minPrice), withUnit: false),
            $this->maxPrice === null ? null : 'تا '.Toman::format(Toman::toRial($this->maxPrice), withUnit: false),
        ]);
        $sections[] = [
            'key' => 'price',
            'label' => 'محدوده قیمت',
            'active' => $priceParts !== [],
            'summary' => $priceParts === [] ? '' : implode(' ', $priceParts).' تومان',
            'view' => 'catalog::partials.filter-price',
            'data' => [],
        ];
    }

    // Only the steps some listed product reaches, and the picked one so it can be cleared (owner, 2026-11-30); all of
    // them when search is down and the discounts are unknown.
    $discountSteps = $result->degraded ? ProductListing::DISCOUNT_STEPS : array_values(array_filter(ProductListing::DISCOUNT_STEPS, fn (int $step): bool => $step <= ($result->maxDiscount ?? 0) || $step === $this->discount));

    if ($discountSteps !== []) {
        $sections[] = [
            'key' => 'discount',
            'label' => 'تخفیف',
            'active' => $this->discount !== null,
            'summary' => $this->discount === null ? '' : PersianDigits::toPersian($this->discount).'٪ و بیشتر',
            'view' => 'catalog::partials.filter-discount',
            'data' => ['steps' => $discountSteps],
        ];
    }
@endphp

@if ($drillDown)
    {{-- The first time ever a group opens on a touch screen, a dark note beside the sheet's title (product-listing) says
         a swipe to the right goes back to the groups; it fades after a few seconds (owner, 2026-12-02). --}}
    <div
        x-data="{
            panel: null,
            showHintOnce() {
                try {
                    if (localStorage.getItem('hutana.filter-swipe-hint') || ! matchMedia('(pointer: coarse)').matches) {
                        return;
                    }
                    localStorage.setItem('hutana.filter-swipe-hint', '1');
                } catch (error) {
                    return;
                }
                this.$dispatch('filter-swipe-hint', { shown: true });
            },
        }"
        x-init="$watch('panel', (value) => value === null ? $dispatch('filter-swipe-hint', { shown: false }) : showHintOnce())"
        class="relative"
    >

        {{-- First level: one row per group, then the on/off switches. --}}
        <div x-show="panel === null" class="divide-y divide-line-200">
            @foreach ($sections as $section)
                <button
                    type="button"
                    x-on:click="panel = @js($section['key'])"
                    class="flex min-h-14 w-full items-center gap-3 py-2 text-start focus-visible:outline-2 focus-visible:outline-primary-700"
                >
                    <span class="min-w-0 flex-1">
                        <span class="block font-bold text-ink-900">{{ $section['label'] }}</span>
                        @if ($section['summary'] !== '')
                            <span class="block truncate text-xs text-primary-700">{{ $section['summary'] }}</span>
                        @endif
                    </span>
                    <x-heroicon-s-chevron-left class="size-5 shrink-0 text-ink-500" />
                </button>
            @endforeach

            @include('catalog::partials.filter-switches')
        </div>

        {{-- Second level: the picked group's options, sliding in over the list. --}}
        @foreach ($sections as $section)
            {{-- A swipe from left to right goes back to the first level too (owner, 2026-11-30); not from the price
                 slider's handles, and only a mostly sideways swipe, so scrolling the list never counts. --}}
            <section
                x-data="{ startX: null, startY: 0 }"
                x-on:touchstart.passive="startX = $event.target.closest('input[type=range]') ? null : $event.touches[0].clientX; startY = $event.touches[0].clientY"
                x-on:touchend="if (startX !== null) { const dx = $event.changedTouches[0].clientX - startX, dy = Math.abs($event.changedTouches[0].clientY - startY); if (dx > 60 && dx > dy * 2) panel = null } startX = null"
                x-show="panel === @js($section['key'])"
                x-cloak
                x-transition:enter="transition duration-200 ease-out motion-reduce:transition-none"
                x-transition:enter-start="-translate-x-8 opacity-0"
                x-transition:enter-end="translate-x-0 opacity-100"
                aria-label="{{ $section['label'] }}"
            >
                {{-- «بازگشت» with its arrow on the right, back to the first level, then the group's name; no «بازنشانی» on
                     phones (owner, 2026-11-30). --}}
                <div class="sticky top-0 z-10 -mt-1 mb-2 flex min-h-12 items-center gap-3 border-b border-line-200 bg-card">
                    <button type="button" x-on:click="panel = null" class="-ms-2 flex min-h-11 shrink-0 items-center gap-1.5 rounded-full px-2 text-sm font-medium text-primary-700 hover:bg-surface-50 focus-visible:outline-2 focus-visible:outline-primary-700">
                        <x-heroicon-o-arrow-uturn-right class="size-5" />
                        بازگشت
                    </button>
                    <h3 class="flex-1 text-end font-bold text-ink-900">{{ $section['label'] }}</h3>
                </div>
                @include($section['view'], ['result' => $result, 'idPrefix' => $idPrefix, ...$section['data']])
            </section>
        @endforeach
    </div>
@else
    <div class="divide-y divide-line-200">
        @foreach ($sections as $section)
            <details class="group py-3" wire:key="{{ $idPrefix }}-group-{{ $section['key'] }}" wire:ignore.self @if ($section['active']) open @endif>
                @include('catalog::partials.filter-summary', ['label' => $section['label'], 'group' => $section['key'], 'active' => $section['active']])
                @include($section['view'], ['result' => $result, 'idPrefix' => $idPrefix, ...$section['data']])
            </details>
        @endforeach

        @include('catalog::partials.filter-switches')
    </div>
@endif
