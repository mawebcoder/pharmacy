<?php

use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Queries\FlashDealProducts;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * «همه کالاها»: every product for sale in one list, with the usual filters and sort and no filter applied (owner,
 * 2026-11-15: where the 404 page sends people). Filtered by one brand (the brands menu links here; owner,
 * 2026-11-30), the page is headed by that brand: its name and its description, two lines and «مشاهده بیشتر».
 * Filtered to flash deals (the home row's «مشاهده همه», ?deal=1), a banner counts down to the deals' end (owner,
 * 2026-11-30).
 */
new #[Title('همه کالاها')] class extends Component
{
    /** @var list<int> the list's brand filter (?brand[]=id), kept in step with it through "listing-filtered" */
    public array $brandIds = [];

    /** The list's deal filter (?deal=1), kept in step like the brands. */
    public bool $flashDeal = false;

    public function mount(): void
    {
        $this->brandIds = $this->ids(request()->query('brand', []));
        $this->flashDeal = request()->boolean('deal');
    }

    #[On('listing-filtered')]
    public function syncHeader(mixed $brands = [], bool $flashDeal = false): void
    {
        $this->brandIds = $this->ids($brands);
        $this->flashDeal = $flashDeal;
        unset($this->brand, $this->dealsEndAt);
    }

    /**
     * When the last live deal ends, while the list shows deals; null otherwise or without a live deal.
     */
    #[Computed]
    public function dealsEndAt(): ?Carbon
    {
        return $this->flashDeal ? app(FlashDealProducts::class)->countdownEnd() : null;
    }

    /**
     * The one active brand the list is filtered by, else null.
     */
    #[Computed]
    public function brand(): ?Brand
    {
        return count($this->brandIds) === 1 ? Brand::query()->active()->find($this->brandIds[0]) : null;
    }

    /**
     * @return list<int>
     */
    private function ids(mixed $brands): array
    {
        return array_values(array_unique(array_filter(array_map(intval(...), array_filter((array) $brands, is_numeric(...))), fn (int $id): bool => $id > 0)));
    }
};
?>

<div class="space-y-6">
    <nav aria-label="مسیر صفحه" class="text-sm text-ink-500">
        <ol class="flex flex-wrap items-center gap-1">
            <li><a href="{{ route('home') }}" wire:navigate class="hover:text-primary-700">خانه</a></li>
            <li aria-hidden="true">/</li>
            <li aria-current="page" class="text-ink-900">همه کالاها</li>
        </ol>
    </nav>

    <header class="space-y-3">
        <h1 class="text-2xl font-bold text-ink-900 xl:text-3xl">{{ $this->brand?->getNameFa() ?? ($flashDeal ? 'پیشنهاد لحظه‌ای' : 'همه کالاها') }}</h1>

        @if ($this->dealsEndAt)
            {{-- The deals' countdown: hours, minutes and seconds in tiles; at zero the page reloads without the ended deals. --}}
            <section
                wire:key="deals-countdown-{{ $this->dealsEndAt->getTimestamp() }}"
                x-data="countdown(@js($this->dealsEndAt->toIso8601String()), () => window.location.reload())"
                aria-label="زمان باقی‌مانده پیشنهاد لحظه‌ای"
                class="relative isolate overflow-hidden rounded-card bg-gradient-to-l from-accent-500 via-accent-500 to-accent-600 p-5 text-white shadow-card md:p-6"
            >
                <x-heroicon-s-bolt class="pointer-events-none absolute -bottom-10 end-4 -z-10 size-48 rotate-12 text-white/10" aria-hidden="true" />
                <span class="pointer-events-none absolute -top-16 start-1/3 -z-10 size-40 rounded-full bg-white/10 blur-2xl" aria-hidden="true"></span>

                <div class="flex flex-col gap-5 md:flex-row md:items-center md:justify-between">
                    <div class="flex items-center gap-4">
                        <span class="grid size-14 shrink-0 place-items-center rounded-full bg-white/20 ring-4 ring-white/10">
                            <x-heroicon-s-bolt class="size-8 animate-pulse text-white motion-reduce:animate-none" />
                        </span>
                        <div class="space-y-1">
                            <p class="text-xl font-black">پیشنهاد لحظه‌ای</p>
                            <p class="text-sm text-white/85">فرصت محدود؛ این قیمت‌ها فقط تا پایان زمان می‌مانند.</p>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <p class="text-xs font-medium text-white/85 md:text-center">تا پایان پیشنهادها</p>
                        <div class="flex items-start justify-end gap-2 md:justify-start" dir="ltr" role="timer" aria-live="off">
                            @foreach (['ساعت', 'دقیقه', 'ثانیه'] as $index => $unit)
                                @if ($index > 0)
                                    <span class="pt-3 text-2xl font-black text-white/80" aria-hidden="true">:</span>
                                @endif
                                <div class="flex flex-col items-center gap-1">
                                    <span class="grid h-14 min-w-14 place-items-center rounded-xl bg-white px-2 text-2xl font-black text-accent-600 tabular-nums shadow-md md:h-16 md:min-w-16 md:text-3xl" x-text="parts[{{ $index }}]"></span>
                                    <span class="text-[11px] text-white/85">{{ $unit }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- The first two lines in full and a third faded under a blur (measured from the text, so a title or a
             paragraph gap never cuts a line in half), until «مشاهده بیشتر» slides the rest open. --}}
        @if ($this->brand?->getDescription())
            <div
                wire:key="brand-description-{{ $this->brand->getId() }}"
                x-data="{
                    expanded: false,
                    more: false,
                    collapsed: 0,
                    fade: 0,
                    full: 0,
                    measure() {
                        const text = this.$refs.text;
                        const top = text.getBoundingClientRect().top;
                        const walker = document.createTreeWalker(text, NodeFilter.SHOW_TEXT);
                        const range = document.createRange();
                        const bottoms = [];
                        while (walker.nextNode()) {
                            range.selectNodeContents(walker.currentNode);
                            for (const rect of range.getClientRects()) {
                                const bottom = rect.bottom - top;
                                if (rect.width > 0 && ! bottoms.some((seen) => Math.abs(seen - bottom) < 6)) bottoms.push(bottom);
                            }
                        }
                        bottoms.sort((a, b) => a - b);
                        this.full = text.scrollHeight;
                        this.more = bottoms.length > 3;
                        this.collapsed = this.more ? Math.ceil(bottoms[2]) + 2 : this.full;
                        this.fade = this.more ? Math.ceil(bottoms[2] - bottoms[1]) + 4 : 0;
                    },
                }"
                x-init="$nextTick(() => measure())"
                x-on:resize.window.debounce.200ms="measure()"
                class="max-w-3xl"
            >
                <div class="relative">
                    <div
                        x-ref="text"
                        x-bind:style="more && { height: (expanded ? full : collapsed) + 'px' }"
                        class="page-content overflow-hidden text-sm leading-7 text-ink-500 transition-[height] duration-300 ease-out motion-reduce:transition-none"
                    >
                        {!! \App\Modules\Catalog\Support\DescriptionHtml::toHtml($this->brand->getDescription()) !!}
                    </div>
                    <div
                        x-show="more && ! expanded"
                        x-cloak
                        x-transition.opacity.duration.200ms
                        x-bind:style="{ height: fade + 'px' }"
                        class="pointer-events-none absolute inset-x-0 bottom-0 bg-gradient-to-b from-surface-50/0 to-surface-50 backdrop-blur-[2px]"
                        aria-hidden="true"
                    ></div>
                </div>
                <button
                    type="button"
                    x-show="more"
                    x-cloak
                    x-on:click="full = $refs.text.scrollHeight; expanded = ! expanded"
                    x-bind:aria-expanded="expanded"
                    class="mt-1 inline-flex min-h-11 items-center gap-1 text-sm font-bold text-primary-700 hover:underline focus-visible:outline-2 focus-visible:outline-primary-700"
                >
                    <span x-text="expanded ? 'بستن' : 'مشاهده بیشتر'">مشاهده بیشتر</span>
                    <x-heroicon-s-chevron-down class="size-4 transition-transform motion-reduce:transition-none" x-bind:class="expanded && 'rotate-180'" />
                </button>
            </div>
        @endif
    </header>

    <livewire:catalog::product-listing />
</div>
