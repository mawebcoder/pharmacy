{{--
    A filter group's header: its name, «بازنشانی» while the group has a value (owner, 2026-11-30), and the chevron.
    Variables: $label, $group (ProductListing::resetFilter), $active (bool).
--}}
<summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-2 font-bold text-ink-900">
    <span class="flex-1">{{ $label }}</span>
    @if ($active)
        <button type="button" wire:click.prevent="resetFilter(@js($group))" class="flex min-h-11 items-center px-1 text-xs font-medium text-primary-700 hover:underline focus-visible:outline-2 focus-visible:outline-primary-700">
            بازنشانی
        </button>
    @endif
    <x-heroicon-s-chevron-down class="size-4 shrink-0 text-ink-500 transition group-open:rotate-180 motion-reduce:transition-none" />
</summary>
