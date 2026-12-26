{{--
    Product card (roadmap B9.4), shaped like the owner's reference shop (owner, 2026-11-14/15: about 230 × 310 px): a
    photo contained on a white well inset from the card's edges, one corner badge («زودمصرف» always when flagged, with a
    strip saying why it is discounted), then the name (2 lines), the price
    (old price and discount on a second line when on sale) and the cart row (the square «+», then the quantity bar).
    Every part has a fixed height, so a card is as tall on the home page as in a list or after an add (owner,
    2026-11-15), whatever its width or sale. The brand's name above the product's (owner, 2026-11-30). The whole card links to the
    product; only the heart and the cart row act on their own (owner, 2026-11-15: no quick view on cards).
    <x-catalog::product-card :product="$product" />  (product with media and active variants loaded: ProductListing::CARD_RELATIONS)
    :href overrides the product link, e.g. to record clicks from search results.
    :priority="true" loads the photo at once (first row of a list, above the fold: the page's largest paint); :eager="true"
    loads it with the page at normal priority (a home rail on the first screen).
    :list-id and :list-index name the list and the place, for GA4 select_item when the card is clicked (owner, 2026-12-11).
    :hidden-benefit-ids leaves out the «کاربرد» values the list is filtered by (owner, 2026-12-25).
--}}
@props(['product', 'href' => null, 'priority' => false, 'eager' => false, 'listId' => null, 'listIndex' => null, 'hiddenBenefitIds' => []])

@use('App\Modules\Catalog\Support\AnalyticsItems')
@use('App\Modules\Catalog\Support\ProductCardData')
@use('App\Modules\Shared\Support\PersianDigits')

@php
    $card = ProductCardData::for($product, $hiddenBenefitIds);
    $selectItem = filled(config('services.google_tag_manager.container_id')) && $listId !== null
        ? ['name' => 'select_item', 'params' => ['item_list_id' => $listId, 'item_list_name' => $listId, 'items' => [AnalyticsItems::fromProduct($product, extra: array_filter(['item_list_id' => $listId, 'item_list_name' => $listId, 'index' => $listIndex], fn ($value) => $value !== null))]]]
        : null;
    $badgeClasses = [
        'near-expiry' => 'bg-warning-500 text-ink-900',
        'new' => 'bg-ink-900 text-card',
    ];
@endphp

