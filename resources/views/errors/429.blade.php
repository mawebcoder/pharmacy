{{--
    Too many requests (429; owner, 2026-11-30): a token bucket (config/rate-limits.php) ran dry. Like the 503 page it
    reads nothing from the database or the modules. Says how long to wait when Retry-After is known.
--}}
@php
    $retryAfter = (int) ($exception?->getHeaders()['Retry-After'] ?? 0);
@endphp
<!DOCTYPE html>
<html lang="fa" dir="rtl">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
        <meta name="theme-color" content="#0f766e">
        <meta name="robots" content="noindex">
        <link rel="icon" href="{{ \App\Modules\Shared\Support\SiteIcon::url('favicon.ico') }}" sizes="48x48">
        <link rel="icon" href="{{ \App\Modules\Shared\Support\SiteIcon::url('favicon.svg') }}" type="image/svg+xml">
        <title>درخواست‌ها زیاد بود | {{ config('app.display_name') }}</title>
        @fonts
        @vite(['resources/css/app.css'])
    </head>
    <body class="min-h-screen bg-surface-50 font-sans text-ink-900 antialiased">
        <main class="flex min-h-screen flex-col items-center justify-center px-4 py-12 text-center">
            <x-ui.logo class="h-10 w-auto" aria-hidden="true" />

            <span class="mt-10 grid size-16 place-items-center rounded-full bg-primary-50 text-primary-700" aria-hidden="true">
                <svg viewBox="0 0 24 24" class="size-8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 2" /></svg>
            </span>

            <h1 class="mt-6 text-2xl font-bold text-ink-900 md:text-3xl">کمی آهسته‌تر</h1>
            <p class="mt-3 max-w-md leading-8 text-ink-500">
                در مدت کوتاهی درخواست‌های زیادی از شما رسید.
                @if ($retryAfter > 0)
                    {{ \App\Modules\Shared\Support\PersianDigits::toPersian($retryAfter) }} ثانیه دیگر دوباره امتحان کنید.
                @else
                    چند لحظه دیگر دوباره امتحان کنید.
                @endif
            </p>

            <a href="{{ url()->current() }}" class="mt-8 inline-flex h-12 items-center justify-center gap-2 rounded-card bg-primary-700 px-8 font-bold text-white shadow-card hover:bg-primary-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">
                تلاش دوباره
            </a>
        </main>
    </body>
</html>
