{{--
    A filter group's options, each with our own checkbox; more than 8 get a search box. Inside a desktop section the
    list scrolls at 16rem; in the phone panel ($scroll false) the panel scrolls instead.
    Variables: $group (FacetGroup), $idPrefix, $scroll (bool).
--}}
<div x-data="{ search: '' }" class="space-y-1 pt-1">
    @if (count($group->options) > 8)
        <label class="sr-only" for="{{ $idPrefix }}-search-{{ $group->key }}">جستجو در {{ $group->label }}</label>
        <input
            id="{{ $idPrefix }}-search-{{ $group->key }}"
            type="search"
            x-model="search"
            placeholder="جستجو در {{ $group->label }}"
            class="mb-2 h-10 w-full rounded-md border-0 bg-surface-50 px-3 text-sm ring-1 ring-line-300 focus:ring-2 focus:ring-primary-700"
        >
    @endif

    <ul @class(['space-y-1', 'max-h-64 overflow-y-auto' => $scroll])>
        @foreach ($group->options as $option)
            @php($isBrand = $group->key === 'brand')
            @php($isChecked = $isBrand ? in_array($option->id, $this->brands) : in_array($option->id, $this->selectedAttributeValues($group->key), true))
            <li x-show="search === '' || @js($option->label).includes(search)" wire:key="{{ $idPrefix }}-{{ $group->key }}-{{ $option->id }}-{{ (int) $isChecked }}">
                <label class="flex min-h-10 cursor-pointer items-center gap-3 rounded-md px-1 text-sm text-ink-900 hover:bg-surface-50">
                    {{-- Our own box, not the browser's (owner, 2026-11-30). --}}
                    <span class="relative grid size-5 shrink-0 place-items-center">
                        <input
                            type="checkbox"
                            value="{{ $option->id }}"
                            @if ($isBrand) wire:model.live="brands" @else wire:click="toggleAttributeValue(@js($group->key), {{ $option->id }})" @checked($isChecked) @endif
                            class="peer size-5 cursor-pointer appearance-none rounded-md border-2 border-line-300 bg-card transition-colors checked:border-primary-700 checked:bg-primary-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700 motion-reduce:transition-none"
                        >
                        <x-heroicon-m-check class="pointer-events-none absolute size-4 text-white opacity-0 peer-checked:opacity-100" aria-hidden="true" />
                    </span>
                    <span class="flex-1">{{ $option->label }}</span>
                </label>
            </li>
        @endforeach
    </ul>
</div>