<article {{ $attributes->class('group relative flex h-full flex-col overflow-hidden rounded-card border border-line-200 bg-card transition-colors duration-200 ease-out hover:border-primary-700 motion-reduce:transition-none') }}>
    <div class="relative mx-2.5 mt-2.5 h-24 overflow-hidden rounded-lg bg-media md:mx-3 md:mt-3 md:h-32">
        @if ($product->getMainImage())
            <x-media::picture :media="$product->getMainImage()" slot-name="product-card" :alt="$product->getNameFa()" :priority="$priority" :eager="$eager" class="size-full object-contain p-2" />
        @else
            <div class="grid size-full place-items-center bg-surface-50 text-ink-500" aria-hidden="true">
                <x-heroicon-s-photo class="size-10" />
            </div>
        @endif

        @if ($card->badge)
            <span @class(['absolute start-2 top-2 rounded-full px-2 text-xs leading-6 font-bold', $badgeClasses[$card->badgeTone] ?? ''])>{{ $card->badge }}</span>
        @endif

        {{-- Why it is discounted (owner, 2026-11-17), inside the photo well so every card keeps the same height. --}}
        @if ($card->nearExpiry)
            <p class="absolute inset-x-0 bottom-0 bg-warning-500/90 px-2 text-center text-[11px] leading-5 font-medium text-ink-900">انقضای نزدیک؛ دلیل تخفیف</p>
        @endif

        <x-catalog::wishlist-button :product-id="$product->getId()" class="absolute end-2 top-2" />
    </div>

    <div class="flex flex-1 flex-col gap-0.5 p-2.5 md:p-3">
        {{-- The brand, and at the row's other end the rating from the comments' stars, without how many rated (owner, 2026-12-26). --}}
        <div class="flex h-5 items-center justify-between gap-2 text-xs leading-5">
            <p class="min-w-0 truncate text-ink-500">{{ $product->getBrand()?->getNameFa() }}</p>
            @if ($card->ratingCount > 0)
                <p class="flex shrink-0 items-center gap-0.5 text-ink-900" aria-label="امتیاز {{ PersianDigits::toPersian(number_format($card->ratingAverage, 1, '٫', '')) }} از ۵">
                    <x-heroicon-s-star class="size-3.5 text-warning-500" aria-hidden="true" />
                    <span aria-hidden="true">{{ PersianDigits::toPersian(number_format($card->ratingAverage, 1, '٫', '')) }}</span>
                </p>
            @endif
        </div>
        <h3 class="line-clamp-2 h-10 text-sm leading-5 text-ink-900">
            <a href="{{ $href ?? route('products.show', $product) }}" @unless ($href) wire:navigate.hover @endunless @if ($selectItem) x-data x-on:click="$dispatch('analytics', @js($selectItem))" @endif class="after:absolute after:inset-0 focus-visible:outline-none after:focus-visible:rounded-card after:focus-visible:outline-2 after:focus-visible:outline-primary-700">
                {{ $product->getNameFa() }}
            </a>
        </h3>

        {{--
            «کاربرد» (owner, 2026-12-25): each value a badge, on one row of fixed height on every card, empty when there is
            none. Badges that do not fit are hidden behind a «…» badge, and all of them show in a tooltip on hover, or on a
            tap on phones; only then does the row sit above the card's link, so a tap on a row that fits opens the product.
            The tooltip lists them one per line above the row, scrolling when the card has no room for all; it never lingers, and a tap elsewhere only closes it (resources/js/components/benefit-badges.js).
        --}}
        @php
            $benefitBadge = 'inline-flex h-5 shrink-0 items-center rounded-full bg-primary-50 px-2 text-xs whitespace-nowrap text-primary-700';
        @endphp
        <div class="relative h-5" @if ($card->benefits !== []) x-data="benefitBadges" x-on:resize.window.debounce.150ms="measure()" x-on:pointerenter="hover($event)" x-on:pointerleave="leave($event)" x-on:click.outside="close()" x-on:scroll.window.passive="close()" x-on:keydown.escape="close()" @endif>
            @if ($card->benefits !== [])
                <div x-ref="row" x-on:click="tap($event)" x-on:keydown.enter="tap($event)" x-bind:class="truncated && 'relative z-10 cursor-help'" x-bind:tabindex="truncated ? 0 : -1" class="flex h-5 gap-1 overflow-hidden">
                    @foreach ($card->benefits as $benefit)
                        <span data-benefit @class([$benefitBadge, 'min-w-0 shrink truncate' => $loop->first])>{{ $benefit }}</span>
                    @endforeach
                    <span x-show="truncated" x-cloak class="{{ $benefitBadge }}" aria-hidden="true">…</span>
                </div>
                <div x-show="open" x-cloak x-transition.opacity x-on:click="close()" x-bind:style="{ maxHeight }" role="tooltip" class="absolute inset-x-0 bottom-full z-20 mb-2 flex flex-col rounded-xl border border-line-200 bg-card p-3 shadow-lg">
                    <p class="mb-1.5 text-xs font-medium text-ink-500">کاربرد</p>
                    <ul class="min-h-0 space-y-1 overflow-y-auto overscroll-contain">
                        @foreach ($card->benefits as $benefit)
                            <li class="flex items-start gap-2 text-xs leading-5 text-ink-900">
                                <span class="mt-2 size-1.5 shrink-0 rounded-full bg-primary-600" aria-hidden="true"></span>
                                {{ $benefit }}
                            </li>
                        @endforeach
                    </ul>
                    <span class="absolute start-4 -bottom-1.5 size-3 rotate-45 border-e border-b border-line-200 bg-card" aria-hidden="true"></span>
                </div>
            @endif
        </div>

        {{-- Same height with or without a haraj or the cart row: the two-line price area, then the 44 px cart row. --}}
        <div class="mt-auto space-y-2 pt-2">
            <div class="h-11">
                @if ($card->price !== null && $card->inStock)
                    <x-ui.price :price="$card->price" :old="$card->oldPrice" size="card" />
                @else
                    <span class="text-sm text-ink-500">ناموجود</span>
                @endif
            </div>
            @if ($card->price !== null && $card->inStock && $card->variantId !== null && $product->isSellableType() && ! $product->requiresPrescription())
                <x-cart::add-button :variant-id="$card->variantId" :label="$product->getNameFa()" card />
            @elseif (! $card->inStock && $product->isSellableType() && ! $product->requiresPrescription() && app(\App\Modules\Settings\Queries\StoreSettings::class)->offersStockAlerts())
                {{-- Out of stock: «خبرم کن» in the cart row's place (owner, 2026-12-02). --}}
                <x-catalog::stock-alert-button :product-id="$product->getId()" />
            @else
                <div class="h-11" aria-hidden="true"></div>
            @endif
        </div>
    </div>
</article>
