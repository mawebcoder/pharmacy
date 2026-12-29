<?php

use App\Modules\Catalog\Support\AnalyticsItems;
use App\Modules\Catalog\Support\ProductSeo;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Models\Tag;
use App\Modules\Settings\Queries\Pharmacists;
use App\Modules\Settings\Queries\StoreSettings;
use App\Modules\Shared\Livewire\Concerns\SendsAnalyticsEvents;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Product page (roadmap B5 /products/{slug}, B9.5; layout built ahead of S13 by the owner, 2026-11-14): gallery with
 * swipe, thumbnails, hover and full-screen zoom; info (brand, name, badges, the first five attributes); a buy box with the SKU
 * picker (only when there is more than one SKU), price, shelf-life guarantee, stock, delivery time and shipping estimate («ارسال و تحویل»), add to cart, sticky on desktop
 * and repeated as a bottom bar on phones and tablets once scrolled past; tabs that show one section at a time
 * (description, «مشخصات» with every attribute, ingredients, usage, side effects, drug interactions, warnings,
 * questions); «سؤال خود را اینجا بپرسید» in the buy box (WhatsApp or Telegram from «تنظیمات فروشگاه», after a confirmation). A SKU with its own photo
 * (S13) puts it first in the gallery while picked. Below, loaded as they come near the screen: «محصولات مرتبط» (same
 * subcategory), «از همین برند», then «بازدیدهای اخیر» (owner, 2026-11-29). Beside the name, share (its short link) and
 * the heart. Only active products and SKUs are shown.
 */
new class extends Component
{
    use SendsAnalyticsEvents;

    public Product $product;

    public int $variantId = 0;

    public function mount(string $slug): void
    {
        $this->product = Product::query()
            ->active()
            ->with(['brand', 'primaryCategory', 'primarySubcategory', 'media', 'faqs', 'tags' => fn ($tags) => $tags->orderBy(Tag::COLUMN_SORT)->orderBy('tags.'.Tag::COLUMN_ID), 'attributeValues.attribute', 'variants' => fn ($variants) => $variants->where(ProductVariant::COLUMN_IS_ACTIVE, true), 'variants.media'])
            ->where(Product::COLUMN_SLUG, $slug)
            ->firstOrFail();
        $this->variantId = $this->product->getDefaultVariant()?->getId() ?? 0;
        $this->sendViewItem();
    }

    /**
     * Only the product's own active SKUs can be picked; anything else returns to the default.
     */
    public function updatedVariantId(): void
    {
        if ($this->selectedVariant()?->getId() !== $this->variantId) {
            $this->variantId = $this->product->getDefaultVariant()?->getId() ?? 0;
        }

        unset($this->selectedVariant);
        $this->sendViewItem();
    }

    /**
     * GA4 view_item (owner, 2026-12-11): the product with the picked SKU, on opening and on picking another SKU.
     * Livewire restores the product without its relations on a SKU pick, so brand and categories are loaded again.
     */
    private function sendViewItem(): void
    {
        $this->product->loadMissing(['brand', 'primaryCategory', 'primarySubcategory']);
        $item = AnalyticsItems::fromProduct($this->product, $this->selectedVariant);

        $this->sendAnalyticsEvent('view_item', ['currency' => AnalyticsItems::CURRENCY, 'value' => AnalyticsItems::value([$item]), 'items' => [$item]]);
    }

    #[Computed]
    public function selectedVariant(): ?ProductVariant
    {
        $variant = $this->product->getVariants()->first(fn (ProductVariant $variant): bool => $variant->getId() === $this->variantId)
            ?? $this->product->getDefaultVariant();

        return $variant?->setRelation('product', $this->product);
    }

    public function render(StoreSettings $settings, Pharmacists $pharmacists): \Illuminate\Contracts\View\View
    {
        return $this->view([
            'pharmacist' => $pharmacists->responsible(),
            // «خبرم کن» on an out-of-stock product while the admin offers it (owner, 2026-12-02).
            'offersStockAlerts' => $settings->offersStockAlerts(),
            // The product's own months replace the store's, lower or higher; 0 means it has no expiry (owner, 2026-12-19).
            'expiryGuaranteeMonths' => $this->product->getMinShelfLifeMonths() ?? $settings->expiryGuaranteeMonths(),
            'chatMessage' => $settings->productChatMessage(
                $this->product->getNameFa(),
                $this->product->getVariants()->count() > 1 ? $this->selectedVariant?->getTitleFa() : null,
                route('products.show', $this->product->getSlug()),
            ),
        ])->title($this->product->getSeoTitle() ?? $this->product->getNameFa())
            ->layoutData(['seo' => ProductSeo::meta($this->product, $this->selectedVariant)]);
    }
};
?>

