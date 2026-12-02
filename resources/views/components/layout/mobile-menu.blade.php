{{--
    The phone and tablet menu (roadmap S29; owner 2026-11-17): the «منو» menu from the admin («منوها»), opened by the
    «منو» button in the header below 1280 px. Items without a live target are left out (MenuLinks). A «منوی برندها» item
    opens in place to the brands with a product for sale, each to the product list filtered by it (owner, 2026-11-30).
    While a flash deal is live, the «پیشنهادهای لحظه‌ای» item shows the deals' countdown beside its text, the same one the
    home row shows, and drops it when it reaches zero (owner, 2026-12-03).
--}}
@props(['offersInstall' => true])

@php
    $menu = app(\App\Modules\Content\Queries\MenuLinks::class)->for(\App\Modules\Content\Enums\MenuLocation::Mobile);
    $brandLinks = collect($menu['links'])->contains(fn (array $link): bool => $link['brands'] ?? false) ? app(\App\Modules\Catalog\Queries\BrandMenu::class)->links() : [];
    $dealsEndAt = collect($menu['links'])->contains(fn (array $link): bool => $link['deals'] ?? false) ? app(\App\Modules\Catalog\Queries\FlashDealProducts::class)->countdownEnd() : null;
    $itemClass = 'flex min-h-12 w-full items-center gap-3 rounded-card px-2 text-sm font-medium text-ink-900 hover:bg-surface-50 focus-visible:outline-2 focus-visible:outline-primary-700';
@endphp

@if ($menu['links'] !== [])
    {{-- The slide teleports itself to <body> from a <template>, which Alpine only runs inside a component: without
         this root it opened only when Alpine happened to start from <body> (the «منو» button sometimes did nothing). --}}
    <div x-data>
        <x-ts-slide id="site-menu" title="منو" size="sm">
            <nav aria-label="منوی سایت">
                <ul class="-mx-2 space-y-1">
                    @foreach ($menu['links'] as $link)
                        @if (($link['brands'] ?? false) && $brandLinks !== [])
                            <li x-data="{ expanded: false }">
                                <button type="button" x-on:click="expanded = ! expanded" x-bind:aria-expanded="expanded" class="{{ $itemClass }}">
                                    @if ($link['icon'] !== null)
                                        <x-ts-icon :icon="$link['icon']" class="size-5 text-primary-700" />
                                    @endif
                                    <span class="flex-1 text-start">{{ $link['label'] }}</span>
                                    <x-heroicon-s-chevron-down class="size-4 text-ink-500 transition-transform motion-reduce:transition-none" x-bind:class="expanded && 'rotate-180'" />
                                </button>
                                <ul x-show="expanded" x-cloak class="ms-10 border-s border-line-200 ps-2">
                                    @foreach ($brandLinks as $brand)
                                        <li>
                                            <a href="{{ $brand['url'] }}" wire:navigate x-on:click="$tsui.close.slide('site-menu')" class="flex min-h-11 items-center rounded-card px-2 text-sm text-ink-900 hover:bg-surface-50 focus-visible:outline-2 focus-visible:outline-primary-700">{{ $brand['name'] }}</a>
                                        </li>
                                    @endforeach
                                </ul>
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
    </div>
@endif
