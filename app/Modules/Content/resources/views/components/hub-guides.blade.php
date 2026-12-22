{{--
    «مجلهٔ سلامت» on a hub's page (a category, subcategory or tag; owner, 2026-12-15): one quiet line of links to the
    published guides that name this page as their hub, like the «خرید بر اساس نیاز» line. Nothing when there is none.
    <x-content::hub-guides :type="\App\Modules\Content\Enums\PageHubType::Tag" :id="$tag->getId()" />
--}}
@props(['type', 'id'])

@php($guides = app(\App\Modules\Content\Queries\Guides::class)->forHub($type, (int) $id))

@if ($guides->isNotEmpty())
    <nav aria-label="مجلهٔ سلامت" {{ $attributes->class('max-w-3xl text-sm leading-7 text-ink-500') }}>
        <span class="font-bold text-ink-900">مجلهٔ سلامت:</span>
        @foreach ($guides as $guide)
            <a href="{{ $guide->url() }}" wire:navigate.hover wire:key="hub-guide-{{ $guide->getId() }}" class="text-primary-700 hover:underline focus-visible:outline-2 focus-visible:outline-primary-700">{{ $guide->getTitle() }}</a>@if (! $loop->last)<span aria-hidden="true">، </span>@endif
        @endforeach
    </nav>
@endif
