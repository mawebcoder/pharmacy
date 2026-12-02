{{--
    Category and brand rows of the search panel (owner, 2026-11-15), each row swipeable: categories as text chips (no
    images, owner 2026-12-03), brands as round logos. Matching ones while typing; the admin's pinned ones (SearchShortcuts) in the empty
    box and when nothing matches. Links are options, so the arrow keys reach them.
    <x-catalog::search-shortcuts :categories="$categories" :brands="$brands" categories-title="دسته‌بندی‌ها" />
--}}
@props([
    'categories',
    'brands',
    'categoriesTitle' => 'دسته‌بندی‌ها',
    'brandsTitle' => 'برندها',
    'headingClass' => 'text-sm font-bold text-ink-900',
])

@foreach ([['category', $categories, $categoriesTitle], ['brand', $brands, $brandsTitle]] as [$type, $items, $title])
    @if ($items->isNotEmpty())
        <section aria-label="{{ $title }}" {{ $attributes }}>
            <p class="mb-1 {{ $headingClass }}">{{ $title }}</p>
            <ul @class(['scrollbar-none -mx-1 flex overflow-x-auto px-1', 'gap-2 py-1' => $type === 'category'])>
                @foreach ($items as $item)
                    <li wire:key="search-{{ $type }}-{{ class_basename($item) }}-{{ $item->getId() }}" @class(['shrink-0', 'w-20' => $type !== 'category'])>
                        @if ($type === 'category')
                            <a
                                role="option"
                                href="{{ $item->url() }}"
                                wire:navigate
                                class="flex h-10 items-center rounded-full border border-line-200 bg-card px-4 text-sm whitespace-nowrap text-ink-900 hover:border-primary-300 hover:text-primary-700 focus:border-primary-700 focus:bg-primary-50 focus:outline-none"
                            >{{ $item->getNameFa() }}</a>
                        @else
                            <a
                                role="option"
                                href="{{ route('brands.show', $item->getSlug()) }}"
                                wire:navigate
                                class="flex flex-col items-center gap-1.5 rounded-card p-1.5 text-center hover:bg-surface-50 focus:bg-primary-50 focus:outline-none"
                            >
                                <span class="grid size-14 place-items-center overflow-hidden rounded-full bg-media p-2">
                                    @if ($item->getLogo())
                                        <x-media::picture :media="$item->getLogo()" slot-name="brand-logo" alt="" class="size-full object-contain" />
                                    @else
                                        <span class="text-xs font-bold text-ink-500">{{ mb_substr($item->getNameFa(), 0, 2) }}</span>
                                    @endif
                                </span>
                                <span class="line-clamp-2 text-xs leading-4 text-ink-900">{{ $item->getNameFa() }}</span>
                            </a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
@endforeach
