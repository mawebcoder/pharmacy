{{--
    Share button of the product page (owner, 2026-12-03): on phones and tablets it opens the system share sheet with the
    product's short link (/p/{code}); on desktop, or where the sheet is missing (some in-app browsers), it copies the link
    and says so in a toast. Closing the sheet without sharing does nothing.
    <x-catalog::share-button :product="$product" />
--}}
@props(['product'])

@php
    $shareData = [
        'title' => $product->getNameFa(),
        'text' => $product->getNameFa().' در هوتانا',
        'url' => $product->shareUrl(),
    ];
@endphp

<button
    type="button"
    x-data="{
        data: @js($shareData),
        async share() {
            if (navigator.share && window.matchMedia('(pointer: coarse)').matches && (navigator.canShare?.(this.data) ?? true)) {
                try {
                    await navigator.share(this.data);

                    return;
                } catch (error) {
                    if (error.name === 'AbortError') {
                        return;
                    }
                }
            }

            const toast = window.$tsui.interaction('toast');
            (await this.$copy(this.data.url)) ? toast.success('لینک کپی شد').send() : toast.warning('کپی نشد', this.data.url).send();
        },
    }"
    x-on:click.prevent="share()"
    aria-label="اشتراک‌گذاری"
    data-share-url="{{ $shareData['url'] }}"
    {{ $attributes->class('grid size-11 place-items-center rounded-full bg-card/90 text-ink-500 shadow-sm hover:text-primary-700 focus-visible:outline-2 focus-visible:outline-primary-700') }}
>
    <x-heroicon-o-share class="size-5" aria-hidden="true" />
</button>
