<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Livewire;

use App\Modules\Catalog\Data\FacetGroup;
use App\Modules\Catalog\Data\ListingCriteria;
use App\Modules\Catalog\Data\ListingResult;
use App\Modules\Catalog\Enums\ListingSort;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Queries\ProductListing as ProductListingQuery;
use App\Modules\Catalog\Support\AnalyticsItems;
use App\Modules\Seo\Data\ShareImage;
use App\Modules\Seo\Support\ListingSharePreview;
use App\Modules\Shared\Livewire\Concerns\SendsAnalyticsEvents;
use App\Modules\Shared\Support\PersianDigits;
use App\Modules\Shared\Support\Toman;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The product list of the category, brand, tag and search pages (roadmap B9.3): filters with counts, applied
 * filter chips, sort, and a grid that loads 20 more products as the shopper scrolls near its end, on every screen
 * (owner, 2026-11-27; replaces the numbered pages and «نمایش بیشتر» of S12). Filters live in the URL so lists can be shared.
 * Page numbers alongside the scroll (owner, 2026-12-13): ?page=N opens the list at its Nth 20, a «صفحه N» divider starts
 * each 20, the address bar's ?page= follows the 20 on screen, and numbered page links close the list.
 * GA4 (owner, 2026-12-11): view_item_list on opening, filter_list when a filter changes; cards send select_item.
 * <livewire:catalog::product-listing :category-id="$category->getId()" />
 *
 * @property-read ListingResult $result
 */
final class ProductListing extends Component
{
    use SendsAnalyticsEvents;

    public const int PER_PAGE = 20;

    public const array DISCOUNT_STEPS = [10, 20, 30, 50];

    #[Locked]
    public ?int $categoryId = null;

    #[Locked]
    public ?int $subcategoryId = null;

    #[Locked]
    public ?int $brandId = null;

    #[Locked]
    public ?int $tagId = null;

    #[Locked]
    public ?int $collectionId = null;

    #[Locked]
    public ?string $query = null;

    /**
     * Route name for product links with {searchLog}, {product}, {slug} (search results record clicks), or null.
     */
    #[Locked]
    public ?string $productRoute = null;

    /** @var array<string, int|string> extra route parameters for $productRoute */
    #[Locked]
    public array $productRouteParameters = [];

    /** @var list<int> */
    #[Url(as: 'brand', except: [])]
    public array $brands = [];

    /**
     * Need / nutrient tags («نیاز و ترکیب»), on every list but a tag's own page.
     *
     * @var list<int>
     */
    #[Url(as: 'tag', except: [])]
    public array $tags = [];

    /**
     * Attribute filters: attribute code => value ids. Not "$attributes", which Livewire uses itself. Typed loosely
     * because the values come from the address bar; read them through selectedAttributeValues().
     *
     * @var array<string, mixed>
     */
    #[Url(as: 'f', except: [])]
    public array $filters = [];

    /** Toman, as typed by the shopper. */
    #[Url(as: 'min')]
    public ?int $minPrice = null;

    #[Url(as: 'max')]
    public ?int $maxPrice = null;

    #[Url(as: 'stock')]
    public bool $inStock = false;

    #[Url(as: 'off')]
    public ?int $discount = null;

    /**
     * Products with a live flash deal (S28): where the home page row's «مشاهده همه» lands, with every filter. Not in the
     * filter panel (owner, 2026-11-17); shown as a chip that clears it.
     */
    #[Url(as: 'deal')]
    public bool $flashDeal = false;

    #[Url(except: '')]
    public string $sort = '';

    /** How many products are loaded from the list's start: PER_PAGE more each time the shopper scrolls near the end. */
    public int $shown = self::PER_PAGE;

    /** The page the list opened at (?page=N); «نمایش کالاهای قبلی» brings the earlier pages back one at a time. */
    public int $firstPage = 1;

    /** The list's address without query, for the crawlable page links (roadmap S38). */
    #[Locked]
    public string $listUrl = '';

    /** The deepest page a ?page=N address opens (it loads N × PER_PAGE products to show the last PER_PAGE). */
    public const int MAX_CRAWL_PAGES = 50;

