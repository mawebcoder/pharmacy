{{--
    Bad gateway (502; owner, 2026-11-30): the server could not get an answer from a service behind it. Like the 503 page
    it reads nothing from the database or the modules, and reloads itself every minute. When PHP itself is down, Nginx
    or the CDN answers the 502 and Laravel cannot show this page.
--}}
<!DOCTYPE html>
<html lang="fa" dir="rtl">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
        <meta name="theme-color" content="#0f766e">
        <meta name="robots" content="noindex">
        <meta http-equiv="refresh" content="60">
        <link rel="icon" href="{{ \App\Modules\Shared\Support\SiteIcon::url('favicon.ico') }}" sizes="48x48">
        <link rel="icon" href="{{ \App\Modules\Shared\Support\SiteIcon::url('favicon.svg') }}" type="image/svg+xml">
        <title>خطای موقت | {{ config('app.display_name') }}</title>
        @fonts
        @vite(['resources/css/app.css'])
    </head>
    <body class="min-h-screen bg-surface-50 font-sans text-ink-900 antialiased">
        <main class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden px-4 py-12 text-center">
            <div class="pointer-events-none absolute inset-x-0 top-1/4 -z-10 mx-auto size-72 rounded-full bg-primary-50 blur-3xl md:size-[28rem]" aria-hidden="true"></div>

            <x-ui.logo class="h-10 w-auto" aria-hidden="true" />

            <p class="mt-10 select-none bg-gradient-to-b from-primary-700 to-primary-700/30 bg-clip-text text-[6rem] leading-none font-black tracking-tight text-transparent md:text-[8rem]" aria-hidden="true">۵۰۲</p>

            <h1 class="mt-6 text-2xl font-bold text-ink-900 md:text-3xl">ارتباط موقتاً برقرار نشد</h1>
            <p class="mt-3 max-w-md leading-8 text-ink-500">
                {{ config('app.display_name') }} همین حالا نتوانست پاسخ را آماده کند. معمولاً چند لحظه بیشتر طول نمی‌کشد؛ سبد خرید و سفارش‌های شما سر جایشان می‌مانند.
            </p>

            <a href="{{ url()->current() }}" class="mt-8 inline-flex h-12 items-center justify-center gap-2 rounded-card bg-primary-700 px-8 font-bold text-white shadow-card hover:bg-primary-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">
                <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 12a8 8 0 1 1-2.34-5.66M20 4v5h-5" /></svg>
                تلاش دوباره
            </a>
            <p class="mt-4 text-xs text-ink-500">این صفحه هر دقیقه خودش دوباره امتحان می‌کند.</p>
        </main>
    </body>
</html>
