{{--
    Need / nutrient tags as one quiet line of text links to /t/{slug}, for the bottom of a page: product lists filter by tag
    in «نیاز و ترکیب», so the chips no longer sit above them (owner, 2026-12-10), but the tag pages keep their internal
    links, in plain sight for shoppers and search engines alike (never hidden: Google treats hidden links as spam).
    <x-catalog::related-tags :tags="$tags" label="خرید بر اساس نیاز" />
--}}
@props([
    'tags',
    'label',
])

@if ($tags->isNotEmpty())
    <nav aria-label="{{ $label }}" {{ $attributes->class('text-sm leading-7 text-ink-500') }}>
        <span class="font-bold text-ink-900">{{ $label }}:</span>
        @foreach ($tags as $tag)
            <a href="{{ route('tags.show', $tag) }}" wire:navigate.hover wire:key="related-tag-{{ $tag->getId() }}" class="text-primary-700 hover:underline focus-visible:outline-2 focus-visible:outline-primary-700">{{ $tag->getNameFa() }}</a>@if (! $loop->last)<span aria-hidden="true">، </span>@endif
        @endforeach
    </nav>
@endif
