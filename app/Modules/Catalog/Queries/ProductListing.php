<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Queries;

use App\Modules\Catalog\Data\FacetGroup;
use App\Modules\Catalog\Data\FacetOption;
use App\Modules\Catalog\Data\ListingCriteria;
use App\Modules\Catalog\Data\ListingResult;
use App\Modules\Catalog\Enums\ListingSort;
use App\Modules\Catalog\Enums\StockStatus;
use App\Modules\Catalog\Models\Attribute;
use App\Modules\Catalog\Models\AttributeValue;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductCollection;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Models\Subcategory;
use App\Modules\Catalog\Models\Tag;
use App\Modules\Catalog\Support\SearchQueryText;
use App\Modules\Settings\Queries\StoreSettings;
use App\Modules\Shared\Support\SearchText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Meilisearch\Client;
use Meilisearch\Contracts\SearchQuery;
use Meilisearch\Exceptions\ApiException;
use Meilisearch\Exceptions\CommunicationException;
use Psr\Http\Client\ClientExceptionInterface;

/**
 * Product lists for the category, brand, tag and search pages (roadmap B9.3, D21; Meilisearch decided 2026-11-07
 * in S12). One multi-search returns the page and the filter counts: each filter group with a choice gets its own
 * count query without that group's filter, so its other options still show what they would add.
 * When Meilisearch is unreachable the list falls back to the database: newest first, page scope, brands and tags only,
 * no text search or counts (degraded).
 */
