<?php

use App\Modules\Seo\Support\StructuredData;
use App\Modules\Seo\Support\SeoText;
use App\Modules\Seo\Data\SeoMeta;
use App\Modules\Seo\Data\ShareImage;
use App\Modules\Catalog\Models\Brand;
use Livewire\Component;

/**
 * Brand page (roadmap B5 /brands/{slug}, B9.3): the brand header and its product list.
 * Inactive and deleted brands are not found; a brand with no product for sale stays out of search results.
 */
new class extends Component
{
    public Brand $brand;

    public function mount(string $slug): void
    {
        $this->brand = Brand::query()->active()->with('media')->where(Brand::COLUMN_SLUG, $slug)->firstOrFail();
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        $brand = $this->brand;

        return $this->view()->title($brand->getSeoTitle() ?? 'برند '.$brand->getNameFa())
            ->layoutData(['seo' => new SeoMeta(
                description: SeoText::description($brand->getSeoDescription(), $brand->getDescription(), 'خرید آنلاین محصولات '.$brand->getNameFa().' در هوتانا.'),
                image: ShareImage::of($brand->getLogo(), 'برند '.$brand->getNameFa()),
                noindex: ! $brand->products()->sellable()->exists(),
                structuredData: [StructuredData::breadcrumbs([
                    ['name' => (string) config('app.display_name'), 'url' => route('home')],
                    ['name' => $brand->getNameFa(), 'url' => route('brands.show', $brand)],
                ])],
            )]);
    }
};
?>

<div class="space-y-3 md:space-y-6">
    <nav aria-label="مسیر صفحه" class="text-sm text-ink-500 max-md:hidden">
        <ol class="flex flex-wrap items-center gap-1">
            <li><a href="{{ route('home') }}" wire:navigate class="hover:text-primary-700">خانه</a></li>
            <li aria-hidden="true">/</li>
            <li aria-current="page" class="text-ink-900">{{ $brand->getNameFa() }}</li>
        </ol>
    </nav>

    <x-content::banners place="brand" :place-id="$brand->getId()" :priority="true" />

    {{-- No box around the brand header, like the brand tiles (owner, 2026-11-27). --}}
    <header class="flex flex-col gap-4 md:flex-row md:items-start">
        @if ($brand->getLogo())
            <x-media::picture :media="$brand->getLogo()" slot-name="brand-logo" :alt="'لوگوی '.$brand->getNameFa()" :priority="true" class="size-16 shrink-0 rounded-card object-contain md:size-20 xl:size-24" />
        @endif
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                <h1 class="max-md:sr-only text-2xl font-bold text-ink-900 xl:text-3xl">{{ $brand->getNameFa() }}</h1>
                @if ($brand->getNameEn())
                    <span dir="ltr" class="text-ink-500">{{ $brand->getNameEn() }}</span>
                @endif
            </div>
            @if ($brand->getCountryName())
                <p class="mt-2 text-sm text-ink-500">کشور: {{ $brand->getCountryName() }}</p>
            @endif
        </div>
    </header>

    <livewire:catalog::product-listing :brand-id="$brand->getId()" />

    {{-- The description under the products, as on category and tag pages, so shoppers reach the products first (owner, 2026-12-25). --}}
    @if ($brand->getDescription())
        <div class="page-content max-w-3xl border-t border-line-200 pt-6">{!! \App\Modules\Catalog\Support\DescriptionHtml::toHtml($brand->getDescription()) !!}</div>
    @endif
</div>
