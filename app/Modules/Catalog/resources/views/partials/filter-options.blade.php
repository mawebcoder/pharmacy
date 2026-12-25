{{--
    A filter group's options, each with our own checkbox. Brands and tags always get a search box, other groups when they
    have more than 8 options; it ignores case and Arabic ي/ك against Persian ی/ک. Inside a desktop section the list
    scrolls at 16rem; in the phone panel ($scroll false) the panel scrolls instead and the search box stays pinned under
    the panel's header.
    Variables: $group (FacetGroup), $idPrefix, $scroll (bool).
--}}
@php($hasSearch = in_array($group->key, ['brand', 'tag'], true) || count($group->options) > 8)
<div
    x-data="{
        search: '',
        normalize(text) {
            return text.replace(/ي/g, 'ی').replace(/ك/g, 'ک').replace(/\u200c/g, ' ').toLowerCase().trim();
        },
        matches(label) {
            return this.search.trim() === '' || this.normalize(label).includes(this.normalize(this.search));
        },
    }"
    class="space-y-1 pt-1"
>
    @if ($hasSearch)
        <div @class(['sticky top-12 z-10 bg-card pb-2' => ! $scroll, 'pb-2' => $scroll])>
            <label class="sr-only" for="{{ $idPrefix }}-search-{{ $group->key }}">جستجو در {{ $group->label }}</label>
            <input
                id="{{ $idPrefix }}-search-{{ $group->key }}"
                type="search"
                x-model="search"
                placeholder="جستجو در {{ $group->label }}"
                class="h-10 w-full rounded-md border-0 bg-surface-50 px-3 text-sm ring-1 ring-line-300 focus:ring-2 focus:ring-primary-700"
            >
        </div>
    @endif

    <ul @class(['space-y-1', 'max-h-64 overflow-y-auto' => $scroll])>
        @foreach ($group->options as $option)
            @php($model = ['brand' => 'brands', 'tag' => 'tags'][$group->key] ?? null)
            @php($isChecked = in_array($option->id, $this->selectedFacetValues($group->key), true))
            <li x-show="matches(@js($option->label))" wire:key="{{ $idPrefix }}-{{ $group->key }}-{{ $option->id }}-{{ (int) $isChecked }}">
                <label class="flex min-h-10 cursor-pointer items-center gap-3 rounded-md px-1 text-sm text-ink-900 hover:bg-surface-50">
                    {{-- Our own box, not the browser's (owner, 2026-11-30). --}}
                    <span class="relative grid size-5 shrink-0 place-items-center">
                        <input
                            type="checkbox"
                            value="{{ $option->id }}"
                            @if ($model) wire:model.live="{{ $model }}" @else wire:click="toggleAttributeValue(@js($group->key), {{ $option->id }})" @checked($isChecked) @endif
                            class="peer size-5 cursor-pointer appearance-none rounded-md border-2 border-line-300 bg-card transition-colors checked:border-primary-700 checked:bg-primary-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700 motion-reduce:transition-none"
                        >
                        <x-heroicon-m-check class="pointer-events-none absolute size-4 text-white opacity-0 peer-checked:opacity-100" aria-hidden="true" />
                    </span>
                    <span class="flex-1">{{ $option->label }}</span>
                </label>
            </li>
        @endforeach
    </ul>

    @if ($hasSearch)
        <p x-show="! @js(array_map(fn ($option): string => $option->label, $group->options)).some((label) => matches(label))" x-cloak class="px-1 py-3 text-sm text-ink-500">موردی پیدا نشد.</p>
    @endif
</div>