@use('App\Modules\Catalog\Enums\StockStatus')
@use('App\Modules\Shared\Support\PersianDigits')

@php
    $category = $product->getPrimaryCategory();
    // Breadcrumb: the category, then the main subcategory when there is one (owner, 2026-11-15).
    $subcategory = $product->getPrimarySubcategory()?->setRelation('category', $category);
    $trail = array_values(array_filter([$category, $subcategory]));
    $variants = $product->getVariants();
    $variant = $this->selectedVariant;
    $skuPhoto = $variant?->getPhoto();
    $images = array_values(array_filter([$skuPhoto, ...$product->images($product::IMAGE_GALLERY)]));
    $isRx = $product->requiresPrescription() || ! $product->isSellableType();
    // Every attribute not deleted: first those in the product's own order, then the rest in the attributes' order (values in theirs).
    // The top box shows the first five, «مشخصات» all of them with the pack size of a single SKU and the brand's country
    // (owner, 2026-12-18).
    $attributeRank = array_flip($product->getAttributeOrder());
    $sortKey = fn ($value): array => [$attributeRank[$value->getAttributeModel()->getId()] ?? PHP_INT_MAX, $value->getAttributeModel()->getSort(), $value->getAttributeModel()->getId(), $value->getSort(), $value->getId()];
    $attributeRows = $product->getAttributeValues()
        ->filter(fn ($value): bool => $value->getAttributeModel()?->trashed() === false)
        ->sort(fn ($a, $b): int => $sortKey($a) <=> $sortKey($b))
        ->groupBy(fn ($value): int => $value->getAttributeModel()->getId())
        ->map(fn ($values): array => [$values->first()->getAttributeModel()->getNameFa(), $values->map->getValueFa()->join('، ')])
        ->values();
    $keyAttributes = $attributeRows->take(5);
    $specs = array_values(array_filter([
        ...$attributeRows->all(),
        $variants->count() === 1 && filled($variant?->getTitleFa()) ? ['اندازه بسته', $variant->getTitleFa()] : null,
        $product->getBrand()?->getCountryName() ? ['کشور برند', $product->getBrand()->getCountryName()] : null,
    ]));
    $texts = array_filter([
        'description' => ['توضیحات', $product->getDescription()],
        'ingredients' => ['ترکیبات', $product->getIngredients()],
        'usage' => ['نحوه مصرف', $product->getUsage()],
        'side-effects' => ['عوارض جانبی', $product->getSideEffects()],
        'interactions' => ['تداخلات دارویی', $product->getInteractions()],
        'warnings' => ['هشدارها', $product->getWarnings()],
    ], fn (array $tab): bool => filled($tab[1]));
    $textTabs = array_map(fn (array $tab): string => $tab[0], $texts);
    $tabs = array_slice($textTabs, 0, isset($textTabs['description']) ? 1 : 0, true)
        + ($specs !== [] ? ['specs' => 'مشخصات'] : [])
        + $textTabs
        + ($product->getFaqs()->isNotEmpty() ? ['questions' => 'پرسش‌ها'] : []);
    $firstTab = array_key_first($tabs);
@endphp