    /**
     * ?page=N opens the list at its Nth page, so each page shows its own 20 (search engines follow the page links;
     * shoppers scroll on). A page past the list's end is not found.
     */
    public function mount(): void
    {
        $this->listUrl = request()->url();
        $this->firstPage = max(1, min(self::MAX_CRAWL_PAGES, (int) request()->query('page', '1')));
        $this->shown = $this->firstPage * self::PER_PAGE;

        if ($this->firstPage > 1 && $this->firstPage > $this->lastPage()) {
            abort(404);
        }

        $this->sendListView();
        $this->describeSharePreview();
    }

    /**
     * The page's link preview (owner, 2026-12-13): the applied filters' names and the first product's share photo, for
     * pages without an image of their own (categories, tags, collections, all products).
     */
    private function describeSharePreview(): void
    {
        $first = $this->productPages()[$this->firstPage][0] ?? null;

        app(ListingSharePreview::class)->describe(
            array_column($this->appliedFilters(), 'label'),
            $first === null ? null : ShareImage::of($first->getMainImage(), $first->getNameFa()),
        );
    }

    /**
     * GA4's item_list_id of this list (owner, 2026-12-11): which page it is, by id, e.g. category_12, tag_5 or search.
     */
    public function analyticsListId(): string
    {
        return match (true) {
            $this->query !== null => 'search',
            $this->collectionId !== null => 'collection_'.$this->collectionId,
            $this->tagId !== null => 'tag_'.$this->tagId,
            $this->brandId !== null => 'brand_'.$this->brandId,
            $this->subcategoryId !== null => 'subcategory_'.$this->subcategoryId,
            $this->categoryId !== null => 'category_'.$this->categoryId,
            $this->flashDeal => 'deals',
            default => 'all_products',
        };
    }

    /**
     * A page's address for search engines and shoppers, only on the unfiltered list (filtered ones are not indexed).
     */
    public function pageUrl(int $page): ?string
    {
        if (! $this->hasPageLinks() || $page < 1 || $page > min($this->lastPage(), self::MAX_CRAWL_PAGES)) {
            return null;
        }

        return $page === 1 ? $this->listUrl : $this->listUrl.'?page='.$page;
    }

    public function nextPageUrl(): ?string
    {
        return $this->pageUrl($this->lastLoadedPage() + 1);
    }

    public function hasPageLinks(): bool
    {
        return $this->listUrl !== '' && $this->query === null && $this->sort === '' && $this->appliedFilters() === [];
    }

    /** How many pages of PER_PAGE the whole list has. */
    public function lastPage(): int
    {
        return max(1, (int) ceil($this->result->products->total() / self::PER_PAGE));
    }

    public function lastLoadedPage(): int
    {
        return intdiv($this->shown, self::PER_PAGE);
    }

    /**
     * The products on screen, by page number: from the page the list opened at to the last one loaded.
     *
     * @return array<int, list<Product>>
     */
    public function productPages(): array
    {
        $offset = ($this->firstPage - 1) * self::PER_PAGE;
        $pages = [];

        foreach (array_chunk(array_slice($this->result->products->items(), $offset), self::PER_PAGE) as $index => $products) {
            $pages[$this->firstPage + $index] = $products;
        }

        return $pages;
    }

    /**
     * The numbered page links below the list: the first, the last, and two either side of the page it opened at.
     *
     * @return list<int|null> page numbers, null for a gap («…»)
     */
    public function pageLinks(): array
    {
        $last = min($this->lastPage(), self::MAX_CRAWL_PAGES);
        $links = [];

        foreach (range(1, $last) as $page) {
            if ($page === 1 || $page === $last || abs($page - $this->firstPage) <= 2) {
                $links[] = $page;
            } elseif (end($links) !== null) {
                $links[] = null;
            }
        }

        return $links;
    }

    /**
     * A changed filter, sort or search starts the list again from its first page, and the page glides back to the top
     * of the list (owner, 2026-11-28; the view listens for "listing-filtered"). The brands and the deal filter go
     * along, so «همه کالاها» can show the picked brand's description or the deals' countdown (owner, 2026-11-30).
     */
    public function updated(string $property): void
    {
        if (! in_array($property, ['shown', 'firstPage'], true)) {
            $this->shown = self::PER_PAGE;
            $this->firstPage = 1;
            unset($this->result);
            $this->dispatch('listing-filtered', brands: $this->brands, flashDeal: $this->flashDeal);
            $this->sendFilterUse(Str::before($property, '.'));
        }
    }

