{{--
    A titled row of product cards under the product page (related, same brand, recently viewed): a Swiper slider with
    side arrows, about 2 cards on a phone (the next one peeks), 3 on a tablet, 5 on a wide screen. Every row shows at
    most 6 products (owner, 2026-11-30); with $moreHref, «مشاهده بیشتر» leads to the rest.
    $listId names the row for GA4 (owner, 2026-12-26): view_item_list once it comes on screen, select_item on a card.
    <x-catalog::product-rail id="related-products" title="محصولات مرتبط" :products="$products" :more-href="$url" list-id="pdp_related" />
--}}
@use('App\Modules\Catalog\Support\AnalyticsItems')

@props(['id', 'title', 'products', 'moreHref' => null, 'listId' => null])

@php
    $products = $products->take(6);
    $viewItemList = filled(config('services.google_tag_manager.container_id')) && $listId !== null
        ? ['name' => 'view_item_list', 'params' => ['item_list_id' => $listId, 'item_list_name' => $listId, 'items' => $products->values()->map(fn ($product, int $index): array => AnalyticsItems::fromProduct($product, extra: ['item_list_id' => $listId, 'item_list_name' => $listId, 'index' => $index]))->all()]]
        : null;
@endphp

<section aria-labelledby="{{ $id }}" @if ($viewItemList) x-data x-intersect.once="$dispatch('analytics', @js($viewItemList))" @endif>
    <div class="mb-3 flex min-h-11 items-center justify-between gap-3">
        <h2 id="{{ $id }}" class="text-lg font-bold text-ink-900">{{ $title }}</h2>
        @if ($moreHref !== null)
            <a href="{{ $moreHref }}" wire:navigate.hover class="flex min-h-11 items-center gap-1 text-sm font-bold text-primary-700 hover:underline">
                مشاهده بیشتر
                <x-heroicon-s-chevron-left class="size-4" />
            </a>
        @endif
    </div>
    <div class="relative" wire:ignore x-data="slider({ slidesPerView: 2.15, spaceBetween: 12, breakpoints: { 768: { slidesPerView: 3, spaceBetween: 16 }, 1280: { slidesPerView: 5, spaceBetween: 16 } } })">
        <div x-ref="slider" class="swiper">
            <ul class="swiper-wrapper">
                @foreach ($products as $product)
                    <li wire:key="{{ $id }}-{{ $product->getId() }}" class="swiper-slide h-auto! w-[45%] md:w-[calc((100%-32px)/3)] xl:w-[calc((100%-64px)/5)]">
                        <x-catalog::product-card :product="$product" :list-id="$listId" :list-index="$loop->index" />
                    </li>
                @endforeach
            </ul>
        </div>
        <x-content::slider-arrows previous="محصولات قبلی" next="محصولات بعدی" />
    </div>
</section>
