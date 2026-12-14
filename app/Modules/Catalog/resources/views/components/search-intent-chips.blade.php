{{--
    A row of concern or ingredient chips in the search panel (owner, 2026-12-14): «مشکل و نیاز» or «ماده مؤثره», each
    linking to its tag page, with the count of products for sale when known. Links are options, so the arrow keys reach
    them. Swipeable, like the category row.
    <x-catalog::search-intent-chips type="need" title="خرید بر اساس مشکل" :links="$links" :all-url="route('needs.index')" />
--}}
@props([
    'type',
    'title',
    'links',
    'allUrl' => null,
    'headingClass' => 'text-sm font-bold text-ink-900',
])

@use('App\Modules\Shared\Support\PersianDigits')

@if ($links !== [])
    <section aria-label="{{ $title }}" {{ $attributes }}>
        <div class="mb-1 flex items-center justify-between gap-2">
            <p class="flex items-center gap-1.5 {{ $headingClass }}">
                @if ($type === 'need')
                    <x-heroicon-s-heart class="size-4 text-primary-700" />
                @else
                    <x-heroicon-s-beaker class="size-4 text-primary-700" />
                @endif
                {{ $title }}
            </p>
            @if ($allUrl !== null)
                <a href="{{ $allUrl }}" wire:navigate class="flex min-h-11 items-center gap-1 text-sm font-bold text-primary-700 hover:underline">
                    همه
                    <x-heroicon-s-chevron-left class="size-4" />
                </a>
            @endif
        </div>
        <ul class="scrollbar-none -mx-1 flex gap-2 overflow-x-auto px-1 py-1">
            @foreach ($links as $link)
                <li wire:key="search-{{ $type }}-{{ md5($link['url']) }}" class="shrink-0">
                    <a
                        role="option"
                        href="{{ $link['url'] }}"
                        wire:navigate
                        class="flex h-10 items-center gap-1.5 rounded-full border border-primary-200 bg-primary-50 px-4 text-sm whitespace-nowrap text-ink-900 hover:border-primary-300 hover:text-primary-700 focus:border-primary-700 focus:outline-none"
                    >
                        {{ $link['name'] }}
                        @isset($link['count'])
                            <span class="text-xs text-ink-500">{{ PersianDigits::toPersian($link['count']) }} محصول</span>
                        @endisset
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif
