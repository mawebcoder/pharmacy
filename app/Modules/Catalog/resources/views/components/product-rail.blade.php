{{--
    A titled row of product cards under the product page (related, same brand, recently viewed): a Swiper slider with
    side arrows, about 2 cards on a phone (the next one peeks), 3 on a tablet, 5 on a wide screen. No «مشاهده بیشتر».
    <x-catalog::product-rail id="related-products" title="محصولات مرتبط" :products="$products" />
--}}
@props(['id', 'title', 'products'])

<section aria-labelledby="{{ $id }}">
    <h2 id="{{ $id }}" class="mb-3 text-lg font-bold text-ink-900">{{ $title }}</h2>
    <div class="relative" wire:ignore x-data="slider({ slidesPerView: 2.15, spaceBetween: 12, breakpoints: { 768: { slidesPerView: 3, spaceBetween: 16 }, 1280: { slidesPerView: 5, spaceBetween: 16 } } })">
        <div x-ref="slider" class="swiper">
            <ul class="swiper-wrapper">
                @foreach ($products as $product)
                    <li wire:key="{{ $id }}-{{ $product->getId() }}" class="swiper-slide h-auto! w-[45%] md:w-[calc((100%-32px)/3)] xl:w-[calc((100%-64px)/5)]">
                        <x-catalog::product-card :product="$product" />
                    </li>
                @endforeach
            </ul>
        </div>
        <x-content::slider-arrows previous="محصولات قبلی" next="محصولات بعدی" />
    </div>
</section>
