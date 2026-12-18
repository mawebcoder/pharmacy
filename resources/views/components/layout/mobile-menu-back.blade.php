{{--
    The title of a nested slide in the phone menu (x-layout.mobile-menu): a back button that closes only this slide,
    showing the one under it, then the slide's name.
    <x-layout.mobile-menu-back slide="site-menu-brands" label="برندها" />
--}}
@props(['slide', 'label'])

<span class="-ms-3 flex items-center gap-1">
    <button type="button" x-on:click="$tsui.close.slide(@js($slide))" class="grid size-11 shrink-0 place-items-center rounded-full text-ink-900 hover:bg-surface-50 focus-visible:outline-2 focus-visible:outline-primary-700" aria-label="بازگشت">
        <x-heroicon-s-arrow-right class="size-5" />
    </button>
    <span class="text-ink-900">{{ $label }}</span>
</span>