    /**
     * GA4 view_item_list with the page of products the list opened at.
     */
    private function sendListView(): void
    {
        $listId = $this->analyticsListId();
        $offset = ($this->firstPage - 1) * self::PER_PAGE;
        $items = [];

        foreach ($this->productPages()[$this->firstPage] ?? [] as $index => $product) {
            $items[] = AnalyticsItems::fromProduct($product, extra: ['item_list_id' => $listId, 'item_list_name' => $listId, 'index' => $offset + $index]);
        }

        if ($items !== []) {
            $this->sendAnalyticsEvent('view_item_list', ['item_list_id' => $listId, 'item_list_name' => $listId, 'items' => $items]);
        }
    }

    /**
     * GA4 filter_list (a custom event) for a changed filter: its type and the ids or bounds picked, never typed text.
     */
    private function sendFilterUse(string $property): void
    {
        [$type, $value] = match ($property) {
            'brands' => ['brand', implode(',', $this->brands)],
            'tags' => ['tag', implode(',', $this->tags)],
            'filters' => ['attribute', implode(',', array_keys($this->filters))],
            'minPrice', 'maxPrice' => ['price', ($this->minPrice ?? '').'-'.($this->maxPrice ?? '')],
            'inStock' => ['in_stock', $this->inStock ? '1' : '0'],
            'discount' => ['discount', (string) ($this->discount ?? '')],
            'flashDeal' => ['flash_deal', $this->flashDeal ? '1' : '0'],
            default => [null, null],
        };

        if ($type !== null) {
            $this->sendAnalyticsEvent('filter_list', ['item_list_id' => $this->analyticsListId(), 'filter_type' => $type, 'filter_value' => $value]);
        }
    }

    public function loadMore(): void
    {
        if (! $this->hasMore()) {
            return;
        }

        $this->shown += self::PER_PAGE;
        unset($this->result);
    }

    public function loadPrevious(): void
    {
        $this->firstPage = max(1, $this->firstPage - 1);
    }

    public function removeBrand(int $brandId): void
    {
        $this->brands = array_values(array_diff($this->brands, [$brandId]));
        $this->updated('brands');
    }

    public function removeTag(int $tagId): void
    {
        $this->tags = array_values(array_diff($this->tags, [$tagId]));
        $this->updated('tags');
    }

    /**
     * Brands, tags or an attribute's values the shopper picked in a filter group.
     *
     * @return list<int>
     */
    public function selectedFacetValues(string $group): array
    {
        return match ($group) {
            'brand' => array_map(intval(...), $this->brands),
            'tag' => array_map(intval(...), $this->tags),
            default => $this->selectedAttributeValues($group),
        };
    }

    /**
     * Checks or unchecks an attribute value. Not wire:model: a group that has no key yet would be set to true
     * instead of getting the value id. A group left empty is dropped so the address stays clean.
     */
    public function toggleAttributeValue(string $code, int $valueId): void
    {
        $selected = $this->selectedAttributeValues($code);

        $this->setAttributeValues($code, in_array($valueId, $selected, true)
            ? array_values(array_diff($selected, [$valueId]))
            : [...$selected, $valueId]);
    }

    public function removeAttributeValue(string $code, int $valueId): void
    {
        $this->setAttributeValues($code, array_values(array_diff($this->selectedAttributeValues($code), [$valueId])));
    }

    /**
     * @return list<int>
     */
    public function selectedAttributeValues(string $code): array
    {
        $selected = $this->filters[$code] ?? [];

        return is_array($selected) ? array_values(array_map(intval(...), $selected)) : [];
    }

    /**
     * «بازنشانی» on one filter group (owner, 2026-11-30): 'brand', 'tag', 'price', 'discount' or an attribute's code.
     */
    public function resetFilter(string $group): void
    {
        match ($group) {
            'brand' => $this->brands = [],
            'tag' => $this->tags = [],
            'price' => [$this->minPrice, $this->maxPrice] = [null, null],
            'discount' => $this->discount = null,
            default => $this->setAttributeValues($group, []),
        };

        $this->updated($group);
    }

    public function clearFilters(): void
    {
        $this->reset('brands', 'tags', 'filters', 'minPrice', 'maxPrice', 'inStock', 'discount', 'flashDeal');
        $this->updated('filters');
    }

    /**
     * Whether another PER_PAGE can load: the last load came back full and the total says there is more. A search index
     * that counts products it can no longer return (stale) must not keep the shopper loading nothing.
     */
    public function hasMore(): bool
    {
        $products = $this->result->products;

        return $products->count() >= $this->shown && $products->count() < $products->total();
    }