final readonly class ProductListing
{
    /**
     * Relations product cards need (no brand: cards do not show it; owner, 2026-11-15).
     */
    public const array CARD_RELATIONS = ['brand', 'primaryCategory', 'primarySubcategory', 'media', 'variants', 'attributeValues.attribute'];

    /**
     * Most products a collection page can order by the collection (Meilisearch's maxTotalHits).
     */
    private const int COLLECTION_ORDER_LIMIT = 2000;

    /**
     * Queries are Persian, or Latin brand and product names (owner's normalization guide: pin the language, so a short
     * query is never read as Arabic, whose rules treat «ال» differently).
     */
    public const array LOCALES = ['pes', 'eng'];

    public function __construct(private Client $meilisearch, private StoreSettings $settings) {}

    public function get(ListingCriteria $criteria): ListingResult
    {
        if (config('scout.driver') !== 'meilisearch') {
            return $this->fromDatabase($criteria, degraded: false);
        }

        try {
            return $this->fromSearch($criteria);
        } catch (ApiException|CommunicationException|ClientExceptionInterface $exception) {
            Log::warning('Product search unavailable, listing from the database.', ['error' => $exception->getMessage()]);

            return $this->fromDatabase($criteria, degraded: true);
        }
    }

    /**
     * The search, and when it finds nothing (owner's normalization guide, 2026-11-28) a second try: the sound key of the
     * words against the phonetic field («زد افتاب» finds «ضدآفتاب»), then the text on the other keyboard layout («sghl»
     * → «سلام»), which the result names so the page can say what it showed, then Persian typed in Latin letters
     * («kerem» → «کرم»). Searches that find something cost one request, as before.
     */
    private function fromSearch(ListingCriteria $criteria): ListingResult
    {
        $queryText = app(SearchQueryText::class);
        $text = $criteria->isSearch() ? $queryText->clean((string) $criteria->query) : '';
        $result = $this->searchWith($criteria, $text);

        if ($text === '' || $result->products->total() > 0) {
            return $result;
        }

        $phonetic = $this->searchWith($criteria, SearchText::phonetic($text), ['phonetic']);

        if ($phonetic->products->total() > 0) {
            return $phonetic;
        }

        $otherLayout = SearchText::otherLayout((string) $criteria->query);

        if ($otherLayout !== null && $queryText->clean($otherLayout) !== '') {
            $converted = $this->searchWith($criteria, $queryText->clean($otherLayout));

            if ($converted->products->total() > 0) {
                return $converted->searchedFor($otherLayout);
            }
        }

        // Persian typed in Latin letters («kerem» → «کرم»), as a sound skeleton against the phonetic field.
        $finglish = SearchText::finglish((string) $criteria->query);

        if ($finglish !== null && SearchText::phonetic($finglish) !== '') {
            $transliterated = $this->searchWith($criteria, SearchText::phonetic($finglish), ['phonetic']);

            if ($transliterated->products->total() > 0) {
                return $transliterated;
            }
        }

        return $result;
    }

    /**
     * One search with its facet counts, in one multi-search request.
     *
     * @param  non-empty-list<non-empty-string>|null  $attributes  the attributes to search on; null: all searchable ones
     */
    private function searchWith(ListingCriteria $criteria, string $text, ?array $attributes = null): ListingResult
    {
        $index = (new Product)->indexableAs();
        $groups = $this->filterGroups($criteria);
        $sort = $criteria->sort === ListingSort::Relevant && $text === '' ? ListingSort::Recommended : $criteria->sort;
        $collectionOrder = $sort === ListingSort::Featured && $criteria->collectionId !== null;

        $queries = [
            (new SearchQuery)
                ->setIndexUid($index)
                ->setQuery($text)
                ->setLocales(self::LOCALES)
                ->setFilter($this->filtersExcept($criteria, $groups, null))
                ->setFacets(['brand_id', 'tag_ids', 'attribute_value_ids', 'price', 'discount_pct', 'in_stock', 'is_near_expiry', 'has_flash_deal'])
                ->setSort($sort->meilisearchSort(outOfStockLast: $text === ''))
                ->setAttributesToRetrieve(['id']),
        ];
        if ($attributes !== null) {
            $queries[0]->setAttributesToSearchOn($attributes);
        }

        // The collection's order is not in the index: take every match (collections are small) and page here.
        $collectionOrder
            ? $queries[0]->setLimit(self::COLLECTION_ORDER_LIMIT)->setOffset(0)
            : $queries[0]->setPage(max(1, $criteria->page))->setHitsPerPage(max(1, $criteria->perPage));
        $facetQueryFor = [];

        foreach (array_keys($groups) as $group) {
            $facetQueryFor[$group] = count($queries);
            $queries[] = (new SearchQuery)
                ->setIndexUid($index)
                ->setQuery($text)
                ->setLocales(self::LOCALES)
                ->setFilter($this->filtersExcept($criteria, $groups, $group))
                ->setFacets([match ($group) {
                    'brand' => 'brand_id',
                    'tag' => 'tag_ids',
                    'price' => 'price',
                    default => 'attribute_value_ids',
                }])
                ->setLimit(0);

            if ($attributes !== null) {
                $queries[array_key_last($queries)]->setAttributesToSearchOn($attributes);
            }
        }

        // The discount steps come from the list without its own discount filter, like each group's options.
        if ($criteria->minDiscount !== null) {
            $facetQueryFor['discount'] = count($queries);
            $queries[] = (new SearchQuery)
                ->setIndexUid($index)
                ->setQuery($text)
                ->setLocales(self::LOCALES)
                ->setFilter($this->filtersExcept($criteria, $groups, null, withDiscount: false))
                ->setFacets(['discount_pct'])
                ->setLimit(0);

            if ($attributes !== null) {
                $queries[array_key_last($queries)]->setAttributesToSearchOn($attributes);
            }
        }

        /** @var array{results: list<array{hits: list<array{id: int}>, totalHits?: int, estimatedTotalHits?: int, facetDistribution?: array<string, array<string, int>>, facetStats?: array<string, array{min: float, max: float}>}>} $response */
        $response = $this->meilisearch->multiSearch($queries);
        $results = $response['results'];
        $main = $results[0];
        $distributionFor = fn (string $group, string $facet): array => $results[$facetQueryFor[$group] ?? 0]['facetDistribution'][$facet] ?? $main['facetDistribution'][$facet] ?? [];

        $ids = array_map(fn (array $hit): int => (int) $hit['id'], $main['hits']);
        $total = (int) ($main['totalHits'] ?? $main['estimatedTotalHits'] ?? count($ids));

        if ($collectionOrder) {
            $ids = $this->inCollectionOrder((int) $criteria->collectionId, $ids);
            $total = count($ids);
            $ids = array_slice($ids, (max(1, $criteria->page) - 1) * $criteria->perPage, $criteria->perPage);
        }

        $priceStats = $results[$facetQueryFor['price'] ?? 0]['facetStats']['price'] ?? null;

        return new ListingResult(
            products: $this->page($ids, $total, $criteria),
            facets: [
                ...$this->brandFacet($criteria, $distributionFor('brand', 'brand_id')),
                ...$this->tagFacet($criteria, $distributionFor('tag', 'tag_ids')),
                ...$this->attributeFacets($criteria, fn (string $code): array => $distributionFor('attribute:'.$code, 'attribute_value_ids')),
            ],
            priceFloor: $priceStats === null ? null : (int) $priceStats['min'],
            priceCeiling: $priceStats === null ? null : (int) $priceStats['max'],
            flagCounts: [
                'in_stock' => (int) ($main['facetDistribution']['in_stock']['true'] ?? 0),
                'near_expiry' => (int) ($main['facetDistribution']['is_near_expiry']['true'] ?? 0),
                'flash_deal' => (int) ($main['facetDistribution']['has_flash_deal']['true'] ?? 0),
            ],
            degraded: false,
            maxDiscount: isset($results[$facetQueryFor['discount'] ?? 0]['facetStats']['discount_pct']) ? (int) $results[$facetQueryFor['discount'] ?? 0]['facetStats']['discount_pct']['max'] : null,
        );
    }

    /**
     * Filter expressions by group; the scope of the page (category, brand, tag) is always applied.
     *
     * @return array<string, string>
     */
    private function filterGroups(ListingCriteria $criteria): array
    {
        $groups = [];

        if ($criteria->brandIds !== []) {
            $groups['brand'] = 'brand_id IN ['.implode(', ', $criteria->brandIds).']';
        }

        if ($criteria->tagIds !== []) {
            $groups['tag'] = 'tag_ids IN ['.implode(', ', $criteria->tagIds).']';
        }

        foreach ($criteria->attributeValueIds as $code => $valueIds) {
            if ($valueIds !== []) {
                $groups['attribute:'.$code] = 'attribute_value_ids IN ['.implode(', ', array_map(intval(...), $valueIds)).']';
            }
        }

        $price = array_filter([
            $criteria->minPrice === null ? null : 'price >= '.$criteria->minPrice,
            $criteria->maxPrice === null ? null : 'price <= '.$criteria->maxPrice,
        ]);

        if ($price !== []) {
            $groups['price'] = implode(' AND ', $price);
        }

        return $groups;
    }

    /**
     * @param  array<string, string>  $groups
     * @return list<non-empty-string>
     */
    private function filtersExcept(ListingCriteria $criteria, array $groups, ?string $except, bool $withDiscount = true): array
    {
        /** @var list<non-empty-string> $filters */
        $filters = array_values(array_filter([
            // Hidden products are in the index too (owner, 2026-11-27); shoppers see only these.
            'is_visible = true',
            $criteria->categoryId === null ? null : 'category_ids = '.$criteria->categoryId,
            $criteria->subcategoryId === null ? null : 'subcategory_ids = '.$criteria->subcategoryId,
            $criteria->brandId === null ? null : 'brand_id = '.$criteria->brandId,
            $criteria->tagId === null ? null : 'tag_ids = '.$criteria->tagId,
            $criteria->collectionId === null ? null : 'collection_ids = '.$criteria->collectionId,
            // Out-of-stock products only when the admin shows them («نمایش کالاهای ناموجود», owner 2026-12-02).
            $criteria->inStock || ! $this->settings->showsOutOfStock() ? 'in_stock = true' : null,
            $criteria->minDiscount === null || ! $withDiscount ? null : 'discount_pct >= '.$criteria->minDiscount,
            $criteria->nearExpiry ? 'is_near_expiry = true' : null,
            $criteria->flashDeal ? 'has_flash_deal = true' : null,
        ]));

        foreach ($groups as $group => $filter) {
            if ($group !== $except && $filter !== '') {
                $filters[] = $filter;
            }
        }

        return $filters;
    }

    /**
     * @param  array<int|string, int>  $distribution  brand id => count
     * @return list<FacetGroup>
     */
    private function brandFacet(ListingCriteria $criteria, array $distribution): array
    {
        if ($criteria->brandId !== null || ($distribution === [] && $criteria->brandIds === [])) {
            return [];
        }

        $brands = Brand::query()->whereKey([...array_keys($distribution), ...$criteria->brandIds])->orderBy(Brand::COLUMN_NAME_FA)->get();

        return [new FacetGroup('brand', 'برند', array_values($brands->map(fn (Brand $brand): FacetOption => new FacetOption(
            $brand->getId(),
            $brand->getNameFa(),
            (int) ($distribution[$brand->getId()] ?? 0),
            in_array($brand->getId(), $criteria->brandIds, true),
        ))->all()))];
    }

    /**
     * «نیاز و ترکیب»: the tags of the listed products, in their chip order. Not on a tag's own page.
     *
     * @param  array<int|string, int>  $distribution  tag id => count
     * @return list<FacetGroup>
     */
    private function tagFacet(ListingCriteria $criteria, array $distribution): array
    {
        if ($criteria->tagId !== null || ($distribution === [] && $criteria->tagIds === [])) {
            return [];
        }

        $tags = Tag::query()
            ->whereKey([...array_keys($distribution), ...$criteria->tagIds])
            ->orderBy(Tag::COLUMN_SORT)
            ->orderBy(Tag::COLUMN_ID)
            ->get();

        return [new FacetGroup('tag', 'نیاز و ترکیب', array_values($tags->map(fn (Tag $tag): FacetOption => new FacetOption(
            $tag->getId(),
            $tag->getNameFa(),
            (int) ($distribution[$tag->getId()] ?? 0),
            in_array($tag->getId(), $criteria->tagIds, true),
        ))->all()))];
    }

    /**
     * @param  callable(string): array<int|string, int>  $distributionFor  attribute code => value id => count
     * @return list<FacetGroup>
     */
    private function attributeFacets(ListingCriteria $criteria, callable $distributionFor): array
    {
        $groups = [];

        $attributes = Attribute::query()
            ->where(Attribute::COLUMN_IS_FILTERABLE, true)
            ->with('values')
            ->orderBy(Attribute::COLUMN_SORT)
            ->get();

        foreach ($attributes as $attribute) {
            $distribution = $distributionFor($attribute->getCode());
            $selected = $criteria->attributeValueIds[$attribute->getCode()] ?? [];
            $options = $attribute->getValues()
                ->map(fn (AttributeValue $value): FacetOption => new FacetOption(
                    $value->getId(),
                    $value->getValueFa(),
                    (int) ($distribution[$value->getId()] ?? 0),
                    in_array($value->getId(), $selected, true),
                ))
                ->filter(fn (FacetOption $option): bool => $option->count > 0 || $option->selected)
                ->all();

            if ($options !== []) {
                $groups[] = new FacetGroup($attribute->getCode(), $attribute->getNameFa(), array_values($options));
            }
        }

        return $groups;
    }

    /**
     * Matching product ids in the collection's order (the admin's order, then id).
     *
     * @param  list<int>  $ids
     * @return list<int>
     */
    private function inCollectionOrder(int $collectionId, array $ids): array
    {
        /** @var list<int> $ordered */
        $ordered = DB::table('collection_product')
            ->where('collection_id', $collectionId)
            ->whereIn('product_id', $ids)
            ->orderBy('sort')
            ->orderBy('product_id')
            ->pluck('product_id')
            ->map(intval(...))
            ->all();

        return $ordered;
    }

    /**
     * @param  list<int>  $ids  in the order Meilisearch returned them
     * @return LengthAwarePaginator<int, Product>
     */
    private function page(array $ids, int $total, ListingCriteria $criteria): LengthAwarePaginator
    {
        $products = $this->withCardRelations(Product::query()->whereKey($ids))->get()->keyBy(Product::COLUMN_ID);
        $ordered = new Collection(array_values(array_filter(array_map(fn (int $id): ?Product => $products->get($id), $ids))));

        return new LengthAwarePaginator($ordered, $total, $criteria->perPage, max(1, $criteria->page), [
            'path' => LengthAwarePaginator::resolveCurrentPath(),
            'pageName' => 'page',
        ]);
    }

    private function fromDatabase(ListingCriteria $criteria, bool $degraded): ListingResult
    {
        $query = $this->withCardRelations(Product::query()->active())
            ->whereHas('variants', fn (Builder $variants) => $variants->where(ProductVariant::COLUMN_IS_ACTIVE, true))
            // A category lists its own products and its subcategories' (main or extra placement).
            ->when($criteria->categoryId !== null, fn (Builder $query) => $query->where(fn (Builder $inCategory) => $inCategory
                ->where(Product::COLUMN_PRIMARY_CATEGORY_ID, $criteria->categoryId)
                ->orWhereHas('categories', fn (Builder $categories) => $categories->whereKey($criteria->categoryId))
                ->orWhereHas('subcategories', fn (Builder $subcategories) => $subcategories->where(Subcategory::COLUMN_CATEGORY_ID, $criteria->categoryId))))
            ->when($criteria->subcategoryId !== null, fn (Builder $query) => $query->where(fn (Builder $inSubcategory) => $inSubcategory
                ->where(Product::COLUMN_PRIMARY_SUBCATEGORY_ID, $criteria->subcategoryId)
                ->orWhereHas('subcategories', fn (Builder $subcategories) => $subcategories->whereKey($criteria->subcategoryId))))
            ->when($criteria->brandId !== null, fn (Builder $query) => $query->where(Product::COLUMN_BRAND_ID, $criteria->brandId))
            ->when($criteria->brandIds !== [], fn (Builder $query) => $query->whereIn(Product::COLUMN_BRAND_ID, $criteria->brandIds))
            ->when($criteria->tagId !== null, fn (Builder $query) => $query->whereHas('tags', fn (Builder $tags) => $tags->whereKey($criteria->tagId)))
            ->when($criteria->tagIds !== [], fn (Builder $query) => $query->whereHas('tags', fn (Builder $tags) => $tags->whereKey($criteria->tagIds)))
            ->when($criteria->collectionId !== null, fn (Builder $query) => $query->whereHas('collections', fn (Builder $collections) => $collections->whereKey($criteria->collectionId)))
            ->when($criteria->isSearch() && $degraded, fn (Builder $query) => $query->whereRaw('1 = 0'))
            ->when($criteria->inStock || ! $this->settings->showsOutOfStock(), fn (Builder $query) => $query->whereHas('variants', fn (Builder $variants) => $variants
                ->where(ProductVariant::COLUMN_IS_ACTIVE, true)
                ->where(ProductVariant::COLUMN_STOCK_STATUS, '!=', StockStatus::OutOfStock->value)))
            // In stock first (owner, 2026-12-02), as in the search engine's orders.
            ->when($criteria->sort !== ListingSort::Featured, fn (Builder $query) => $query->orderByDesc(
                ProductVariant::query()
                    ->selectRaw('count(*) > 0')
                    ->whereColumn(ProductVariant::COLUMN_PRODUCT_ID, 'products.id')
                    ->where(ProductVariant::COLUMN_IS_ACTIVE, true)
                    ->where(ProductVariant::COLUMN_STOCK_STATUS, '!=', StockStatus::OutOfStock->value),
            ))
            ->when($criteria->collectionId !== null && $criteria->sort === ListingSort::Featured, fn (Builder $query) => $query->orderBy(
                DB::table('collection_product')
                    ->select(ProductCollection::PIVOT_SORT)
                    ->where('collection_id', $criteria->collectionId)
                    ->whereColumn('product_id', 'products.id'),
            ))
            // «پرفروش‌ترین» without the search engine too (S39).
            ->when($criteria->sort === ListingSort::BestSelling, fn (Builder $query) => $query->orderByDesc(Product::COLUMN_SALES_30D))
            ->when($criteria->sort === ListingSort::Recommended, fn (Builder $query) => $query->orderByDesc(Product::COLUMN_SCORE)->orderByDesc(Product::COLUMN_UNITS_SOLD))
            ->orderByDesc(Product::COLUMN_CREATED_AT)
            ->orderByDesc(Product::COLUMN_ID);

        /** @var LengthAwarePaginator<int, Product> $page */
        $page = $query->paginate($criteria->perPage, page: max(1, $criteria->page));

        return new ListingResult($page, [], null, null, ['in_stock' => 0, 'near_expiry' => 0, 'flash_deal' => 0], $degraded);
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    private function withCardRelations(Builder $query): Builder
    {
        return $query->with([
            'brand',
            'primaryCategory',
            'primarySubcategory',
            'media',
            'variants' => fn ($variants) => $variants->where(ProductVariant::COLUMN_IS_ACTIVE, true),
            'attributeValues.attribute',
        ]);
    }
}
