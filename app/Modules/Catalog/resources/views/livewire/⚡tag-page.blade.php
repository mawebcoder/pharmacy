<?php

use App\Modules\Seo\Support\StructuredData;
use App\Modules\Seo\Support\SeoText;
use App\Modules\Seo\Data\SeoMeta;
use App\Modules\Catalog\Enums\TagType;
use App\Modules\Catalog\Models\Tag;
use Livewire\Component;

/**
 * Tag page (roadmap B5 /t/{slug}, B9.3): the products of a nutrient or need tag, and under them its intro, folded, ending
 * in the other featured tags (owner, 2026-12-10), then a «راهنماها» line of the guides whose hub it is (owner,
 * 2026-12-15), with its own SEO title and description when an admin wrote them.
 * A tag with fewer than Tag::MIN_INDEXABLE_PRODUCTS products for sale stays out of search results and the sitemap
 * (owner, 2026-12-19). A need tag's trail goes through «خرید بر اساس نیاز» (/needs;
 * owner, 2026-12-14).
 */
new class extends Component
{
    public Tag $tag;

    public function mount(string $slug): void
    {
        $this->tag = Tag::query()->where(Tag::COLUMN_SLUG, $slug)->firstOrFail();
    }

    public function isNeed(): bool
    {
        return $this->tag->getType() === TagType::Need;
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return $this->view([
            'otherTags' => Tag::query()->featured()->whereKeyNot($this->tag->getId())->limit(12)->get(),
        ])->title($this->tag->getSeoTitle() ?? $this->tag->getNameFa())
            ->layoutData(['seo' => new SeoMeta(
                description: SeoText::description($this->tag->getSeoDescription(), $this->tag->getDescription(), 'خرید آنلاین محصولات '.$this->tag->getNameFa().' در هوتانا.'),
                noindex: $this->tag->products()->sellable()->count() < Tag::MIN_INDEXABLE_PRODUCTS,
                structuredData: [StructuredData::breadcrumbs(array_values(array_filter([
                    ['name' => (string) config('app.display_name'), 'url' => route('home')],
                    $this->isNeed() ? ['name' => 'خرید بر اساس نیاز', 'url' => route('needs.index')] : null,
                    ['name' => $this->tag->getNameFa(), 'url' => route('tags.show', $this->tag)],
                ])))],
            )]);
    }
};
?>

<div class="space-y-3 md:space-y-6">
    <nav aria-label="مسیر صفحه" class="text-sm text-ink-500 max-md:hidden">
        <ol class="flex flex-wrap items-center gap-1">
            <li><a href="{{ route('home') }}" wire:navigate class="hover:text-primary-700">خانه</a></li>
            <li aria-hidden="true">/</li>
            @if ($this->isNeed())
                <li><a href="{{ route('needs.index') }}" wire:navigate class="hover:text-primary-700">خرید بر اساس نیاز</a></li>
                <li aria-hidden="true">/</li>
            @endif
            <li aria-current="page" class="text-ink-900">{{ $tag->getNameFa() }}</li>
        </ol>
    </nav>

    <x-content::banners place="tag" :place-id="$tag->getId()" :priority="true" />

    <header class="space-y-1">
        <h1 class="max-md:sr-only text-2xl font-bold text-ink-900 xl:text-3xl">{{ $tag->getNameFa() }}</h1>
        <p class="text-sm text-ink-500">{{ $tag->getType()->label() }}</p>
    </header>

    <livewire:catalog::product-listing :tag-id="$tag->getId()" />

    {{-- The intro under the products, as on category pages, so shoppers reach the products first; it ends in the other
         featured tags, no longer a chip row above the products (owner, 2026-12-10). --}}
    @if ($tag->getDescription() || $otherTags->isNotEmpty())
        <x-catalog::collapsible-description
            wire:key="description-tag-{{ $tag->getId() }}"
            :description="$tag->getDescription()"
            :lines="5"
            class="border-t border-line-200 pt-6"
        >
            <x-catalog::related-tags :tags="$otherTags" label="نیازهای دیگر" class="mt-4" />
        </x-catalog::collapsible-description>
    @endif

    {{-- The guides that lead here, always in sight (owner, 2026-12-15). --}}
    <x-content::hub-guides :type="\App\Modules\Content\Enums\PageHubType::Tag" :id="$tag->getId()" />
</div>
