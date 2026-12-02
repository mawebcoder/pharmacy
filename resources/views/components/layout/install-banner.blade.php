{{-- «نصب اپلیکیشن» (installable app, owner, 2026-12-02): a small card above the bottom navigation on phones and in the
     bottom corner on larger screens. It shows when the browser can install the shop (the browser's own dialog opens
     from «نصب»), or with a short «Add to Home Screen» hint on iPhones and iPads; resources/js/components/install-app.js
     decides when, hides it for 30 days once closed and never shows it inside the installed app. --}}
<div
    x-data
    x-cloak
    x-show="$store.installApp.visible"
    x-transition.opacity.duration.200ms
    role="dialog"
    aria-labelledby="install-app-title"
    class="fixed inset-x-3 bottom-[calc(4.75rem+env(safe-area-inset-bottom))] z-40 md:inset-x-auto md:start-6 md:bottom-6 md:w-96"
>
    <div class="flex items-start gap-3 rounded-card border border-line-200 bg-card p-4 shadow-card-hover">
        <img src="{{ \App\Modules\Shared\Support\SiteIcon::url('icon-192.png') }}" alt="" width="48" height="48" class="size-12 shrink-0 rounded-xl">

        <div class="min-w-0 flex-1">
            <p id="install-app-title" class="font-bold text-ink-900">نصب اپلیکیشن {{ config('app.display_name') }}</p>

            <template x-if="! $store.installApp.ios">
                <div>
                    <p class="mt-1 text-sm leading-6 text-ink-500">سریع‌تر خرید کنید؛ {{ config('app.display_name') }} مثل یک برنامه روی صفحهٔ اصلی می‌نشیند.</p>
                    <button type="button" x-on:click="$store.installApp.install()" class="mt-3 inline-flex h-10 items-center justify-center gap-2 rounded-card bg-primary-700 px-5 text-sm font-bold text-white hover:bg-primary-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">
                        <x-ts-icon icon="arrow-down-tray" class="size-5" />
                        نصب
                    </button>
                </div>
            </template>

            <template x-if="$store.installApp.ios">
                <p class="mt-1 text-sm leading-6 text-ink-500">
                    دکمهٔ اشتراک‌گذاری
                    <x-ts-icon icon="arrow-up-on-square" class="inline size-5 align-text-bottom text-primary-700" aria-label="اشتراک‌گذاری" />
                    را بزنید و «افزودن به صفحهٔ اصلی» (Add to Home Screen) را انتخاب کنید.
                </p>
            </template>
        </div>

        <button type="button" x-on:click="$store.installApp.dismiss()" class="-me-1 -mt-1 inline-flex size-9 shrink-0 items-center justify-center rounded-full text-ink-500 hover:bg-surface-50 hover:text-ink-900 focus-visible:outline-2 focus-visible:outline-primary-700" aria-label="بستن">
            <x-ts-icon icon="x-mark" class="size-5" />
        </button>
    </div>
</div>
