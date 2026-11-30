{{--
    Method not allowed (405; owner, 2026-11-30): an address opened the wrong way, e.g. /logout typed into the browser
    bar. Inside the storefront frame like the 404 page: a large «۴۰۵», a short note and one button to the home page.
--}}
@component('layouts.app', ['title' => 'این درخواست پذیرفته نشد', 'seo' => new \App\Modules\Seo\Data\SeoMeta(noindex: true)])
    <section class="relative mx-auto flex min-h-[60vh] max-w-xl flex-col items-center justify-center overflow-hidden px-2 py-10 text-center" aria-labelledby="method-not-allowed-title">
        <div class="pointer-events-none absolute inset-x-0 top-6 -z-10 mx-auto size-72 rounded-full bg-primary-50 blur-3xl md:size-96" aria-hidden="true"></div>

        <p class="select-none bg-gradient-to-b from-primary-700 to-primary-700/30 bg-clip-text text-[7rem] leading-none font-black tracking-tight text-transparent md:text-[9rem]" aria-hidden="true">۴۰۵</p>

        <h1 id="method-not-allowed-title" class="mt-6 text-2xl font-bold text-ink-900 md:text-3xl">این درخواست پذیرفته نشد</h1>
        <p class="mt-3 max-w-md leading-8 text-ink-500">
            این آدرس را نمی‌شود این‌طور باز کرد. از دکمه‌ها و پیوندهای خود سایت استفاده کنید.
        </p>

        <a href="{{ route('home') }}" class="mt-8 inline-flex h-12 items-center justify-center gap-2 rounded-card bg-primary-700 px-8 font-bold text-white shadow-card hover:bg-primary-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">
            <x-heroicon-s-home class="size-5" />
            بازگشت به صفحه اصلی
        </a>
    </section>
@endcomponent
