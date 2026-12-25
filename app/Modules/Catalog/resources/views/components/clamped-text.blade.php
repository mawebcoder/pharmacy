{{--
    Plain text (a comment or its answer, owner 2026-12-24) folded to its first lines until «مشاهده بیشتر» opens the rest,
    like the descriptions' fold. The button shows only when the text is longer than the fold (measured in the browser);
    all of the text is in the HTML either way.
    <x-catalog::clamped-text :text="$card->body" :lines="5" class="mt-3 leading-8 text-ink-900" />
--}}
@props(['text', 'lines' => 5])

<div x-data="{ expanded: false, more: false }" x-init="$nextTick(() => (more = $refs.text.scrollHeight > $refs.text.clientHeight + 1))" x-on:resize.window.debounce.200ms="if (! expanded) more = $refs.text.scrollHeight > $refs.text.clientHeight + 1">
    <p x-ref="text" x-bind:style="! expanded && { display: '-webkit-box', '-webkit-box-orient': 'vertical', '-webkit-line-clamp': '{{ (int) $lines }}', overflow: 'hidden' }" {{ $attributes->class('whitespace-pre-line') }}>{{ $text }}</p>
    <button
        type="button"
        x-show="more"
        x-cloak
        x-on:click="expanded = ! expanded"
        x-bind:aria-expanded="expanded"
        class="inline-flex min-h-11 items-center gap-1 text-sm font-bold text-primary-700 hover:underline focus-visible:outline-2 focus-visible:outline-primary-700"
    >
        <span x-text="expanded ? 'بستن' : 'مشاهده بیشتر'">مشاهده بیشتر</span>
        <x-heroicon-s-chevron-down class="size-4 transition-transform motion-reduce:transition-none" x-bind:class="expanded && 'rotate-180'" />
    </button>
</div>