<div class="space-y-6 pb-20 xl:pb-0" x-data="{ pastBuyBox: false, phone: window.matchMedia('(max-width: 767px)').matches }" x-init="window.matchMedia('(max-width: 767px)').addEventListener('change', (event) => (phone = event.matches))">
    <nav aria-label="مسیر صفحه" class="text-sm text-ink-500">
        <ol class="flex flex-wrap items-center gap-1">
            <li><a href="{{ route('home') }}" wire:navigate class="hover:text-primary-700">خانه</a></li>
            @foreach ($trail as $node)
                <li aria-hidden="true">/</li>
                <li><a href="{{ $node->url() }}" wire:navigate class="hover:text-primary-700">{{ $node->getNameFa() }}</a></li>
            @endforeach
            <li aria-hidden="true">/</li>
            <li aria-current="page" class="line-clamp-1 text-ink-900">{{ $product->getNameFa() }}</li>
        </ol>
    </nav>

    <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-12 xl:gap-8">
        {{-- Gallery: swipe with dots on phones, thumbnails below on tablets, beside (start side) on desktop. --}}
        {{-- Keyed by the SKU photo, so picking a SKU with its own photo rebuilds the gallery with that photo first. --}}
        <div class="min-w-0 xl:col-span-5" wire:ignore wire:key="gallery-{{ $skuPhoto ? 'sku-'.$variant->getId() : 'product' }}" x-data="productGallery({{ count($images) }})">
            @if ($images === [])
                <div class="grid aspect-square place-items-center rounded-card bg-media text-ink-500">
                    <x-heroicon-s-photo class="size-12" />
                </div>
            @else
                <div class="flex flex-col gap-3 xl:flex-row-reverse">
                    <div class="min-w-0 flex-1">
                        <div class="relative">
                        <div x-ref="slider" class="swiper overflow-hidden rounded-card bg-media" tabindex="0" aria-roledescription="گالری" aria-label="تصاویر {{ $product->getNameFa() }}">
                            <ul class="swiper-wrapper">
                                @foreach ($images as $index => $image)
                                    <li class="swiper-slide">
                                        <button type="button" x-on:click="open()" x-on:mousemove="lens($event)" x-on:mouseleave="unlens($event)" class="block aspect-square w-full cursor-zoom-in overflow-hidden" aria-label="نمایش تمام‌صفحه تصویر {{ $index + 1 }}">
                                            <x-media::picture :media="$image" slot-name="pdp-main" :alt="$product->getNameFa()" :priority="$index === 0" class="size-full object-contain transition-transform duration-150 motion-reduce:transition-none" />
                                        </button>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                        @if (count($images) > 1)
                            <span class="pointer-events-none absolute end-3 bottom-3 z-10 rounded-full bg-black/60 px-2 text-xs leading-6 text-white" x-text="counter()" aria-hidden="true"></span>
                        @endif
                        </div>
                        @if (count($images) > 1)
                            <div class="mt-3 flex justify-center gap-2 md:hidden">
                                @foreach ($images as $index => $image)
                                    <button type="button" x-on:click="show({{ $index }})" class="grid size-6 place-items-center" aria-label="تصویر {{ $index + 1 }}" x-bind:aria-current="active === {{ $index }}">
                                        <span class="h-2 rounded-full transition-all" x-bind:class="active === {{ $index }} ? 'w-5 bg-primary-700' : 'w-2 bg-line-300'"></span>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    @if (count($images) > 1)
                        <ul class="scrollbar-none hidden gap-2 overflow-x-auto md:flex xl:max-h-[34rem] xl:flex-col xl:overflow-x-visible xl:overflow-y-auto">
                            @foreach ($images as $index => $image)
                                <li class="shrink-0">
                                    <button type="button" x-on:click="show({{ $index }})" class="block size-16 overflow-hidden rounded-md border-2 bg-media xl:size-20" x-bind:class="active === {{ $index }} ? 'border-primary-700' : 'border-line-200 hover:border-line-300'" aria-label="تصویر {{ $index + 1 }}" x-bind:aria-current="active === {{ $index }}">
                                        <x-media::picture :media="$image" slot-name="cart-thumb" alt="" class="size-full object-contain" />
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                {{-- Full-screen view: swipe, arrows, Escape, tap to zoom. Its large photos load only once it opens. --}}
                <template x-teleport="body">
                    <div x-show="fullscreen" x-cloak x-trap.noscroll="fullscreen" x-on:keydown.escape.window="fullscreen && close()" x-on:keydown.left.window="fullscreen && step(1)" x-on:keydown.right.window="fullscreen && step(-1)" class="fixed inset-0 z-[60] flex flex-col bg-black/95" role="dialog" aria-modal="true" aria-label="تصاویر {{ $product->getNameFa() }}" dir="rtl">
                        <div class="flex items-center justify-between p-3 text-white">
                            <span class="text-sm" x-text="counter()"></span>
                            <button type="button" x-on:click="close()" class="grid size-11 place-items-center rounded-full hover:bg-white/10" aria-label="بستن">
                                <x-heroicon-s-x-mark class="size-6" />
                            </button>
                        </div>
                        <div x-on:touchstart.passive="swipeStart($event)" x-on:touchend="swipeEnd($event)" class="relative flex min-h-0 flex-1 touch-pan-y items-center justify-center overflow-hidden">
                            <template x-if="fullscreen">
                                <div class="size-full">
                                    @foreach ($images as $index => $image)
                                        <div x-show="active === {{ $index }}" class="grid size-full place-items-center bg-media">
                                            <button type="button" x-on:click="toggleZoom($event)" class="size-full transition-transform duration-200 motion-reduce:transition-none" x-bind:class="zoomed ? 'scale-200 cursor-zoom-out' : 'cursor-zoom-in'" aria-label="بزرگ‌نمایی">
                                                <x-media::picture :media="$image" slot-name="pdp-zoom" :alt="$product->getNameFa()" class="size-full object-contain" />
                                            </button>
                                        </div>
                                    @endforeach
                                </div>
                            </template>
                            @if (count($images) > 1)
                                <button type="button" x-on:click="step(-1)" class="absolute start-3 top-1/2 grid size-11 -translate-y-1/2 place-items-center rounded-full bg-black/60 text-white hover:bg-black/80" aria-label="تصویر قبلی">
                                    <x-heroicon-s-chevron-right class="size-6" />
                                </button>
                                <button type="button" x-on:click="step(1)" class="absolute end-3 top-1/2 grid size-11 -translate-y-1/2 place-items-center rounded-full bg-black/60 text-white hover:bg-black/80" aria-label="تصویر بعدی">
                                    <x-heroicon-s-chevron-left class="size-6" />
                                </button>
                            @endif
                        </div>
                    </div>
                </template>
            @endif
        </div>

        {{-- Info --}}
        <div class="min-w-0 space-y-4 xl:col-span-4">
            @if ($product->getBrand())
                <a href="{{ route('brands.show', $product->getBrand()) }}" wire:navigate class="text-sm font-medium text-primary-700 hover:underline">{{ $product->getBrand()->getNameFa() }}</a>
            @endif
            <div class="flex items-start justify-between gap-3">
                <h1 class="text-xl leading-9 font-bold text-ink-900 xl:text-2xl xl:leading-10">{{ $product->getNameFa() }}</h1>
                <div class="flex shrink-0 gap-2">
                    <x-catalog::share-button :product="$product" class="border border-line-200 shadow-none" />
                    <x-catalog::wishlist-button :product-id="$product->getId()" class="border border-line-200 shadow-none" />
                </div>
            </div>
            @if ($product->getNameEn())
                <p dir="ltr" class="text-end text-sm text-ink-500">{{ $product->getNameEn() }}</p>
            @endif

            <ul class="flex flex-wrap gap-2 text-xs font-medium">
                <li class="inline-flex items-center gap-1 rounded-full bg-primary-50 px-2.5 leading-7 text-primary-700"><x-heroicon-s-shield-check class="size-4" />اصالت کالا</li>
                @if ($isRx)
                    <li class="inline-flex items-center gap-1 rounded-full border border-rx-600 px-2.5 leading-6 text-rx-600"><x-heroicon-s-document-text class="size-4" />نسخه‌ای</li>
                @endif
                @if ($variant?->isNearExpiry())
                    <li class="inline-flex items-center gap-1 rounded-full bg-warning-500 px-2.5 leading-7 text-ink-900">زودمصرف</li>
                @endif
                @if ($product->getIrcCode())
                    {{-- Copyable (owner, 2026-11-29): shoppers check the code on the health ministry's lookup. The tap
                         area reaches 44 px above and below the chip without making the row taller. --}}
                    <li x-data="{ copied: false }">
                        <button type="button" x-on:click="$copy(@js($product->getIrcCode())).then((ok) => { copied = ok; setTimeout(() => (copied = false), 2000) })" class="relative inline-flex items-center gap-1 rounded-full border border-line-300 px-2.5 leading-6 text-ink-500 after:absolute after:inset-x-0 after:-inset-y-2.5 hover:border-primary-700 hover:text-primary-700 focus-visible:outline-2 focus-visible:outline-primary-700" aria-label="کپی کد IRC {{ $product->getIrcCode() }}">
                            IRC <bdi dir="ltr" class="select-all">{{ $product->getIrcCode() }}</bdi>
                            <x-heroicon-s-clipboard-document class="size-3.5" x-show="! copied" />
                            <x-heroicon-s-check class="size-3.5 text-primary-700" x-show="copied" x-cloak />
                        </button>
                        <span class="sr-only" role="status" x-text="copied ? 'کد IRC کپی شد' : ''"></span>
                    </li>
                @endif
            </ul>

            {{-- Why it is discounted, with the exact expiry date, whenever the selected SKU's supplier stock is «زودمصرف»
                 (owner, 2026-11-17). --}}
            @if ($variant?->isNearExpiry())
                <p class="flex items-start gap-2 rounded-card border border-warning-500 bg-warning-500/10 p-3 text-sm leading-7 text-ink-900" role="note">
                    <x-heroicon-s-clock class="mt-1 size-5 shrink-0 text-warning-500" />
                    @if ($variant->getExpiryDate())
                        <span><strong>زودمصرف:</strong> تاریخ انقضای این کالا <strong>@jalali($variant->getExpiryDate())</strong> است و به همین دلیل با تخفیف عرضه می‌شود.</span>
                    @else
                        <span><strong>زودمصرف:</strong> تاریخ انقضای این کالا نزدیک است و به همین دلیل با تخفیف عرضه می‌شود.</span>
                    @endif
                </p>
            @endif

            @if ($product->getShortDescription())
                <p class="leading-8 text-ink-900">{{ $product->getShortDescription() }}</p>
            @endif

            @if ($keyAttributes->isNotEmpty())
                <section aria-labelledby="key-attributes">
                    <h2 id="key-attributes" class="mb-2 text-sm font-bold text-ink-900">ویژگی‌های اصلی</h2>
                    <dl class="divide-y divide-line-200 rounded-card border border-line-200 bg-card text-sm">
                        @foreach ($keyAttributes as [$name, $value])
                            <div class="flex gap-3 px-3 py-2">
                                <dt class="w-28 shrink-0 text-ink-500">{{ $name }}</dt>
                                <dd class="text-ink-900">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endif
        </div>

        {{-- Buy box: sticky on desktop. --}}
        <div class="min-w-0 md:col-span-2 xl:col-span-3">
            <div class="space-y-4 rounded-card border border-line-200 bg-card p-4 xl:sticky xl:top-[calc(var(--header-height)+1rem)]" x-intersect:leave="pastBuyBox = $el.getBoundingClientRect().top < 0" x-intersect:enter="pastBuyBox = false">
                @if ($variants->count() > 1)
                    <fieldset>
                        <legend class="mb-2 text-sm font-bold text-ink-900">انتخاب نوع</legend>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($variants as $option)
                                <label wire:key="variant-{{ $option->getId() }}" @class([
                                    'flex min-h-11 cursor-pointer items-center rounded-card border px-3 text-sm has-focus-visible:outline-2 has-focus-visible:outline-primary-700',
                                    'border-2 border-primary-700 bg-primary-50 font-bold text-primary-700' => $option->getId() === $variant?->getId(),
                                    'border-line-300 text-ink-900 hover:border-primary-700' => $option->getId() !== $variant?->getId(),
                                    'opacity-60' => $option->getStockStatus() !== StockStatus::Available,
                                ])>
                                    <input type="radio" name="variant" value="{{ $option->getId() }}" wire:model.live="variantId" class="sr-only">
                                    {{ $option->getTitleFa() }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endif

                @if ($variant)
                    <div class="flex items-end justify-between gap-3">
                        <p @class(['text-sm font-medium', 'text-success-600' => $variant->getStockStatus() === StockStatus::Available, 'text-ink-500' => $variant->getStockStatus() !== StockStatus::Available])>
                            {{ $variant->getStockStatus()->label() }}
                        </p>
                        <x-ui.price :price="$variant->currentPrice()" :old="$variant->compareAtPrice()" size="lg" />
                    </div>
                    {{-- «زودمصرف»: that supplier's stock has a known expiry date, shown (owner, 2026-11-17). Otherwise goods are bought
                         after the order, so no exact date is promised: only the minimum in «ضمانت تاریخ انقضا» (owner, 2026-12-19). --}}
                    @if ($variant->isNearExpiry() && $variant->getExpiryDate())
                        <p class="inline-flex items-center gap-1.5 text-sm text-ink-500">
                            <x-heroicon-s-calendar-days class="size-5 text-warning-500" />
                            تاریخ انقضا: <span class="font-bold text-ink-900">@jalali($variant->getExpiryDate())</span>
                        </p>
                    @endif

                    @if ($isRx)
                        <p class="rounded-card border border-rx-600 bg-card p-3 text-sm leading-7 text-rx-600" role="note">فروش آنلاین این دارو به‌زودی</p>
                    @elseif ($variant->canAddToCart())
                        {{-- On phones the bottom bar is the add-to-cart (owner, 2026-11-15). --}}
                        <x-cart::add-button wire:key="buy-{{ $variant->getId() }}" :variant-id="$variant->getId()" :label="$product->getNameFa().' '.$variant->getTitleFa()" wide class="hidden md:block" />
                    @elseif (! $variant->isInStock() && ! ($product->getDefaultVariant()?->isInStock() ?? false) && $product->isSellableType() && $offersStockAlerts)
                        {{-- «خبرم کن» with the line that a discount is texted too (owner, 2026-12-02). --}}
                        <x-catalog::stock-alert-button wire:key="alert-{{ $product->getId() }}" :product-id="$product->getId()" wide note />
                    @endif

                    {{-- Delivery time and the shipping estimate for the shopper's city (owner, 2026-12-25), so checkout holds no
                         surprise; only for a SKU that can be bought. --}}
                    @if (! $isRx && $variant->canAddToCart())
                        <livewire:checkout::product-delivery :variant-id="$variant->getId()" wire:key="delivery-{{ $variant->getId() }}" />
                    @endif

                    {{-- Expiry guarantee (owner, 2026-12-19): nothing is sent with fewer months to its expiry date than the
                         product's «تضمین اعتبار», else what «تنظیمات فروشگاه» sets (6 by default). One line by the price, the terms
                         behind «شرایط ضمانت» so it doesn't push the price down on phones. Not on a product set to 0 (no expiry
                         date) or a «زودمصرف» SKU, which is sold short-dated on purpose. --}}
                    @if (! $variant->isNearExpiry() && $expiryGuaranteeMonths > 0)
                        <section aria-labelledby="expiry-guarantee" x-data="{ open: false }" class="rounded-card bg-primary-50 p-3 text-sm leading-7 text-ink-900">
                            <h2 id="expiry-guarantee" class="flex items-center gap-1.5 font-bold text-primary-700"><x-heroicon-s-shield-check class="size-5 shrink-0" />ضمانت تاریخ انقضا</h2>
                            <p>این کالا با دست‌کم <strong>{{ PersianDigits::toPersian($expiryGuaranteeMonths) }} ماه</strong> تا تاریخ انقضا ارسال می‌شود.</p>
                            <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-controls="expiry-guarantee-terms" class="inline-flex min-h-11 items-center gap-1 font-medium text-primary-700 hover:underline focus-visible:outline-2 focus-visible:outline-primary-700">
                                شرایط ضمانت
                                <x-heroicon-s-chevron-down class="size-4 transition-transform" x-bind:class="open && 'rotate-180'" />
                            </button>
                            <p id="expiry-guarantee-terms" x-show="open" x-cloak>اگر تاریخ انقضای کالایی که به دستتان رسید کمتر بود، تا ۷ روز پس از تحویل با عکس تاریخ انقضا به <a href="{{ route('contact') }}" wire:navigate class="text-primary-700 underline">پشتیبانی</a> خبر دهید؛ کالا را پس می‌گیریم و به انتخاب شما، کالای تازه می‌فرستیم یا کل مبلغش را برمی‌گردانیم. پس فرستادن کالا هم برای شما رایگان است. کالاهای «زودمصرف» شامل این ضمانت نیستند؛ اگر کالایی زودمصرف باشد، همین‌جا در صفحه کالا با تاریخ انقضایش مشخص شده است.</p>
                        </section>
                    @endif
                @endif

                {{-- B2 rule 3: the pharmacist in charge on every product (S30). The shipping and «خرید مستقیم» lines are gone
                     (owner, 2026-11-30). --}}
                @if ($pharmacist !== null)
                    <ul class="space-y-2 border-t border-line-200 pt-3 text-sm text-ink-500">
                        <li class="flex gap-2">
                            <x-heroicon-s-user-circle class="size-5 shrink-0 text-primary-700" />
                            <a href="{{ route('pharmacist') }}" wire:navigate class="hover:text-primary-700 hover:underline">زیر نظر {{ $pharmacist['name'] }}، شماره نظام پزشکی <span dir="ltr">{{ PersianDigits::toPersian($pharmacist['licenseNumber']) }}</span></a>
                        </li>
                    </ul>
                @endif
                <x-ui.pharmacist-chat wire:key="chat-{{ $variant?->getId() }}" :text="$chatMessage" :item-id="$variant?->getSku()" class="flex min-h-11 w-full items-center justify-center gap-2 rounded-card border border-primary-700 px-4 text-sm font-bold text-primary-700 hover:bg-primary-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700" />
            </div>
        </div>
    </div>

    @if ($tabs !== [])
        {{--
            Tabs (roadmap B9.5): one section at a time. On phones the tab bar scrolls sideways and sticks under the
            header; the picked tab scrolls into view; arrow keys move between tabs (left = next in RTL).
        --}}
        <section
            x-data="{
                tab: @js($firstTab),
                pick(id) {
                    this.tab = id;
                    this.$nextTick(() => {
                        this.$refs['tab-' + id].scrollIntoView({ block: 'nearest', inline: 'nearest' });
                        if (this.$refs.tabbar.getBoundingClientRect().top <= document.querySelector('header').offsetHeight + 1) {
                            this.$root.scrollIntoView({ block: 'start' });
                        }
                    });
                },
                move(by) {
                    const ids = @js(array_keys($tabs));
                    const next = ids[(ids.indexOf(this.tab) + by + ids.length) % ids.length];
                    this.pick(next);
                    this.$refs['tab-' + next].focus();
                },
            }"
            class="scroll-mt-[var(--header-height)]"
            aria-label="اطلاعات محصول"
        >
            <div x-ref="tabbar" class="sticky top-[var(--header-height)] z-20 -mx-4 border-b border-line-200 bg-surface-50 px-4 md:-mx-6 md:px-6 xl:-mx-8 xl:px-8">
                <div role="tablist" aria-label="بخش‌های اطلاعات محصول" class="scrollbar-none -mb-px flex gap-1 overflow-x-auto" x-on:keydown.left.prevent="move(1)" x-on:keydown.right.prevent="move(-1)">
                    @foreach ($tabs as $id => $label)
                        <button
                            type="button"
                            role="tab"
                            id="tab-{{ $id }}"
                            x-ref="tab-{{ $id }}"
                            aria-controls="panel-{{ $id }}"
                            x-bind:aria-selected="tab === @js($id)"
                            x-bind:tabindex="tab === @js($id) ? 0 : -1"
                            x-on:click="pick(@js($id))"
                            @class(['min-h-12 shrink-0 border-b-2 px-4 text-sm whitespace-nowrap focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary-700', 'border-primary-700 font-bold text-primary-700' => $id === $firstTab, 'border-transparent text-ink-500' => $id !== $firstTab])
                            x-bind:class="tab === @js($id) ? 'border-primary-700 font-bold text-primary-700' : 'border-transparent text-ink-500 hover:text-ink-900'"
                        >{{ $label }}</button>
                    @endforeach
                </div>
            </div>

            <div class="mt-4 rounded-card border border-line-200 bg-card p-4 md:p-6">
                @foreach ($texts as $id => [$label, $text])
                    <div id="panel-{{ $id }}" role="tabpanel" aria-labelledby="tab-{{ $id }}" tabindex="0" x-show="tab === @js($id)" @if ($id !== $firstTab) x-cloak @endif>
                        <h2 class="mb-3 text-lg font-bold text-ink-900">{{ $label }}</h2>
                        @if ($id === 'description')
                            {{-- Written in the admin's rich editor (DescriptionHtml keeps only safe tags). --}}
                            <div class="page-content max-w-3xl">{!! \App\Modules\Catalog\Support\DescriptionHtml::toHtml($text) !!}</div>
                        @else
                            <p class="max-w-3xl leading-8 whitespace-pre-line text-ink-900">{{ $text }}</p>
                        @endif
                    </div>
                @endforeach

                @if ($specs !== [])
                    <div id="panel-specs" role="tabpanel" aria-labelledby="tab-specs" tabindex="0" x-show="tab === 'specs'" @if ($firstTab !== 'specs') x-cloak @endif>
                        <h2 class="mb-3 text-lg font-bold text-ink-900">مشخصات</h2>
                        <dl class="max-w-3xl divide-y divide-line-200 rounded-card border border-line-200 text-sm">
                            @foreach ($specs as [$name, $value])
                                <div class="flex gap-3 px-3 py-2.5">
                                    <dt class="w-32 shrink-0 text-ink-500 md:w-40">{{ $name }}</dt>
                                    <dd class="leading-7 text-ink-900">{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                @endif

                @if ($product->getFaqs()->isNotEmpty())
                    <div id="panel-questions" role="tabpanel" aria-labelledby="tab-questions" tabindex="0" x-show="tab === 'questions'" @if ($firstTab !== 'questions') x-cloak @endif>
                        <h2 class="mb-3 text-lg font-bold text-ink-900">پرسش‌های متداول</h2>
                        <div class="max-w-3xl divide-y divide-line-200">
                            @foreach ($product->getFaqs() as $faq)
                                <details class="group py-1">
                                    <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 font-medium text-ink-900">
                                        {{ $faq->getQuestion() }}
                                        <x-heroicon-s-chevron-down class="size-5 shrink-0 text-ink-500 transition-transform group-open:rotate-180" />
                                    </summary>
                                    <p class="pb-3 leading-8 whitespace-pre-line text-ink-500">{{ $faq->getAnswer() }}</p>
                                </details>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- «نظرات کاربران» in its own section under the tabs, not a tab (owner, 2026-12-25): always there, so the first comment
         can be written. --}}
    <livewire:catalog::product-reviews :product-id="$product->getId()" wire:key="reviews-{{ $product->getId() }}" />

    {{-- Its need / nutrient tags, each to the tag's page of products for the same concern, at the bottom of the page rather
         than beside the buy box (owner, 2026-12-10). --}}
    <x-catalog::related-tags :tags="$product->getTags()" label="نیاز و ترکیب" />

    <livewire:catalog::product-neighbours :product-id="$product->getId()" wire:key="neighbours-{{ $product->getId() }}" />

    <livewire:catalog::recently-viewed :product-id="$product->getId()" wire:key="recent-{{ $product->getId() }}" />

    {{-- Bottom buy bar above the mobile nav: always on phones, like the cart's (owner, 2026-11-15): the price beside the
         button; on tablets once the buy box has scrolled out of view, with the name too. --}}
    @if ($variant)
        <div x-show="phone || pastBuyBox" x-cloak x-transition.opacity class="fixed inset-x-0 bottom-[calc(4rem+1px+env(safe-area-inset-bottom))] z-30 border-t border-line-200 bg-card p-3 shadow-card md:bottom-0 md:px-4 md:py-2 xl:hidden">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4">
                <div class="min-w-0 shrink-0 md:shrink">
                    <p class="hidden truncate text-sm text-ink-900 md:block">{{ $product->getNameFa() }}</p>
                    <x-ui.price :price="$variant->currentPrice()" :old="$variant->compareAtPrice()" size="sm" />
                </div>
                @if ($isRx)
                    <p class="shrink-0 text-sm font-medium text-rx-600">فروش آنلاین به‌زودی</p>
                @elseif ($variant->canAddToCart())
                    <div class="min-w-0 flex-1 md:w-40 md:flex-none">
                        <x-cart::add-button wire:key="bar-{{ $variant->getId() }}" :variant-id="$variant->getId()" :label="$product->getNameFa().' '.$variant->getTitleFa()" wide />
                    </div>
                @elseif (! $variant->isInStock() && ! ($product->getDefaultVariant()?->isInStock() ?? false) && $product->isSellableType() && $offersStockAlerts)
                    <div class="min-w-0 flex-1 md:w-40 md:flex-none">
                        <x-catalog::stock-alert-button wire:key="bar-alert-{{ $product->getId() }}" :product-id="$product->getId()" wide />
                    </div>
                @else
                    <p class="shrink-0 text-sm font-medium text-ink-500">ناموجود</p>
                @endif
            </div>
        </div>
    @endif
</div>
