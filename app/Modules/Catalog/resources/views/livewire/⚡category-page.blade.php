<?php

use App\Modules\Seo\Support\StructuredData;
use App\Modules\Seo\Support\SeoText;
use App\Modules\Seo\Data\SeoMeta;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Subcategory;
use App\Modules\Catalog\Models\Tag;
use Livewire\Component;

/**
 * Category page (roadmap B5, B9.3), also a subcategory's page (owner, 2026-11-15: /categories/{category}/{subcategory},
 * subcategories in their own table): breadcrumb, placed banners, title, a swipeable row of its subcategories as text chips, the open one
 * marked (no box for the category itself: this page is it; owner, 2026-11-30), the product list (a category lists
 * its subcategories' products too, filtered by tag in «نیاز و ترکیب»), and under it the description, folded, ending in
 * a «خرید بر اساس نیاز» line of the concern tags its products for sale carry (owner, 2026-12-10), then a «راهنماها»
 * line of the guides whose hub it is (owner, 2026-12-15).
 * Found only while the category, and the subcategory, are active.
 */
new class extends Component
{
    public Category $category;

    public ?Subcategory $subcategory = null;

    public function mount(string $slug, ?string $subcategorySlug = null): void
    {
        $category = Category::query()->where(Category::COLUMN_SLUG, $slug)->firstOrFail();
        abort_unless($category->isShownOnStorefront(), 404);
        $this->category = $category;

        if ($subcategorySlug !== null) {
            $subcategory = Subcategory::query()
                ->where(Subcategory::COLUMN_CATEGORY_ID, $category->getId())
                ->where(Subcategory::COLUMN_SLUG, $subcategorySlug)
                ->firstOrFail();
            abort_unless($subcategory->isActive(), 404);
            $this->subcategory = $subcategory->setRelation('category', $category);
        }
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        $page = $this->subcategory ?? $this->category;

        return $this->view([
            'page' => $page,
            // Only subcategories with at least one product for sale (owner, 2026-11-15).
            'subcategories' => $this->category->subcategories()->active()->withProductsForSale()->get(),
            'needTags' => Tag::query()->needsAmong(fn ($products) => $this->subcategory instanceof Subcategory
                ? $products->inSubcategory($this->subcategory->getId())
                : $products->inCategory($this->category->getId()))->get(),
        ])->title($page->getSeoTitle() ?? $page->getNameFa())
            ->layoutData(['seo' => $this->seo($page)]);
    }

    /**
     * Description and BreadcrumbList JSON-LD (roadmap S38); no share image, categories have none (owner, 2026-12-03). Kept out of search results while it
     * has no product for sale: an empty list is thin content to Google (owner, 2026-12-02).
     */
    private function seo(Category|Subcategory $page): SeoMeta
    {
        $trail = [
            ['name' => (string) config('app.display_name'), 'url' => route('home')],
            ['name' => $this->category->getNameFa(), 'url' => $this->category->url()],
        ];

        if ($this->subcategory instanceof Subcategory) {
            $trail[] = ['name' => $this->subcategory->getNameFa(), 'url' => $this->subcategory->url()];
        }

        return new SeoMeta(
            description: SeoText::description($page->getSeoDescription(), $page->getDescription(), 'خرید آنلاین '.$page->getNameFa().' در هوتانا.'),
            noindex: ! $page->newQuery()->whereKey($page->getKey())->withProductsForSale()->exists(),
            structuredData: [StructuredData::breadcrumbs($trail)],
        );
    }
};
?>

<div class="space-y-3 md:space-y-6">
    <nav aria-label="مسیر صفحه" class="text-sm text-ink-500 max-md:hidden">
        <ol class="flex flex-wrap items-center gap-1">
            <li><a href="{{ route('home') }}" wire:navigate class="hover:text-primary-700">خانه</a></li>
            @if ($subcategory)
                <li aria-hidden="true">/</li>
                <li><a href="{{ $category->url() }}" wire:navigate class="hover:text-primary-700">{{ $category->getNameFa() }}</a></li>
            @endif
            <li aria-hidden="true">/</li>
            <li aria-current="page" class="text-ink-900">{{ $page->getNameFa() }}</li>
        </ol>
    </nav>

    {{-- Banners placed on this category or subcategory (S14). Categories have no images of their own (owner, 2026-12-03). --}}
    <x-content::banners :place="$subcategory ? \App\Modules\Content\Enums\BannerPlace::Subcategory : \App\Modules\Content\Enums\BannerPlace::Category" :place-id="$page->getId()" :priority="true" />

    <h1 class="max-md:sr-only text-2xl font-bold text-ink-900 xl:text-3xl">{{ $page->getNameFa() }}</h1>

    {{-- The subcategories as a swipeable row of chips; the open one is marked (owner, 2026-11-15). --}}
    @if ($subcategories->isNotEmpty())
        <nav aria-label="زیردسته‌ها" class="relative -mx-4 md:mx-0" x-data="slider({ slidesPerView: 'auto', spaceBetween: 8 })">
            <div x-ref="slider" class="swiper px-4! md:px-0!">
                <ul class="swiper-wrapper">
                    @foreach ($subcategories as $box)
                        @php($isOpen = $box->setRelation('category', $category)->getId() === $subcategory?->getId())
                        <li wire:key="subcategory-{{ $box->getId() }}" class="swiper-slide w-auto!">
                            <a
                                href="{{ $box->url() }}"
                                wire:navigate
                                @if ($isOpen) aria-current="page" @endif
                                @class([
                                    'flex h-11 items-center rounded-full border px-4 text-sm whitespace-nowrap select-none focus-visible:outline-2 focus-visible:outline-primary-700',
                                    'border-primary-700 bg-primary-700 font-bold text-white' => $isOpen,
                                    'border-line-200 bg-card text-ink-900 hover:border-primary-300 hover:text-primary-700' => ! $isOpen,
                                ])
                            >
                                {{ $box->getNameFa() }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
            <x-content::slider-arrows previous="زیردسته‌های قبلی" next="زیردسته‌های بعدی" />
        </nav>
    @endif

    @if ($subcategory)
        <livewire:catalog::product-listing :subcategory-id="$subcategory->getId()" :key="'listing-subcategory-'.$subcategory->getId()" />
    @else
        <livewire:catalog::product-listing :category-id="$category->getId()" :key="'listing-category-'.$category->getId()" />
    @endif

    {{-- The description (its own H2s, links to the subcategories) under the products, so shoppers reach them first; folded
         to five lines, all of it in the HTML for search engines (owner, 2026-12-06). The concern tags close it: shoppers
         filter by tag above, and the tag pages keep their links (owner, 2026-12-10). --}}
    @if ($page->getDescription() || $needTags->isNotEmpty())
        <x-catalog::collapsible-description
            wire:key="description-{{ $subcategory ? 'subcategory-'.$subcategory->getId() : 'category-'.$category->getId() }}"
            :description="$page->getDescription()"
            :lines="5"
            class="border-t border-line-200 pt-6"
        >
            <x-catalog::related-tags :tags="$needTags" label="خرید بر اساس نیاز" class="mt-4" />
        </x-catalog::collapsible-description>
    @endif

    {{-- The guides that lead here, always in sight (owner, 2026-12-15). --}}
    <x-content::hub-guides
        :type="$subcategory ? \App\Modules\Content\Enums\PageHubType::Subcategory : \App\Modules\Content\Enums\PageHubType::Category"
        :id="$page->getId()"
        wire:key="guides-{{ $subcategory ? 'subcategory-'.$subcategory->getId() : 'category-'.$category->getId() }}"
    />
</div>
