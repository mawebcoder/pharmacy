{{--
    The phone and tablet menu (roadmap S29; owner 2026-11-17): the «منو» menu from the admin («منوها»), opened by the
    «منو» button in the header below 1280 px. Items without a live target are left out (MenuLinks).
    Nested slides (owner, 2026-12-19): «دسته‌بندی کالاها» (first) slides the categories over the menu, and a category
    its subcategories over those; a «منوی برندها» item slides the brands with a product for sale over the menu (owner,
    2026-11-30), each to its brand page. Each nested slide has a back button to the slide under it; its «×» or a tap on
    a link closes the whole menu.
    While a flash deal is live, the «پیشنهادهای لحظه‌ای» item shows the deals' countdown beside its text, the same one the
    home row shows, and drops it when it reaches zero (owner, 2026-12-03).
--}}
@props(['offersInstall' => true])

@php
    $menu = app(\App\Modules\Content\Queries\MenuLinks::class)->for(\App\Modules\Content\Enums\MenuLocation::Mobile);
    $brandLinks = collect($menu['links'])->contains(fn (array $link): bool => $link['brands'] ?? false) ? app(\App\Modules\Catalog\Queries\BrandMenu::class)->links() : [];
    $dealsEndAt = collect($menu['links'])->contains(fn (array $link): bool => $link['deals'] ?? false) ? app(\App\Modules\Catalog\Queries\FlashDealProducts::class)->countdownEnd() : null;
    $menuRoots = app(\App\Modules\Catalog\Queries\CategoryTree::class)->menuRoots();
    $nestedSlides = [
        ...($brandLinks !== [] ? ['site-menu-brands'] : []),
        ...($menuRoots !== [] ? ['site-menu-categories'] : []),
        ...array_map(fn (\App\Modules\Catalog\Data\CategoryNode $root): string => 'site-menu-category-'.$root->id, $menuRoots),
    ];
    $itemClass = 'flex min-h-12 w-full items-center gap-3 rounded-card px-2 text-sm font-medium text-ink-900 hover:bg-surface-50 focus-visible:outline-2 focus-visible:outline-primary-700';
@endphp

