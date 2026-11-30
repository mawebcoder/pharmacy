<?php

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Queries\ProductNeighbours;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * «محصولات مرتبط» (same subcategory, else its category) and «از همین برند» under the product page (owner, 2026-11-29), loaded like the
 * home widgets: nothing is queried until the visitor scrolls to within 300 px, and a placeholder of about their height
 * holds the place until then. A rail with nothing to show leaves no trace.
 */
new class extends Component
{
    #[Locked]
    public int $productId;

    public bool $ready = false;

    public function load(): void
    {
        $this->ready = true;
    }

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
     * «مشاهده بیشتر» of each rail (owner, 2026-11-30): the product's subcategory page, and the product list filtered by
     * its brand.
     *
     * @return array{related: string|null, brand: string|null}
     */
    #[Computed]
    public function moreLinks(): array
    {
        $product = Product::query()->with('primarySubcategory.category')->find($this->productId);

        return [
            'related' => $product?->getPrimarySubcategory()?->url(),
            'brand' => $product?->getBrandId() === null ? null : route('products.index', ['brand' => [$product->getBrandId()]]),
        ];
    }
};
?>

<div class="space-y-8">
    @if ($ready)
        @if ($this->rails['related']->isNotEmpty())
            <x-catalog::product-rail id="related-products" title="محصولات مرتبط" :products="$this->rails['related']" :more-href="$this->moreLinks['related']" />
        @endif
        @if ($this->rails['brand']->isNotEmpty())
            <x-catalog::product-rail id="brand-products" title="از همین برند" :products="$this->rails['brand']" :more-href="$this->moreLinks['brand']" />
        @endif
    @else
        {{-- Same height as a home collection rail with its heading. --}}
        <div x-intersect.once.margin.300px="$wire.load()" class="h-[330px] animate-pulse rounded-card bg-line-200/40 md:h-[368px]" aria-hidden="true"></div>
    @endif
</div>
