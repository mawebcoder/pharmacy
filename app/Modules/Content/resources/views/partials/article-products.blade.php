{{-- An article's featured products for sale, as product cards (owner, 2026-12-15): two per row on a phone, three from
     tablets up. Used by the static page where its text says [[products]], else after the text. --}}
@if ($products->isNotEmpty())
    <section aria-labelledby="article-products" class="mt-8">
        <h2 id="article-products" class="mb-3 text-lg font-bold text-ink-900">محصولات این راهنما</h2>
        <ul class="grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-4">
            @foreach ($products as $product)
                <li wire:key="article-product-{{ $product->getId() }}">
                    <x-catalog::product-card :product="$product" list-id="guide_products" :list-index="$loop->index" />
                </li>
            @endforeach
        </ul>
    </section>
@endif
