{{--
    A category as a text card (owner, 2026-12-03: categories show no images): its name and an arrow, used by the home
    categories widget and the categories page. A clay surface that lifts on hover (Soft Clinical; owner, 2026-12-13).
    <x-catalog::category-card :href="$category->url()" :name="$category->getNameFa()" />
--}}
@props(['href', 'name'])

<a
    href="{{ $href }}"
    wire:navigate.hover
    {{ $attributes->class('group flex h-full min-h-14 items-center gap-2 clay ps-4 pe-3 py-2 text-ink-900 transition hover:-translate-y-0.5 hover:text-primary-700 motion-reduce:hover:translate-y-0 focus-visible:outline-2 focus-visible:outline-primary-700 motion-reduce:transition-none') }}
>
    <span class="line-clamp-2 min-w-0 flex-1 text-sm leading-6 font-bold">{{ $name }}</span>
    <span class="grid size-7 shrink-0 place-items-center rounded-full bg-primary-50 text-primary-700 transition-colors group-hover:bg-primary-700 group-hover:text-white motion-reduce:transition-none" aria-hidden="true">
        <x-heroicon-s-chevron-left class="size-4" />
    </span>
</a>
