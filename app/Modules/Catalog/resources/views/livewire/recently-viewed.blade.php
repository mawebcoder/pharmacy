{{-- «بازدیدهای اخیر» (S13): see App\Modules\Catalog\Livewire\RecentlyViewed. Records this product (none on the home
     page), then asks for the earlier ones when the rail comes near the screen; nothing shows without any. On the home
     page a visitor with viewed products sees a placeholder of the rail's height until then, so the page does not jump.
     GA4 names the rail pdp_recent under a product, home_recent on the home page (owner, 2026-12-26). --}}
<div x-data @if ($productId > 0) x-init="$store.recentlyViewed.add({{ $productId }})" @endif x-intersect.once.margin.300px="$wire.show($store.recentlyViewed.ids)">
    @if ($productId === 0 && ! $asked)
        <div x-cloak x-show="$store.recentlyViewed.ids.length > 0" class="h-[330px] md:h-[368px] animate-pulse rounded-card bg-line-200/40" aria-hidden="true"></div>
    @elseif ($products->isNotEmpty())
        <x-catalog::product-rail id="recently-viewed" :title="$title ?? 'بازدیدهای اخیر'" :products="$products" :list-id="$productId > 0 ? 'pdp_recent' : 'home_recent'" />
    @endif
</div>
