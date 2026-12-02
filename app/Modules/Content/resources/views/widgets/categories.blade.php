{{--
    Categories widget: up to 6 categories as text cards (owner, 2026-12-03: categories show no images). Two columns on
    a phone, three on a tablet, all six in one row on a wide screen.
--}}
@php($categories = $items)

@if ($categories->isNotEmpty())
    <section aria-label="{{ $widget->getTitleFa() ?? 'دسته‌بندی‌ها' }}">
        @include('content::widgets.heading', ['title' => $widget->getTitleFa(), 'href' => route('categories.index')])
        <ul class="grid grid-cols-2 gap-2 md:grid-cols-3 md:gap-3 xl:grid-cols-6">
            @foreach ($categories as $category)
                <li wire:key="widget-{{ $widget->getId() }}-category-{{ $category->getId() }}">
                    <x-catalog::category-card :href="$category->url()" :name="$category->getNameFa()" />
                </li>
            @endforeach
        </ul>
    </section>
@endif
