<?php

use App\Modules\Catalog\Models\Brand;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * «همه کالاها»: every product for sale in one list, with the usual filters and sort and no filter applied (owner,
 * 2026-11-15: where the 404 page sends people). Filtered by one brand (the brands menu links here; owner,
 * 2026-11-30), the page is headed by that brand: its name and its description, two lines and «مشاهده بیشتر».
 */
new #[Title('همه کالاها')] class extends Component
{
    /** @var list<int> the list's brand filter (?brand[]=id), kept in step with it through "listing-filtered" */
    public array $brandIds = [];

    public function mount(): void
    {
        $this->brandIds = $this->ids(request()->query('brand', []));
    }

    #[On('listing-filtered')]
    public function syncBrands(mixed $brands = []): void
    {
        $this->brandIds = $this->ids($brands);
        unset($this->brand);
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
        <h1 class="text-2xl font-bold text-ink-900 xl:text-3xl">{{ $this->brand?->getNameFa() ?? 'همه کالاها' }}</h1>

        {{-- Two lines (2 × 28 px) until «مشاهده بیشتر» slides the rest open; the button shows only when there is more. --}}
        @if ($this->brand?->getDescription())
            <div wire:key="brand-description-{{ $this->brand->getId() }}" x-data="{ expanded: false, more: false }" x-init="$nextTick(() => more = $refs.text.scrollHeight > 60)" class="max-w-3xl">
                <div x-ref="text" x-show="expanded" x-collapse.min.56px class="page-content text-sm leading-7 text-ink-500">
                    {!! \App\Modules\Catalog\Support\DescriptionHtml::toHtml($this->brand->getDescription()) !!}
                </div>
                <button
                    type="button"
                    x-show="more"
                    x-cloak
                    x-on:click="expanded = ! expanded"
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
