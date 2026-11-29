{{-- «بازدیدهای اخیر» (S13): see App\Modules\Catalog\Livewire\RecentlyViewed. Records this product, then asks for the
     earlier ones when the rail comes near the screen; nothing shows without any. --}}
<div x-data x-init="$store.recentlyViewed.add({{ $productId }})" x-intersect.once.margin.300px="$wire.show($store.recentlyViewed.ids)">
    @if ($products->isNotEmpty())
        <x-catalog::product-rail id="recently-viewed" title="بازدیدهای اخیر" :products="$products" />
    @endif
</div>
