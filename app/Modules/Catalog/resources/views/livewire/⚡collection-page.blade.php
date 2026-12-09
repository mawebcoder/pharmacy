<?php

use App\Modules\Seo\Support\SeoText;
use App\Modules\Seo\Data\SeoMeta;
use App\Modules\Catalog\Enums\CollectionKind;
use App\Modules\Catalog\Models\ProductCollection;
use Illuminate\Http\Exceptions\HttpResponseException;
use Livewire\Component;

/**
 * Collection page (roadmap S14 /collections/{slug}): the collection's products with the usual filters, in the
 * admin's order by default («پیشنهادی»). Outside its schedule, or when inactive, it follows its kind (collection SEO
 * strategy, owner 2026-12-08): a seasonal collection stays up with an off-season note, a temporary one redirects
 * permanently (301) to its redirect path or the collections list, and an evergreen one is not found. A temporary
 * collection, or one the admin marked «don't index», tells search engines not to index it.
 */
new class extends Component
{
    public ProductCollection $collection;

    public function mount(string $slug): void
    {
        $collection = ProductCollection::query()->with('media')->where(ProductCollection::COLUMN_SLUG, $slug)->firstOrFail();

        if (! $collection->isVisible() && ! $collection->isOffSeason()) {
            if ($collection->getKind() !== CollectionKind::Temporary) {
                abort(404);
            }

            throw new HttpResponseException(redirect()->to($collection->getRedirectTo() ?? route('collections.index', absolute: false), 301));
        }

        $this->collection = $collection;
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return $this->view()->title($this->collection->getSeoTitle() ?? $this->collection->getNameFa())
            ->layoutData(['seo' => new SeoMeta(
                description: SeoText::description($this->collection->getSeoDescription(), $this->collection->getDescription(), $this->collection->getNameFa().' در هوتانا.'),
                noindex: $this->collection->keepsOutOfSearch(),
            )]);
    }
};
?>

<div class="space-y-3 md:space-y-6">
    <nav aria-label="مسیر صفحه" class="text-sm text-ink-500 max-md:hidden">
        <ol class="flex flex-wrap items-center gap-1">
            <li><a href="{{ route('home') }}" wire:navigate class="hover:text-primary-700">خانه</a></li>
            <li aria-hidden="true">/</li>
            <li><a href="{{ route('collections.index') }}" wire:navigate class="hover:text-primary-700">کالکشن‌ها</a></li>
            <li aria-hidden="true">/</li>
            <li aria-current="page" class="text-ink-900">{{ $collection->getNameFa() }}</li>
        </ol>
    </nav>

    <x-content::banners place="collection" :place-id="$collection->getId()" :priority="true" />

    <header @class(['space-y-1', 'max-md:contents' => ! $collection->getDescription()])>
        <h1 class="max-md:sr-only flex items-center gap-2 text-2xl font-bold text-ink-900 xl:text-3xl">
            @if ($collection->getIcon())
                <x-media::picture :media="$collection->getIcon()" slot-name="category-chip" alt="" :priority="true" class="size-7 object-contain" />
            @endif
            {{ $collection->getNameFa() }}
        </h1>
        @if ($collection->getDescription())
            <p class="text-ink-500">{{ $collection->getDescription() }}</p>
        @endif
    </header>

    @if ($collection->isOffSeason())
        <p class="flex items-start gap-2 rounded-card border border-warning-500 bg-warning-500/10 p-3 text-sm leading-7 text-ink-900" role="note">
            <x-heroicon-s-calendar-days class="mt-1 size-5 shrink-0 text-warning-500" />
            @if ($collection->getStartsAt()?->isFuture())
                <span>این کالکشن فصلی است و از <strong>@jalali($collection->getStartsAt())</strong> شروع می‌شود؛ محصولات آن را از همین حالا می‌توانید ببینید.</span>
            @else
                <span>فصل این کالکشن به پایان رسیده است؛ محصولات آن را همچنان می‌توانید ببینید و بخرید.</span>
            @endif
        </p>
    @endif

    <livewire:catalog::product-listing :collection-id="$collection->getId()" />
</div>
