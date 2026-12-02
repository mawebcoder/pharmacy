{{--
    Offline (installable app, owner, 2026-12-02): the service worker stores this page and shows it in place of any page
    that cannot load without a connection. Like the 503 page it reads nothing from the database, only the site's own
    CSS and fonts, which the worker keeps too. It tries the page again by itself once the connection is back.
--}}
<!DOCTYPE html>
<html lang="fa" dir="rtl">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
        <meta name="theme-color" content="#0f766e">
        <meta name="robots" content="noindex">
        <link rel="icon" href="{{ \App\Modules\Shared\Support\SiteIcon::url('favicon.ico') }}" sizes="48x48">
        <link rel="icon" href="{{ \App\Modules\Shared\Support\SiteIcon::url('favicon.svg') }}" type="image/svg+xml">
        <title>اتصال برقرار نیست | {{ config('app.display_name') }}</title>
        @fonts
        @vite(['resources/css/app.css'])
    </head>
    <body class="min-h-screen bg-surface-50 font-sans text-ink-900 antialiased">
        <main class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden px-4 pt-[calc(3rem+env(safe-area-inset-top))] pb-[calc(3rem+env(safe-area-inset-bottom))] text-center">
            <div class="pointer-events-none absolute inset-x-0 top-1/4 -z-10 mx-auto size-72 rounded-full bg-primary-50 blur-3xl md:size-[28rem]" aria-hidden="true"></div>

            <x-ui.logo class="h-10 w-auto" aria-hidden="true" />

            {{-- A signal with a slash through it, in the theme's colours. --}}
            <div class="relative mt-10 flex size-32 items-center justify-center rounded-full bg-card shadow-card ring-1 ring-line-200 select-none" aria-hidden="true">
                <svg viewBox="0 0 24 24" class="size-16 text-primary-700" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M2 8.8a15 15 0 0 1 4.2-2.6M9.3 5.3A15 15 0 0 1 22 8.8M5 12.5a10 10 0 0 1 3.4-2.1M15.5 10.4A10 10 0 0 1 19 12.5M8.5 16a5 5 0 0 1 7 0" />
                    <path d="M12 19.5h.01" stroke-width="2.6" />
                    <path d="M3 3l18 18" class="text-accent-500" stroke="currentColor" />
                </svg>
            </div>

            <h1 class="mt-8 text-2xl font-bold text-ink-900 md:text-3xl">اتصال اینترنت برقرار نیست</h1>
            <p class="mt-3 max-w-md leading-8 text-ink-500">
                این صفحه بدون اینترنت باز نمی‌شود. اتصال گوشی یا رایانه را بررسی کنید؛ سبد خرید شما سر جایش می‌ماند.
            </p>

            <button type="button" onclick="location.reload()" class="mt-8 inline-flex h-12 items-center justify-center gap-2 rounded-card bg-primary-700 px-8 font-bold text-white shadow-card hover:bg-primary-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">
                <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 12a8 8 0 1 1-2.34-5.66M20 4v5h-5" /></svg>
                تلاش دوباره
            </button>
            <p class="mt-4 text-xs text-ink-500">با برگشتن اتصال، صفحه خودش دوباره باز می‌شود.</p>
        </main>

        <script>
            window.addEventListener('online', () => location.reload());
        </script>
    </body>
</html>
