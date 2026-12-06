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

    public function render(): \Illuminate\Contracts\View\View
    {
        return $this->view()->title($this->heading())
            ->layoutData(['description' => 'همه کالاهای هوتانا در یک فهرست: محصولات آرایشی، بهداشتی، مکمل و تجهیزات پزشکی را با فیلتر برند، قیمت و موجودی مقایسه کنید و آنلاین سفارش دهید.']);
    }

    /**
     * The page's name: the brand filtered by, «پیشنهاد لحظه‌ای» for the deals, else «همه کالاها».
     */
    public function heading(): string
    {
        return $this->brand?->getNameFa() ?? ($this->flashDeal ? 'پیشنهاد لحظه‌ای' : 'همه کالاها');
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

<div class="space-y-3 md:space-y-6">
    <nav aria-label="مسیر صفحه" class="text-sm text-ink-500 max-md:hidden">
        <ol class="flex flex-wrap items-center gap-1">
            <li><a href="{{ route('home') }}" wire:navigate class="hover:text-primary-700">خانه</a></li>
            <li aria-hidden="true">/</li>
            <li aria-current="page" class="text-ink-900">همه کالاها</li>
        </ol>
    </nav>

    <header @class(['space-y-3', 'max-md:contents' => ! $this->dealsEndAt])>
        <h1 class="max-md:sr-only text-2xl font-bold text-ink-900 xl:text-3xl">{{ $this->heading() }}</h1>

        @if ($this->dealsEndAt)
            {{-- The deals' countdown as one slim strip (owner, 2026-11-30: minimal, leave room for the products); at zero
                 the page reloads without the ended deals. --}}
            <section
                wire:key="deals-countdown-{{ $this->dealsEndAt->getTimestamp() }}"
                x-data="countdown(@js($this->dealsEndAt->toIso8601String()), () => window.location.reload())"
                aria-label="زمان باقی‌مانده پیشنهاد لحظه‌ای"
                class="flex min-h-12 items-center gap-2 rounded-card bg-gradient-to-l from-accent-500 to-accent-600 px-3 py-2 text-white shadow-card"
            >
                <x-heroicon-s-bolt class="size-5 shrink-0 animate-pulse motion-reduce:animate-none" aria-hidden="true" />
                <p class="min-w-0 flex-1 truncate text-sm font-bold">
                    پیشنهاد لحظه‌ای
                    <span class="hidden font-normal text-white/85 sm:inline">· فرصت محدود</span>
                </p>
                <div class="flex shrink-0 items-center gap-0.5" dir="ltr" role="timer" aria-live="off">
                    @foreach (['ساعت', 'دقیقه', 'ثانیه'] as $index => $unit)
                        @if ($index > 0)
                            <span class="text-sm font-black text-white/80" aria-hidden="true">:</span>
                        @endif
                        <span class="min-w-7 rounded-md bg-white px-1 text-center text-sm leading-7 font-black text-accent-600 tabular-nums" x-text="parts[{{ $index }}]" title="{{ $unit }}"></span>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Two lines in full and a third faded, until «مشاهده بیشتر» slides the rest open. --}}
        @if ($this->brand?->getDescription())
            <x-catalog::collapsible-description
                wire:key="brand-description-{{ $this->brand->getId() }}"
                :description="$this->brand->getDescription()"
                :lines="3"
            />
        @endif
    </header>

    <livewire:catalog::product-listing />
</div>
