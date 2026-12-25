<?php

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Queries\ProductNeighbours;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * «محصولات مرتبط» (same subcategory, else its category) and «از همین برند» under the product page (owner, 2026-11-29).
 * They come with the page's first HTML (owner, 2026-12-03), not on scroll, so search engines follow the links between
 * products; the rails are one Meilisearch multi-search. A rail with nothing to show leaves no trace.
 */
new class extends Component
{
    #[Locked]
    public int $productId;

    /**
     * @return array{related: Collection<int, Product>, brand: Collection<int, Product>}
     */
    #[Computed]
    public function rails(): array
    {
        $product = Product::query()->active()->find($this->productId);

        if ($product === null) {
            return ['related' => new Collection, 'brand' => new Collection];
        }

        $rails = app(ProductNeighbours::class)->for($product);

        return ['related' => $rails['related'], 'brand' => $rails['brand']];
    }

    /**
     * «مشاهده بیشتر» of each rail (owner, 2026-11-30): the product's subcategory page, and its brand's page (owner,
     * 2026-12-06: the indexable /brands/{slug}, not the noindex list filtered by the brand).
     *
     * @return array{related: string|null, brand: string|null}
     */
    #[Computed]
    public function moreLinks(): array
    {
        $product = Product::query()->with(['primarySubcategory.category', 'brand'])->find($this->productId);

        return [
            'related' => $product?->getPrimarySubcategory()?->url(),
            'brand' => $product?->getBrand()?->isActive() === true ? route('brands.show', $product->getBrand()->getSlug()) : null,
        ];
    }
};
?>

<div class="space-y-8">
    @if ($this->rails['related']->isNotEmpty())
        <x-catalog::product-rail id="related-products" title="محصولات مرتبط" :products="$this->rails['related']" :more-href="$this->moreLinks['related']" list-id="pdp_related" />
    @endif
    @if ($this->rails['brand']->isNotEmpty())
        <x-catalog::product-rail id="brand-products" title="از همین برند" :products="$this->rails['brand']" :more-href="$this->moreLinks['brand']" list-id="pdp_brand" />
    @endif
</div>