    #[Computed]
    public function result(): ListingResult
    {
        return app(ProductListingQuery::class)->get($this->criteria());
    }

    public function sortOrder(): ListingSort
    {
        $sorts = ListingSort::available($this->query !== null, $this->collectionId !== null);

        return ListingSort::tryFrom($this->sort) instanceof ListingSort && in_array(ListingSort::from($this->sort), $sorts, true)
            ? ListingSort::from($this->sort)
            : match (true) {
                $this->query !== null => ListingSort::Relevant,
                default => ListingSort::Recommended,
            };
    }

    /**
     * Applied filters as removable chips: [label, wire:click action].
     *
     * @return list<array{label: string, action: string}>
     */
    public function appliedFilters(): array
    {
        $chips = [];

        foreach ($this->result->facets as $group) {
            foreach ($group->options as $option) {
                if ($option->selected) {
                    $chips[] = [
                        'label' => $option->label,
                        'action' => match ($group->key) {
                            'brand' => "removeBrand({$option->id})",
                            'tag' => "removeTag({$option->id})",
                            default => "removeAttributeValue('{$group->key}', {$option->id})",
                        },
                    ];
                }
            }
        }

        $toman = fn (int $value): string => Toman::format(Toman::toRial($value), withUnit: false);

        if ($this->minPrice !== null) {
            $chips[] = ['label' => 'از '.$toman($this->minPrice).' تومان', 'action' => '$set(\'minPrice\', null)'];
        }

        if ($this->maxPrice !== null) {
            $chips[] = ['label' => 'تا '.$toman($this->maxPrice).' تومان', 'action' => '$set(\'maxPrice\', null)'];
        }

        if ($this->discount !== null) {
            $chips[] = ['label' => PersianDigits::toPersian($this->discount).'٪ تخفیف و بیشتر', 'action' => '$set(\'discount\', null)'];
        }

        foreach (['inStock' => 'فقط موجود', 'flashDeal' => 'پیشنهاد لحظه‌ای'] as $property => $label) {
            if ($this->{$property}) {
                $chips[] = ['label' => $label, 'action' => "\$set('{$property}', false)"];
            }
        }

        return $chips;
    }

    public function productHref(Product $product): ?string
    {
        return $this->productRoute === null
            ? null
            : route($this->productRoute, [...$this->productRouteParameters, 'product' => $product->getId(), 'slug' => $product->getSlug()]);
    }

    /**
     * @return list<FacetGroup>
     */
    public function facetGroups(): array
    {
        return $this->result->facets;
    }

    public function render(): View
    {
        return view('catalog::livewire.product-listing', [
            'result' => $this->result,
            'sorts' => ListingSort::available($this->query !== null, $this->collectionId !== null),
            'currentSort' => $this->sortOrder(),
        ]);
    }

    /**
     * @param  list<int>  $valueIds
     */
    private function setAttributeValues(string $code, array $valueIds): void
    {
        if ($valueIds === []) {
            unset($this->filters[$code]);
        } else {
            $this->filters[$code] = $valueIds;
        }

        $this->updated('filters');
    }

    /**
     * @return array<string, list<int>>
     */
    private function selectedAttributes(): array
    {
        $selected = [];

        foreach (array_keys($this->filters) as $code) {
            $valueIds = $this->selectedAttributeValues((string) $code);

            if ($valueIds !== []) {
                $selected[(string) $code] = $valueIds;
            }
        }

        return $selected;
    }

    private function criteria(): ListingCriteria
    {
        return new ListingCriteria(
            query: $this->query,
            categoryId: $this->categoryId,
            subcategoryId: $this->subcategoryId,
            brandId: $this->brandId,
            tagId: $this->tagId,
            collectionId: $this->collectionId,
            brandIds: array_map(intval(...), $this->brands),
            tagIds: $this->tagId === null ? array_map(intval(...), $this->tags) : [],
            attributeValueIds: $this->selectedAttributes(),
            minPrice: $this->minPrice === null ? null : Toman::toRial($this->minPrice),
            maxPrice: $this->maxPrice === null ? null : Toman::toRial($this->maxPrice),
            inStock: $this->inStock,
            minDiscount: in_array($this->discount, self::DISCOUNT_STEPS, true) ? $this->discount : null,
            flashDeal: $this->flashDeal,
            sort: $this->sortOrder(),
            page: 1,
            perPage: $this->shown,
        );
    }
}
