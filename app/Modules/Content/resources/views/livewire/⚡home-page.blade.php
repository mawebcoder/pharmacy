<?php

use App\Modules\Settings\Queries\StoreSettings;
use App\Modules\Seo\Support\StructuredData;
use App\Modules\Seo\Data\SeoMeta;
use App\Modules\Content\Models\HomeWidget;
use App\Modules\Content\Queries\HomeWidgetItems;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * The home page (roadmap B5, B9.2, S14): the live widgets of «چیدمان صفحه اصلی» in the admin's order, each with 1 to
 * 6 items; a widget with nothing to show is left out (HomeWidgetItems). With no widget to show, a short welcome and
 * the featured tags. Only the first widgets, on the first screen, come with the page; each one after them loads
 * when the visitor scrolls near it (content::home-widget; owner, 2026-11-28), except one that waits by itself
 * («بازدیدهای اخیر», HomeWidgetType::loadsOnScroll).
 */
new class extends Component
{
    public const int EAGER_WIDGETS = 2;

    /** What the shop sells, in the title (before « | هوتانا») and the page's only H1 (owner, 2026-12-02). */
    public const string HEADLINE = 'خرید آنلاین محصولات آرایشی، بهداشتی و مکمل';

    /**
     * The headline as title, the default description, and the store's JSON-LD (roadmap S38).
     */
    public function render(StoreSettings $settings): \Illuminate\Contracts\View\View
    {
        return $this->view()->title(self::HEADLINE)
            ->layoutData(['seo' => new SeoMeta(structuredData: StructuredData::store($settings))]);
    }

    /**
     * The first live widgets with their items (left out when empty); the rest without items, loaded later.
     *
     * @return list<array{widget: HomeWidget, items: Collection<int, Model>|null, lazy: bool}>
     */
    #[Computed]
    public function widgets(): array
    {
        $widgetItems = app(HomeWidgetItems::class);
        $widgets = [];

        foreach (HomeWidget::query()->live()->get() as $index => $widget) {
            if ($index >= self::EAGER_WIDGETS && ! $widget->getType()->loadsOnScroll()) {
                $widgets[] = ['widget' => $widget, 'items' => null, 'lazy' => true];

                continue;
            }

            $items = $widgetItems->for($widget);

            if (! $items instanceof Collection || $items->isNotEmpty()) {
                $widgets[] = ['widget' => $widget, 'items' => $items, 'lazy' => false];
            }
        }

        return $widgets;
    }
};
?>

<div class="space-y-8 xl:space-y-10">
    @if ($this->widgets !== [])
        {{-- The widgets have no heading of their own for the page; search engines and screen readers get this one. --}}
        <h1 class="sr-only">{{ config('app.display_name') }}؛ {{ $this::HEADLINE }}</h1>
    @endif
    @forelse ($this->widgets as ['widget' => $widget, 'items' => $items, 'lazy' => $lazy])
        <div wire:key="home-widget-{{ $widget->getId() }}">
            @if ($lazy)
                <livewire:content::home-widget :widget-id="$widget->getId()" :type="$widget->getType()->value" :wire:key="'lazy-home-widget-'.$widget->getId()" />
            @else
                @include('content::widgets.'.$widget->getType()->value, ['widget' => $widget, 'items' => $items, 'first' => $loop->first, 'eager' => true])
            @endif
        </div>
    @empty
        <section class="rounded-card bg-primary-50 px-6 py-10 text-center md:py-16">
            <h1 class="text-2xl font-bold text-primary-800 xl:text-3xl">{{ config('app.display_name') }}</h1>
            <p class="mt-3 text-ink-500 md:text-lg">آرایشی، بهداشتی، مکمل و تجهیزات پزشکی با ضمانت اصالت کالا.</p>
        </section>
        <x-catalog::tag-chips />
    @endforelse
</div>
