{{--
    Site header (roadmap B9.1). Mobile 56px with search below, tablet 64px, desktop 72px.
    Below the header row: the category bar and mega-menu (Catalog module, S08). The mini-cart total plugs in with S21.
    $compactTitle (product lists; owner, 2026-11-30): on phones only a back arrow, the page title, a search icon, sign-in
    or the account menu (owner, 2026-12-02) and the cart, to leave the screen to the products; the search icon opens
    the usual full-screen search.
    $hiddenOnPhones: no header at all on phones (the sign-in page; owner, 2026-12-02).
--}}
@props(['compactTitle' => null, 'hiddenOnPhones' => false])

{{-- Publishes the header's current height as --header-height for sticky bars below it (e.g. the brand letter bar).
     While the full-screen search is open (phones, tablets) the header, which holds it, rises above the bottom nav. --}}
<header
    @class(['glass sticky top-0 z-40 border-b border-line-200/70 max-xl:[html[data-search-open]_&]:z-[70]', 'max-md:hidden' => $hiddenOnPhones])
    x-data
    x-init="
        const publishHeight = () => document.documentElement.style.setProperty('--header-height', $el.offsetHeight + 'px');
        publishHeight();
        new ResizeObserver(publishHeight).observe($el);
    "
>
    <div class="mx-auto flex h-14 max-w-7xl items-center gap-3 px-4 md:h-16 md:gap-6 md:px-6 xl:h-18 xl:px-8">
        {{-- Phones and tablets: «منو» opens the site menu (x-layout.mobile-menu, S29). --}}
        @if ($compactTitle !== null)
            <div class="-ms-2 flex min-w-0 flex-1 items-center gap-1 md:hidden">
                <button type="button" x-on:click="history.length > 1 ? history.back() : Livewire.navigate('/')" class="grid size-11 shrink-0 place-items-center rounded-card text-ink-900 hover:bg-surface-50 focus-visible:outline-2 focus-visible:outline-primary-700" aria-label="بازگشت">
                    <x-heroicon-s-arrow-right class="size-6" />
                </button>
                <p class="truncate text-base font-bold text-ink-900">{{ $compactTitle }}</p>
            </div>
        @endif

        <button type="button" x-on:click="$tsui.open.slide('site-menu')" @class(['-ms-2 grid size-11 shrink-0 place-items-center rounded-card text-ink-900 hover:bg-surface-50 focus-visible:outline-2 focus-visible:outline-primary-700 xl:hidden', 'max-md:hidden' => $compactTitle !== null]) aria-label="منو" aria-controls="site-menu">
            <x-heroicon-s-bars-3 class="size-6" />
        </button>

        <a href="{{ route('home') }}" @class(['flex h-11 shrink-0 items-center rounded-md focus-visible:outline-2 focus-visible:outline-primary-700', 'max-md:hidden' => $compactTitle !== null])>
            <x-ui.logo class="h-8 w-auto md:h-9" />
        </a>

        {{-- One search bar per page (owner, 2026-11-15): on /search the header's box holds the query. --}}
        @php
            $searchQuery = request()->routeIs('search') ? (string) request()->query('q', '') : '';
            $searchQuery = \App\Modules\Shared\Support\SearchText::isPlaceholder($searchQuery) ? '' : $searchQuery;
        @endphp
        <livewire:search::instant-search :value="$searchQuery" class="hidden flex-1 md:block xl:max-w-xl" />

        <nav class="ms-auto flex shrink-0 items-center gap-1" aria-label="حساب و سبد خرید">
            @if ($compactTitle !== null)
                <button type="button" x-on:click="document.documentElement.setAttribute('data-search-open', ''); setTimeout(() => document.getElementById('site-search-mobile')?.focus(), 50)" class="grid size-11 place-items-center rounded-full text-ink-900 hover:bg-surface-50 focus-visible:outline-2 focus-visible:outline-primary-700 md:hidden" aria-label="جستجو">
                    <x-heroicon-o-magnifying-glass class="size-6" />
                </button>
            @endif
            <x-ui.pharmacist-chat label="مشاوره" @class(['flex h-11 min-w-11 items-center justify-center gap-2 rounded-full px-2.5 text-sm text-ink-900 hover:bg-surface-50 focus-visible:outline-2 focus-visible:outline-primary-700 xl:px-3', 'max-md:hidden' => $compactTitle !== null]) icon-class="size-6 text-primary-700 xl:size-5" label-class="sr-only xl:not-sr-only" />
            @auth('customer')
                {{-- Signed-in customer (S19): their name, the account area (S20) and sign-out; the page dims behind the menu
                     (owner, 2026-11-15). --}}
                @php
                    $unreadNotifications = app(\App\Modules\Identity\Queries\CustomerInbox::class)->unreadCount((int) auth('customer')->id());
                    // Coupons there for the customer, as a count on «کدهای تخفیف» (owner, 2026-12-02).
                    $activeCoupons = count(app(\App\Modules\Cart\Queries\CheckoutCart::class)->assignedCoupons((int) auth('customer')->id()));
                @endphp
                <div class="relative" x-data="{ open: false }" x-on:keydown.escape.window="open = false" x-on:click.outside="open = false">
                    <x-layout.header-backdrop show="open" close="open = false" />
                    <button
                        type="button"
                        class="flex h-11 items-center gap-2 rounded-full px-2 text-ink-900 hover:bg-surface-50 xl:px-3"
                        aria-label="حساب من"
                        aria-haspopup="menu"
                        x-bind:aria-expanded="open"
                        x-on:click="open = ! open"
                    >
                        <span class="relative">
                            <x-heroicon-s-user-circle class="size-6 text-primary-700" />
                            {{-- Unread «اعلان‌ها» (owner, 2026-11-21). --}}
                            @if ($unreadNotifications > 0)
                                <span class="absolute -end-1.5 -top-1.5 grid min-w-4 place-items-center rounded-full bg-danger-600 px-1 text-[10px] font-bold leading-4 text-white">{{ \App\Modules\Shared\Support\PersianDigits::toPersian(min($unreadNotifications, 99)) }}</span>
                                <span class="sr-only">{{ $unreadNotifications }} اعلان خوانده نشده</span>
                            @endif
                        </span>
                        <span class="hidden max-w-32 truncate text-sm xl:inline">{{ \App\Modules\Shared\Support\PersianDigits::toPersian(auth('customer')->user()->displayName()) }}</span>
                        <x-heroicon-s-chevron-down class="hidden size-4 xl:block" />
                    </button>
                    <div
                        x-show="open"
                        x-cloak
                        x-transition.origin.top
                        {{-- A link closes the menu at once; the page shows its own skeleton while it loads (owner, 2026-11-15). --}}
                        x-on:click="$event.target.closest('a[href]') && (open = false)"
                        role="menu"
                        class="absolute end-0 top-full z-[60] mt-2 w-56 rounded-card border border-line-200 bg-card py-2 shadow-lg"
                    >
                        <p class="truncate px-4 pb-2 text-sm font-bold text-ink-900">{{ \App\Modules\Shared\Support\PersianDigits::toPersian(auth('customer')->user()->displayName()) }}</p>
                        @foreach ([
                            ['سفارش‌ها', 'shopping-bag', route('account.orders')],
                            ['اعلان‌ها', 'bell', route('account.notifications')],
                            ['کدهای تخفیف', 'ticket', route('account.coupons')],
                            ['آدرس‌ها', 'map-pin', route('account.addresses')],
                            ['علاقه‌مندی‌ها', 'heart', route('account.wishlist')],
                            ['اطلاعات حساب', 'user', route('account.profile')],
                        ] as [$label, $icon, $href])
                            <a href="{{ $href }}" wire:navigate role="menuitem" class="flex min-h-11 items-center gap-2 px-4 text-sm text-ink-900 hover:bg-surface-50 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary-700">
                                <x-ts-icon :icon="$icon" class="size-5 text-ink-500" />
                                <span class="flex-1">{{ $label }}</span>
                                @if ($label === 'اعلان‌ها' && $unreadNotifications > 0)
                                    <span class="rounded-full bg-danger-600 px-1.5 text-xs font-bold text-white">{{ \App\Modules\Shared\Support\PersianDigits::toPersian($unreadNotifications) }}</span>
                                @elseif ($label === 'کدهای تخفیف' && $activeCoupons > 0)
                                    <span class="rounded-full bg-primary-700 px-1.5 text-xs font-bold text-white">{{ \App\Modules\Shared\Support\PersianDigits::toPersian($activeCoupons) }}</span>
                                @endif
                            </a>
                        @endforeach
                        <x-ui.logout-form class="border-t border-line-200 pt-1">
                            <button type="submit" role="menuitem" class="flex min-h-11 w-full items-center gap-2 px-4 text-sm text-danger-600 hover:bg-surface-50">
                                <x-heroicon-s-arrow-right-start-on-rectangle class="size-5" />
                                خروج
                            </button>
                        </x-ui.logout-form>
                    </div>
                </div>
            @else
                <a href="{{ route('login') }}" class="flex h-11 items-center gap-2 rounded-full px-2 text-ink-900 hover:bg-surface-50 xl:px-3" aria-label="ورود یا ثبت‌نام">
                    <x-heroicon-s-user class="size-6" />
                    <span class="hidden text-sm xl:inline">ورود | ثبت‌نام</span>
                </a>
            @endauth
            <livewire:cart::mini-cart />
        </nav>
    </div>

    {{-- Site links beside «دسته‌بندی کالاها» on desktop: the header menu from the admin («منوها», S29; owner, 2026-11-17). --}}
    @php
        $siteLinks = app(\App\Modules\Content\Queries\MenuLinks::class)->for(\App\Modules\Content\Enums\MenuLocation::Header)['links'];
    @endphp
    <x-catalog::category-nav :links="$siteLinks" />

    {{-- In the compact header there is no search box: the row shows only while the full-screen search is open (the
         search icon opens it), and folds away again when it closes. --}}
    <div @class(['border-t border-line-200 px-4 py-2 md:hidden', 'hidden max-md:[html[data-search-open]_&]:block' => $compactTitle !== null])>
        <livewire:search::instant-search input-id="site-search-mobile" :value="$searchQuery" />
    </div>
</header>
