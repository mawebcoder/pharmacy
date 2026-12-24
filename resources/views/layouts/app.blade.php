<!DOCTYPE html>
<html lang="fa" dir="rtl">
    <head>
        <meta charset="utf-8">
        {{-- Google Tag Manager (owner, 2026-12-11): loads GA4 and the event tags; this storefront layout only, never the admin. --}}
        @if ($tagManagerId = config('services.google_tag_manager.container_id'))
            <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s);j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer',@js($tagManagerId));</script>
        @endif
        <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
        {{-- The browser bar in the brand teal (primary-700; owner, 2026-11-28). Chrome uses it on Android and in the
             installed app (manifest); desktop Chrome tabs keep the browser's own theme. --}}
        <meta name="theme-color" content="#0b6b63">
        <link rel="manifest" href="{{ \App\Modules\Shared\Support\SiteIcon::url('manifest.webmanifest') }}">
        <link rel="icon" href="{{ \App\Modules\Shared\Support\SiteIcon::url('favicon.ico') }}" sizes="48x48">
        <link rel="icon" href="{{ \App\Modules\Shared\Support\SiteIcon::url('favicon.svg') }}" type="image/svg+xml">
        <link rel="apple-touch-icon" href="{{ \App\Modules\Shared\Support\SiteIcon::url('apple-touch-icon.png') }}">
        {{-- The installable app (owner, 2026-12-02): its name and status bar on iPhones and iPads, which read these rather
             than the manifest, and the service worker that resources/js/components/install-app.js registers. --}}
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-title" content="{{ config('app.display_name') }}">
        <meta name="apple-mobile-web-app-status-bar-style" content="default">
        <x-layout.apple-splash-screens />
        <meta name="service-worker" content="{{ \App\Modules\Content\Support\ServiceWorker::url() }}">
        {{-- Photos come from the CDN host (static.hutana.ir): open that connection while the CSS and fonts load. --}}
        @php($mediaOrigin = Illuminate\Support\Uri::of(Illuminate\Support\Facades\Storage::disk(config('media-library.conversions_disk_name'))->url('')))
        @if ($mediaOrigin->host() && $mediaOrigin->host() !== request()->getHost())
            <link rel="preconnect" href="{{ $mediaOrigin->scheme() }}://{{ $mediaOrigin->host() }}">
        @endif

        {{-- reCAPTCHA v3 for the public forms (owner, 2026-11-30), read by resources/js/components/recaptcha.js; only when its keys are set. --}}
        @if ($recaptchaSiteKey = app(\App\Modules\Shared\Support\Recaptcha::class)->siteKey())
            <meta name="recaptcha-site-key" content="{{ $recaptchaSiteKey }}">
            <meta name="recaptcha-script" content="{{ config('services.recaptcha.script_url') }}">
        @endif

        <x-seo::head :title="$title ?? null" :description="$description ?? null" :seo="$seo ?? null" />

        {{-- Preloads a page asks for, e.g. the first home banner (x-media::art-directed with priority). --}}
        @stack('head')

        @fonts
        <x-layout.tallstackui-script />
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @livewireStyles
    </head>
    {{-- On phones the sign-in page is only its card, in the middle of a screen that does not scroll: no announcement,
         header, footer or bottom navigation to lead the shopper away (owner, 2026-12-02). Order tracking is the same
         card-only page, but it scrolls, as the order found shows under its form (owner, 2026-12-02). --}}
    @php($isSignIn = request()->routeIs('login'))
    @php($isCardOnly = $isSignIn || request()->routeIs('orders.track'))
    {{-- The install banner and the «نصب اپلیکیشن» of the footer and the menu stay off the way to a purchase (owner, 2026-12-03). --}}
    @php($offersInstall = ! $isCardOnly && ! request()->routeIs('cart', 'checkout.*', 'checkout'))
    <body @class(['min-h-screen bg-surface-50 font-sans text-ink-900 antialiased', 'max-md:h-dvh max-md:min-h-0 max-md:overflow-hidden max-md:overscroll-none' => $isSignIn])>
        @if ($tagManagerId)
            <noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $tagManagerId }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
        @endif
        <a href="#content" class="sr-only focus:not-sr-only focus:fixed focus:start-4 focus:top-4 focus:z-50 focus:rounded-md focus:bg-card focus:px-4 focus:py-2 focus:shadow-card">
            پرش به محتوای اصلی
        </a>

        <x-ui.confirm-dialog />
        <x-ts-toast />
        <x-ts-dialog />
        <livewire:catalog::wishlist-toggle />
        <livewire:catalog::stock-alert-toggle />
        <livewire:cart::cart-state />

        {{-- Product lists get the compact phone header and no announcement there (owner, 2026-11-30), start right under
             the header on phones, and have no footer on phones: the list keeps loading as it scrolls (owner, 2026-12-02).
             The same on every list, however it is reached: search results too, and the deals page (owner, 2026-12-02);
             search without a query keeps the full header, whose box it focuses. --}}
        @php($isProductList = request()->routeIs('products.index', 'category.show', 'subcategory.show', 'brands.show', 'tags.show', 'collections.show', 'deals') || (request()->routeIs('search') && filled(request()->query('q'))))
        @php($compactTitle = $isProductList ? \Illuminate\Support\Str::before((string) ($title ?? ''), ' | ') : null)
        <div @class(['max-md:hidden' => $compactTitle !== null || $isCardOnly])>
            @if (config('payments.checkout_enabled'))
                <x-layout.announcement />
            @else
                <x-layout.launch-banner />
            @endif
        </div>
        <x-layout.header :compact-title="$compactTitle" :hidden-on-phones="$isCardOnly" />

        <main id="content" @class([
            'mx-auto max-w-7xl px-4 md:px-6 xl:px-8',
            'pt-2 pb-6 md:py-6' => $isProductList,
            'max-md:flex max-md:h-full max-md:items-center max-md:pt-[env(safe-area-inset-top)] max-md:pb-[env(safe-area-inset-bottom)] md:py-6' => $isSignIn,
            'max-md:flex max-md:min-h-dvh max-md:items-center max-md:pt-[env(safe-area-inset-top)] max-md:pb-[env(safe-area-inset-bottom)] md:py-6' => $isCardOnly && ! $isSignIn,
            'py-6' => ! $isProductList && ! $isCardOnly,
        ])>
            {{ $slot }}
        </main>

        {{-- Keeps the end of the page clear of the mobile bottom navigation (64px + safe area). On phones the cart and the
             checkout steps have no footer, so nothing leads away from the purchase (owner, 2026-11-15). --}}
        <div @class(['md:pb-0', 'pb-[calc(4rem+env(safe-area-inset-bottom))]' => ! $isCardOnly])>
            <div @class(['hidden md:block' => $isProductList || $isCardOnly || request()->routeIs('cart', 'checkout.address', 'checkout')])>
                <x-layout.footer :offers-install="$offersInstall" />
            </div>
        </div>

        @unless ($isCardOnly)
            <x-layout.bottom-nav />
        @endunless
        <x-layout.offline-notice />
        {{-- Not on the way to a purchase, nor on the card-only pages. --}}
        @if ($offersInstall)
            <x-layout.install-banner />
        @endif
        {{-- Last in the page (owner, 2026-12-23): ~100 KB of skeletons, shown only while moving to another page, used to
             come before the header, so a refresh painted the header, then the banner, then the rest in separate steps. It
             is fixed and layered (z-35), so its place in the HTML changes nothing on screen. --}}
        <x-layout.page-loading />
        <x-layout.mobile-menu :offers-install="$offersInstall" />

        @livewireScripts
    </body>
</html>
