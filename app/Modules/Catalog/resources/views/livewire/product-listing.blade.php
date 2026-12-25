{{-- Product list (roadmap B9.3): see App\Modules\Catalog\Livewire\ProductListing. --}}
@use('App\Modules\Shared\Support\PersianDigits')

@php
    $products = $result->products;
    $applied = $this->appliedFilters();
    $hasFilters = $result->facets !== [] || ! $result->degraded;
@endphp

{{-- After a filter change the page glides up to the top of the list, just below the sticky header; only up, never
     down, and at once for visitors who asked for less motion. The address bar's ?page= follows the page whose divider
     last passed the middle of the screen (owner, 2026-12-13), keeping the filters and Livewire's history state. --}}
<section
    aria-labelledby="listing-title"
    class="space-y-2 md:space-y-4"
    x-data="{
        setPage(page) {
            const url = new URL(window.location.href);
            page > 1 ? url.searchParams.set('page', page) : url.searchParams.delete('page');
            if (url.href !== window.location.href) {
                history.replaceState(history.state, '', url);
            }
        },
        syncPage() {
            const grid = $el.querySelector('[data-first-page]');
            if (! grid) return;
            let page = Number(grid.dataset.firstPage);
            for (const divider of grid.querySelectorAll('[data-listing-page]')) {
                if (divider.getBoundingClientRect().top < window.innerHeight / 2) page = Number(divider.dataset.listingPage);
            }
            this.setPage(page);
        },
    }"
    x-on:scroll.window.throttle.200ms="syncPage()"
    x-on:listing-filtered.window="
        setPage(1);
        const offset = (parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--header-height')) || 0) + 12;
        const top = $el.getBoundingClientRect().top + window.scrollY - offset;
        if (window.scrollY > top) {
            window.scrollTo({ top, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
        }
    "
>
    <h2 id="listing-title" class="sr-only">فهرست محصولات</h2>

    @if ($result->degraded)
        <div role="status" class="rounded-card bg-warning-500/10 px-4 py-3 text-sm text-ink-900">
            جستجو و فیلترها موقتاً در دسترس نیستند؛ جدیدترین محصولات نمایش داده می‌شوند.
        </div>
    @endif

    {{-- Toolbar: the count (only once a filter is applied, owner 2026-12-22), and on desktop the sort; phones and
         tablets get the floating bar at the bottom instead. --}}
    <div class="flex flex-wrap items-center gap-2">
        <p class="text-sm text-ink-500" aria-live="polite">
            @if ($applied !== [])
                {{ PersianDigits::toPersian($products->total()) }} کالا
            @endif
            <span class="xl:hidden">@if ($applied !== [])· @endif{{ $currentSort->label() }}</span>
        </p>

        <nav aria-label="مرتب‌سازی" class="ms-auto hidden items-center gap-1 xl:flex">
            <span class="text-sm text-ink-500">مرتب‌سازی:</span>
            @foreach ($sorts as $option)
                <button type="button" wire:click="$set('sort', '{{ $option->value }}')"
                    @if ($option === $currentSort) aria-current="true" @endif
                    @class([
                        'h-9 rounded-full px-3 text-sm focus-visible:outline-2 focus-visible:outline-primary-700',
                        'bg-primary-700 text-white' => $option === $currentSort,
                        'text-ink-900 hover:bg-surface-50' => $option !== $currentSort,
                    ])>{{ $option->label() }}</button>
            @endforeach
        </nav>
    </div>

    {{-- Applied filters --}}
    @if ($applied !== [])
        <div class="scrollbar-none -mx-4 flex gap-2 overflow-x-auto px-4 md:mx-0 md:flex-wrap md:px-0">
            @foreach ($applied as $chip)
                <button type="button" wire:click="{{ $chip['action'] }}" class="flex h-9 shrink-0 items-center gap-1 rounded-full bg-primary-50 px-3 text-sm text-primary-800 hover:bg-primary-100 focus-visible:outline-2 focus-visible:outline-primary-700">
                    {{ $chip['label'] }}
                    <x-heroicon-s-x-mark class="size-4" />
                    <span class="sr-only">حذف فیلتر</span>
                </button>
            @endforeach
            <button type="button" wire:click="clearFilters" class="h-9 shrink-0 px-2 text-sm text-danger-600 hover:underline">حذف همه</button>
        </div>
    @endif

    <div class="flex items-start gap-6">
        @if ($hasFilters)
            <aside aria-label="فیلترها" class="sticky top-[calc(var(--header-height)+1rem)] hidden max-h-[calc(100vh-var(--header-height)-2rem)] w-70 shrink-0 overflow-y-auto rounded-card border border-line-200 bg-card px-4 xl:block">
                @include('catalog::partials.filters', ['result' => $result, 'idPrefix' => 'sidebar'])
            </aside>
        @endif

        <div class="min-w-0 flex-1 space-y-6">
            {{-- Desktop: while a filter or sort change loads, skeleton cards stand in for the results (owner, 2026-11-15);
                 phones keep the faded list, their filters sit in the sheet with its own spinner. Loading more products
                 on scroll keeps the list as it is. --}}
            <div class="hidden xl:contents" aria-hidden="true">
                <ul wire:loading.grid wire:target.except="loadMore" class="hidden animate-pulse grid-cols-4 gap-4 motion-reduce:animate-none">
                    @foreach (range(1, 8) as $placeholder)
                        <li><x-ui.product-card-skeleton /></li>
                    @endforeach
                </ul>
            </div>

            @if ($products->isEmpty())
                {{-- Empty result, like the empty cart (owner, 2026-11-15): one clear way on — the same list without filters,
                     or the shop when nothing was filtered. --}}
                <div class="rounded-card border border-line-200 bg-card px-6 py-12 text-center" wire:loading.class="xl:hidden" wire:target.except="loadMore">
                    <span class="clay-icon mx-auto size-16">
                        <x-heroicon-s-magnifying-glass class="size-7" />
                    </span>
                    <p class="mt-4 font-bold text-ink-900">کالایی با این مشخصات پیدا نشد</p>
                    @if ($applied !== [])
                        <p class="mt-1 text-sm text-ink-500">فیلترها را بردارید تا همه کالاهای این بخش را ببینید.</p>
                        <button type="button" wire:click="clearFilters" class="mt-5 inline-flex h-12 items-center justify-center gap-2 rounded-card bg-primary-700 px-6 font-bold text-white hover:bg-primary-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">
                            <x-heroicon-s-funnel class="size-5" />
                            نمایش همه کالاها
                        </button>
                    @else
                        <p class="mt-1 text-sm text-ink-500">فعلاً کالایی در این بخش نیست.</p>
                        <a href="{{ route('home') }}" wire:navigate class="mt-5 inline-flex h-12 items-center justify-center rounded-card bg-primary-700 px-6 font-bold text-white hover:bg-primary-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">
                            بازگشت به فروشگاه
                        </a>
                    @endif
                </div>
            @else
                {{-- Opened at ?page=N: the earlier pages come back one at a time, above. --}}
                @if ($firstPage > 1)
                    <div class="flex justify-center">
                        <button type="button" wire:click="loadPrevious" class="inline-flex h-10 items-center gap-2 rounded-full border border-line-200 bg-card px-4 text-sm text-ink-900 hover:bg-surface-50 focus-visible:outline-2 focus-visible:outline-primary-700">
                            <x-heroicon-o-arrow-up class="size-4" />
                            نمایش کالاهای صفحه {{ PersianDigits::toPersian($firstPage - 1) }}
                            <x-ui.spinner class="size-4" wire:loading wire:target="loadPrevious" />
                        </button>
                    </div>
                @endif

                <ul class="grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-4 xl:grid-cols-4" data-first-page="{{ $firstPage }}" wire:loading.class="opacity-60 xl:hidden" wire:target.except="loadMore,loadPrevious">
                    @foreach ($this->productPages() as $page => $pageProducts)
                        {{-- Each page of 20 after the first on screen starts with its number, a link on the unfiltered list. --}}
                        @if ($page > $firstPage)
                            <li wire:key="listing-page-{{ $page }}" data-listing-page="{{ $page }}" class="col-span-full flex items-center gap-3 py-1 text-xs text-ink-500">
                                <span class="h-px flex-1 bg-line-200" aria-hidden="true"></span>
                                @if ($pageUrl = $this->pageUrl($page))
                                    <a href="{{ $pageUrl }}" class="rounded-full px-2 py-1 hover:text-primary-700 focus-visible:outline-2 focus-visible:outline-primary-700">صفحه {{ PersianDigits::toPersian($page) }}</a>
                                @else
                                    <span class="px-2 py-1">صفحه {{ PersianDigits::toPersian($page) }}</span>
                                @endif
                                <span class="h-px flex-1 bg-line-200" aria-hidden="true"></span>
                            </li>
                        @endif
                        @foreach ($pageProducts as $product)
                            @php($listIndex = ($page - 1) * $this::PER_PAGE + $loop->index)
                            <li wire:key="listing-product-{{ $product->getId() }}">
                                {{-- The first row is above the fold, so its photos load at once (GTmetrix: lazy LCP image). --}}
                                <x-catalog::product-card :product="$product" :href="$this->productHref($product)" :priority="$page === $firstPage && $loop->index < 4" :list-id="$this->analyticsListId()" :list-index="$listIndex" :hidden-benefit-ids="$this->selectedAttributeValues(\App\Modules\Catalog\Support\ProductCardData::BENEFIT_ATTRIBUTE)" />
                            </li>
                        @endforeach
                    @endforeach
                </ul>

                {{-- No pages: the next 20 load when this row of placeholder cards comes near the screen (owner, 2026-11-27).
                     Keyed by the count, so after each load the new row is watched again. --}}
                @if ($this->hasMore())
                    <div wire:key="listing-more-{{ $shown }}" x-data x-intersect.margin.600px="$wire.loadMore()">
                        <ul class="grid animate-pulse grid-cols-2 gap-3 motion-reduce:animate-none md:grid-cols-3 md:gap-4 xl:grid-cols-4" aria-hidden="true">
                            @foreach (range(1, 4) as $placeholder)
                                <li @class(['hidden md:block' => $placeholder === 3, 'hidden xl:block' => $placeholder === 4])><x-ui.product-card-skeleton /></li>
                            @endforeach
                        </ul>
                        <p class="sr-only" role="status" wire:loading wire:target="loadMore">در حال نمایش کالاهای بیشتر</p>
                    </div>
                @endif

                {{-- Numbered pages (roadmap S38, owner 2026-12-13): crawlable links on the unfiltered list; shoppers mostly
                     scroll, so they sit quietly below it. --}}
                @if ($this->hasPageLinks() && $this->lastPage() > 1)
                    @php($nextPageUrl = $this->nextPageUrl())
                    @php($previousPageUrl = $this->pageUrl($firstPage - 1))
                    <nav aria-label="صفحه‌ها" class="flex flex-wrap items-center justify-center gap-1 text-sm">
                        @if ($previousPageUrl)
                            <a href="{{ $previousPageUrl }}" rel="prev" class="grid size-10 place-items-center rounded-full text-ink-900 hover:bg-surface-50 focus-visible:outline-2 focus-visible:outline-primary-700">
                                <x-heroicon-s-chevron-right class="size-5" />
                                <span class="sr-only">صفحه قبل</span>
                            </a>
                        @endif
                        @foreach ($this->pageLinks() as $page)
                            @if ($page === null)
                                <span class="grid size-10 place-items-center text-ink-500" aria-hidden="true">…</span>
                            @elseif ($page === $firstPage)
                                <span aria-current="page" class="grid size-10 place-items-center rounded-full bg-primary-700 font-bold text-white">{{ PersianDigits::toPersian($page) }}</span>
                            @else
                                <a href="{{ $this->pageUrl($page) }}" class="grid size-10 place-items-center rounded-full text-ink-900 hover:bg-surface-50 focus-visible:outline-2 focus-visible:outline-primary-700">{{ PersianDigits::toPersian($page) }}</a>
                            @endif
                        @endforeach
                        @if ($nextPageUrl)
                            <a href="{{ $nextPageUrl }}" rel="next" class="grid size-10 place-items-center rounded-full text-ink-900 hover:bg-surface-50 focus-visible:outline-2 focus-visible:outline-primary-700">
                                <x-heroicon-s-chevron-left class="size-5" />
                                <span class="sr-only">صفحه بعد</span>
                            </a>
                        @endif
                    </nav>
                @endif
            @endif
        </div>
    </div>

    {{-- Phones and tablets (owner, 2026-11-30): sort and filter icons (no words) float above the bottom bar, each
         opening a bottom sheet; a dot says the sort was changed, a count how many filters are on. A deep, teal-tinted
         shadow and two heartbeats when the list opens make it stand out (owner, 2026-12-02; no fall from the top since
         2026-12-13). --}}
    <div class="h-16 xl:hidden" aria-hidden="true"></div>
    <div class="pointer-events-none fixed inset-x-0 bottom-[calc(4rem+env(safe-area-inset-bottom)+0.75rem)] z-30 flex justify-center px-4 md:bottom-6 xl:hidden">
        <div class="listing-tools-beat glass pointer-events-auto relative isolate flex items-center gap-1 rounded-full border p-1 shadow-[0_12px_32px_-6px_rgb(11_107_99/0.5),0_4px_14px_rgb(3_7_18/0.18)]">
            <button type="button" x-on:click="$tsui.open.modal('listing-sort')" aria-label="مرتب‌سازی: {{ $currentSort->label() }}" class="relative grid size-12 place-items-center rounded-full text-ink-900 hover:bg-surface-50 focus-visible:outline-2 focus-visible:outline-primary-700">
                <x-heroicon-o-bars-arrow-down class="size-6" />
                @if ($this->sort !== '')
                    <span class="absolute end-2.5 top-2.5 size-2.5 rounded-full bg-primary-700 ring-2 ring-card" aria-hidden="true"></span>
                @endif
            </button>
            @if ($hasFilters)
                <span class="h-6 w-px bg-line-200" aria-hidden="true"></span>
                <button type="button" x-on:click="$tsui.open.modal('listing-filters')" aria-label="فیلترها{{ $applied === [] ? '' : ' ('.PersianDigits::toPersian(count($applied)).' فیلتر)' }}" class="relative grid size-12 place-items-center rounded-full text-ink-900 hover:bg-surface-50 focus-visible:outline-2 focus-visible:outline-primary-700">
                    <x-heroicon-o-adjustments-horizontal class="size-6" />
                    @if ($applied !== [])
                        <span class="absolute end-1 top-1 grid min-w-5 place-items-center rounded-full bg-primary-700 px-1 text-[11px] leading-5 text-white ring-2 ring-card" aria-hidden="true">{{ PersianDigits::toPersian(count($applied)) }}</span>
                    @endif
                </button>
            @endif
        </div>
    </div>

    <x-ts-modal id="listing-sort" title="مرتب‌سازی" handle size="lg">
        <ul class="-mx-2 space-y-1">
            @foreach ($sorts as $option)
                <li>
                    <button
                        type="button"
                        wire:click="$set('sort', '{{ $option->value }}')"
                        x-on:click="$tsui.close.modal('listing-sort')"
                        @if ($option === $currentSort) aria-current="true" @endif
                        @class([
                            'flex min-h-12 w-full items-center justify-between rounded-card px-3 text-start text-sm focus-visible:outline-2 focus-visible:outline-primary-700',
                            'bg-primary-50 font-bold text-primary-700' => $option === $currentSort,
                            'text-ink-900 hover:bg-surface-50' => $option !== $currentSort,
                        ])
                    >
                        {{ $option->label() }}
                        @if ($option === $currentSort)
                            <x-heroicon-s-check class="size-5" />
                        @endif
                    </button>
                </li>
            @endforeach
        </ul>
    </x-ts-modal>

    @if ($hasFilters)
        <x-ts-modal id="listing-filters" handle size="lg">
            {{-- The one-time swipe note sits beside the title (catalog::partials.filters sends filter-swipe-hint). --}}
            <x-slot:title>
                <span class="flex items-center gap-2">
                    فیلترها
                    <span
                        x-data="{ shown: false, timer: null }"
                        x-on:filter-swipe-hint.window="shown = $event.detail.shown; clearTimeout(timer); if (shown) timer = setTimeout(() => shown = false, 4000)"
                        x-show="shown"
                        x-cloak
                        x-transition.opacity.duration.300ms
                        role="status"
                        class="inline-flex items-center gap-1 rounded-full bg-ink-900/90 px-2.5 py-1 text-xs font-medium text-white"
                    >
                        <x-heroicon-s-arrow-long-right class="filter-swipe-hint-arrow size-4 shrink-0" aria-hidden="true" />
                        برای بازگشت، به راست بکشید
                    </span>
                </span>
            </x-slot:title>
            {{-- A bottom sheet on phones (owner, 2026-11-30): drag its handle down, «×» or the buttons close it. --}}
            @include('catalog::partials.filters', ['result' => $result, 'idPrefix' => 'sheet'])
            <x-slot:footer>
                <div class="flex w-full gap-2">
                    {{-- While a filter change loads, a small spinner stands in for the count (owner, 2026-11-15). --}}
                    <x-ts-button color="primary" class="flex-1" x-on:click="$tsui.close.modal('listing-filters')" wire:loading.attr="disabled" data-own-loading>
                        <span wire:loading.remove>نمایش {{ PersianDigits::toPersian($products->total()) }} کالا</span>
                        <span wire:loading.flex class="items-center gap-2" role="status">
                            <x-ui.spinner class="size-4" />
                            در حال به‌روزرسانی…
                        </span>
                    </x-ts-button>
                    <x-ts-button color="secondary" outline wire:click="clearFilters">حذف فیلترها</x-ts-button>
                </div>
            </x-slot:footer>
        </x-ts-modal>
    @endif
</section>
