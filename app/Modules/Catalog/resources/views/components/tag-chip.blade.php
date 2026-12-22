{{--
    One nutrient / need chip (roadmap B10 chip): its name, linking to /t/{slug}; tags take no icon (owner, 2026-12-10).
    With :with-photo="true" (the home tags slider) a tag that has a photo shows it as a 36 px circle before its name
    (owner, 2026-12-23); a tag without one stays a plain chip. Used by <x-catalog::tag-chips> and the home tags slider.
    <x-catalog::tag-chip :tag="$tag" :current="$isCurrent" />
--}}
@props([
    'tag',
    'current' => false,
    'withPhoto' => false,
])

@php($photo = $withPhoto ? $tag->getPhoto() : null)

<a
    href="{{ route('tags.show', $tag) }}"
    wire:navigate.hover
    @if ($current) aria-current="page" @endif
    {{ $attributes->class([
        'flex items-center rounded-full border text-sm whitespace-nowrap focus-visible:outline-2 focus-visible:outline-primary-700',
        'h-12 gap-2.5 ps-1.5 pe-4' => $photo,
        'h-11 px-4' => ! $photo,
        'border-primary-700 bg-primary-700 text-white' => $current,
        'border-line-200 bg-card text-ink-900 hover:border-primary-300 hover:text-primary-700' => ! $current,
    ]) }}
>
    @if ($photo)
        <span class="size-9 shrink-0 overflow-hidden rounded-full bg-media">
            <x-media::picture :media="$photo" slot-name="tag-chip" alt="" class="size-full object-cover" />
        </span>
    @endif
    {{ $tag->getNameFa() }}
</a>
