{{-- Without a connection (owner, 2026-12-02) the service worker shows the pages the shopper has seen; this pill says
     why buying and searching wait for the connection. --}}
<div
    x-data="{ offline: ! navigator.onLine }"
    x-on:online.window="offline = false"
    x-on:offline.window="offline = true"
    x-cloak
    x-show="offline"
    x-transition.opacity.duration.200ms
    role="status"
    class="fixed inset-x-3 top-[calc(0.75rem+env(safe-area-inset-top))] z-50 mx-auto flex w-fit max-w-[calc(100%-1.5rem)] items-center gap-2 rounded-full bg-ink-900 px-4 py-2 text-sm text-white shadow-card-hover"
>
    <x-ts-icon icon="signal-slash" class="size-5 shrink-0 text-accent-500" />
    آفلاین هستید؛ صفحه‌هایی که دیده‌اید باز می‌شوند، خرید با برگشتن اتصال.
</div>
