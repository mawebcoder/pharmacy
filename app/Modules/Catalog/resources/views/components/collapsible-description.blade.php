{{--
    A rich-editor description (brand, category, subcategory, tag) folded to its first lines, the last of them faded under a
    blur (measured from the text, so a title or a paragraph gap never cuts a line in half), until «مشاهده بیشتر» slides
    the rest open. All of it is in the HTML, folded or not, so search engines read the whole text. The slot goes at the end
    of the folded text (the page's related tag links).
    <x-catalog::collapsible-description :description="$brand->getDescription()" :lines="3" />
--}}
@props(['description', 'lines' => 3])

<div
    x-data="{
        expanded: false,
        more: false,
        collapsed: 0,
        fade: 0,
        full: 0,
        measure() {
            const text = this.$refs.text;
            const top = text.getBoundingClientRect().top;
            const walker = document.createTreeWalker(text, NodeFilter.SHOW_TEXT);
            const range = document.createRange();
            const bottoms = [];
            while (walker.nextNode()) {
                range.selectNodeContents(walker.currentNode);
                for (const rect of range.getClientRects()) {
                    const bottom = rect.bottom - top;
                    if (rect.width > 0 && ! bottoms.some((seen) => Math.abs(seen - bottom) < 6)) bottoms.push(bottom);
                }
            }
            bottoms.sort((a, b) => a - b);
            this.full = text.scrollHeight;
            this.more = bottoms.length > {{ $lines }};
            this.collapsed = this.more ? Math.ceil(bottoms[{{ $lines - 1 }}]) + 2 : this.full;
            this.fade = this.more ? Math.ceil(bottoms[{{ $lines - 1 }}] - bottoms[{{ $lines - 2 }}]) + 4 : 0;
        },
    }"
    x-init="$nextTick(() => measure())"
    x-on:resize.window.debounce.200ms="measure()"
    {{ $attributes->class('max-w-3xl') }}
>
    <div class="relative">
        <div
            x-ref="text"
            x-bind:style="more && { height: (expanded ? full : collapsed) + 'px' }"
            class="page-content overflow-hidden text-sm leading-7 text-ink-500 transition-[height] duration-300 ease-out motion-reduce:transition-none"
        >
            {!! \App\Modules\Catalog\Support\DescriptionHtml::toHtml($description) !!}
            {{ $slot }}
        </div>
        <div
            x-show="more && ! expanded"
            x-cloak
            x-transition.opacity.duration.200ms
            x-bind:style="{ height: fade + 'px' }"
            class="pointer-events-none absolute inset-x-0 bottom-0 bg-gradient-to-b from-surface-50/0 to-surface-50 backdrop-blur-[2px]"
            aria-hidden="true"
        ></div>
    </div>
    <button
        type="button"
        x-show="more"
        x-cloak
        x-on:click="full = $refs.text.scrollHeight; expanded = ! expanded"
        x-bind:aria-expanded="expanded"
        class="mt-1 inline-flex min-h-11 items-center gap-1 text-sm font-bold text-primary-700 hover:underline focus-visible:outline-2 focus-visible:outline-primary-700"
    >
        <span x-text="expanded ? 'بستن' : 'مشاهده بیشتر'">مشاهده بیشتر</span>
        <x-heroicon-s-chevron-down class="size-4 transition-transform motion-reduce:transition-none" x-bind:class="expanded && 'rotate-180'" />
    </button>
</div>