@if ($menu['links'] !== [])
    {{-- The slide teleports itself to <body> from a <template>, which Alpine only runs inside a component: without
         this root it opened only when Alpine happened to start from <body> (the «منو» button sometimes did nothing).
         closeMenu() closes the menu and every nested slide, after a link or a nested slide's «×». --}}
    <div x-data="{ closeMenu() { ['site-menu', ...@js($nestedSlides)].forEach((id) => $tsui.close.slide(id)) } }">
        <x-ts-slide id="site-menu" title="منو" size="sm">
            <nav aria-label="منوی سایت">
                <ul class="-mx-2 space-y-1">
                    @if ($menuRoots !== [])
                        <li>
                            <button type="button" x-on:click="$tsui.open.slide('site-menu-categories')" aria-controls="site-menu-categories" class="{{ $itemClass }}">
                                <x-ts-icon icon="rectangle-stack" class="size-5 text-primary-700" />
                                <span class="flex-1 text-start">دسته‌بندی کالاها</span>
                                <x-heroicon-s-chevron-left class="size-4 text-ink-500" />
                            </button>
                        </li>
                    @endif
                    @foreach ($menu['links'] as $link)
                        @if (($link['brands'] ?? false) && $brandLinks !== [])
                            <li>
                                <button type="button" x-on:click="$tsui.open.slide('site-menu-brands')" aria-controls="site-menu-brands" class="{{ $itemClass }}">
                                    @if ($link['icon'] !== null)
                                        <x-ts-icon :icon="$link['icon']" class="size-5 text-primary-700" />
                                    @endif
                                    <span class="flex-1 text-start">{{ $link['label'] }}</span>
                                    <x-heroicon-s-chevron-left class="size-4 text-ink-500" />
                                </button>
                            </li>
                        @else
                            <li>
                                <a
                                    href="{{ $link['href'] }}"
                                    @if ($link['newTab']) target="_blank" rel="noopener" @else wire:navigate @endif
                                    x-on:click="$tsui.close.slide('site-menu')"
                                    class="{{ $itemClass }}"
                                >
                                    @if ($link['icon'] !== null)
                                        <x-ts-icon :icon="$link['icon']" class="size-5 text-primary-700" />
                                    @endif
                                    {{ $link['label'] }}
                                    @if (($link['deals'] ?? false) && $dealsEndAt !== null)
                                        <span class="ms-auto inline-flex items-center gap-1 rounded-full bg-accent-500/10 px-2.5 text-xs leading-7 text-accent-600" x-data="countdown(@js($dealsEndAt->toIso8601String()), () => $el.remove())">
                                            <x-heroicon-s-clock class="size-3.5" />
                                            <span class="sr-only">زمان باقی‌مانده:</span>
                                            <span class="font-bold tabular-nums" dir="ltr" x-text="remaining"></span>
                                        </span>
                                    @endif
                                </a>
                            </li>
                        @endif
                    @endforeach
                    {{-- Install the shop at any time (owner, 2026-12-03); only where the browser can, never inside the app,
                         and not on the way to a purchase. --}}
                    @if ($offersInstall)
                        <li x-show="$store.installApp.available" x-cloak>
                            <button type="button" x-on:click="$tsui.close.slide('site-menu'); $store.installApp.ask()" class="{{ $itemClass }}">
                                <x-ts-icon icon="arrow-down-tray" class="size-5 text-primary-700" />
                                نصب اپلیکیشن
                            </button>
                        </li>
                    @endif
                </ul>
            </nav>
        </x-ts-slide>
        {{-- The nested slides, over the menu: the back button closes only its own slide. --}}
        @if ($brandLinks !== [])
            <x-ts-slide id="site-menu-brands" size="sm" x-on:click="$event.target.closest('a[href], [dusk=tallstackui_slide_close]') && closeMenu()">
                <x-slot:title>
                    <x-layout.mobile-menu-back slide="site-menu-brands" :label="collect($menu['links'])->firstWhere('brands', true)['label']" />
                </x-slot:title>
                <ul class="-mx-2 space-y-1">
                    @foreach ($brandLinks as $brand)
                        <li>
                            <a href="{{ $brand['url'] }}" wire:navigate class="{{ $itemClass }}">{{ $brand['name'] }}</a>
                        </li>
                    @endforeach
                </ul>
            </x-ts-slide>
        @endif

        @if ($menuRoots !== [])
            <x-ts-slide id="site-menu-categories" size="sm" x-on:click="$event.target.closest('a[href], [dusk=tallstackui_slide_close]') && closeMenu()">
                <x-slot:title>
                    <x-layout.mobile-menu-back slide="site-menu-categories" label="دسته‌بندی کالاها" />
                </x-slot:title>
                <ul class="-mx-2 space-y-1">
                    @foreach ($menuRoots as $root)
                        <li>
                            <button type="button" x-on:click="$tsui.open.slide('site-menu-category-{{ $root->id }}')" aria-controls="site-menu-category-{{ $root->id }}" class="{{ $itemClass }}">
                                <span class="flex-1 text-start">{{ $root->nameFa }}</span>
                                <x-heroicon-s-chevron-left class="size-4 text-ink-500" />
                            </button>
                        </li>
                    @endforeach
                </ul>
            </x-ts-slide>

            @foreach ($menuRoots as $root)
                <x-ts-slide id="site-menu-category-{{ $root->id }}" size="sm" x-on:click="$event.target.closest('a[href], [dusk=tallstackui_slide_close]') && closeMenu()">
                    <x-slot:title>
                        <x-layout.mobile-menu-back slide="site-menu-category-{{ $root->id }}" :label="$root->nameFa" />
                    </x-slot:title>
                    <ul class="-mx-2 space-y-1">
                        <li>
                            <a href="{{ $root->url() }}" wire:navigate class="{{ $itemClass }} font-bold text-primary-700">
                                <span class="flex-1">همه محصولات {{ $root->nameFa }}</span>
                                <x-heroicon-s-chevron-left class="size-4" />
                            </a>
                        </li>
                        @foreach ($root->children as $subcategory)
                            <li>
                                <a href="{{ $subcategory->url() }}" wire:navigate class="{{ $itemClass }}">{{ $subcategory->nameFa }}</a>
                            </li>
                        @endforeach
                    </ul>
                </x-ts-slide>
            @endforeach
        @endif
    </div>
@endif
