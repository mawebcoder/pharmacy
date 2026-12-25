<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Queries;

use App\Modules\Catalog\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Meilisearch\Client;
use Meilisearch\Contracts\SearchQuery;
use Meilisearch\Exceptions\ApiException;
use Meilisearch\Exceptions\CommunicationException;
use Psr\Http\Client\ClientExceptionInterface;

/**
 * The rails under the product page (owner, 2026-11-29), in this priority: «محصولات مرتبط» from the product's own
 * subcategory (filled up from its parent category when the subcategory has fewer than 6), then more of its brand,
 * then the shopper's recently viewed. Each shows at most 6, without «مشاهده بیشتر», and never repeats a product a
 * rail above it already shows. Only products a shopper can buy now are offered, newest first.
 *
 * Meilisearch picks them in one multi-search (owner, 2026-11-29); the database only loads those products for the
 * cards. Without the search engine (tests, or Meilisearch unreachable) the same rails come from the database, as the
 * product lists do (ProductListing).
 */
final readonly class ProductNeighbours
{
    public const int LIMIT = 6;

    /**
     * How many of the browser's recently viewed ids are looked at (it keeps 13: these and the page being viewed).
     */
    public const int RECENT_CANDIDATES = 12;

    /**
     * Products looked at in the database before giving up on filling a rail with in-stock ones.
     */
    private const int SCAN_LIMIT = 60;

    public function __construct(private Client $meilisearch) {}

    /**
     * @param  list<int>  $recentIds  the browser's recently viewed ids, newest first
     * @return array{related: Collection<int, Product>, brand: Collection<int, Product>, recent: Collection<int, Product>}
     */
    public function for(Product $product, array $recentIds = []): array
    {
        $recentIds = array_values(array_unique(array_filter(
            array_slice($recentIds, 0, self::RECENT_CANDIDATES + 1),
            fn (int $id): bool => $id > 0 && $id !== $product->getId(),
        )));

        if (config('scout.driver') === 'meilisearch') {
            try {
                return $this->fromSearch($product, $recentIds);
            } catch (ApiException|CommunicationException|ClientExceptionInterface $exception) {
                Log::warning('Product search unavailable, product page rails from the database.', ['error' => $exception->getMessage()]);
            }
        }

        return $this->fromDatabase($product, $recentIds);
    }

    /**
     * The home page's «بازدیدهای اخیر»: the first LIMIT of the browser's recently viewed ids that a shopper can buy now,
     * in the browser's order (newest viewed first). At most 13 ids, so the database answers without the search engine.
     *
     * @param  list<int>  $recentIds
     * @return Collection<int, Product>
     */
    public function recent(array $recentIds): Collection
    {
        $recentIds = array_values(array_unique(array_filter(array_slice($recentIds, 0, self::RECENT_CANDIDATES + 1), fn (int $id): bool => $id > 0)));

        if ($recentIds === []) {
            return new Collection;
        }

        return Product::query()->active()->with(ProductListing::CARD_RELATIONS)->whereKey($recentIds)->get()
            ->filter(fn (Product $product): bool => $product->isSellableType() && ($product->getDefaultVariant()?->isInStock() ?? false))
            ->sortBy(fn (Product $product): int|false => array_search($product->getId(), $recentIds, true))
            ->take(self::LIMIT)
            ->values();
    }

    /**
     * @param  list<int>  $recentIds
     * @return array{related: Collection<int, Product>, brand: Collection<int, Product>, recent: Collection<int, Product>}
     */
    private function fromSearch(Product $product, array $recentIds): array
    {
        // Enough hits to still have 6 after leaving out what the rails above show (at most 6 + 6).
        $wide = self::LIMIT * 3;
        $queries = array_filter([
            'subcategory' => $this->search($product, 'subcategory_ids', $product->getPrimarySubcategoryId(), self::LIMIT),
            'category' => $this->search($product, 'category_ids', $product->getPrimaryCategoryId(), $wide),
            'brand' => $this->search($product, 'brand_id', $product->getBrandId(), $wide),
            'recent' => $recentIds === [] ? null : $this->search($product, 'id', $recentIds, count($recentIds)),
        ]);

        if ($queries === []) {
            return ['related' => new Collection, 'brand' => new Collection, 'recent' => new Collection];
        }

        /** @var array{results: list<array{hits: list<array{id: int}>}>} $response */
        $response = $this->meilisearch->multiSearch(array_values($queries));
        $hits = array_combine(array_keys($queries), array_map(
            fn (array $result): array => array_map(fn (array $hit): int => (int) $hit['id'], $result['hits']),
            $response['results'],
        ));

        $relatedIds = self::take([...$hits['subcategory'] ?? [], ...$hits['category'] ?? []], []);
        $brandIds = self::take($hits['brand'] ?? [], $relatedIds);
        // The browser's order (newest viewed first), not the search engine's.
        $recentIds = self::take(array_values(array_intersect($recentIds, $hits['recent'] ?? [])), [...$relatedIds, ...$brandIds]);

        $products = Product::query()->active()->with(ProductListing::CARD_RELATIONS)
            ->whereKey([...$relatedIds, ...$brandIds, ...$recentIds])
            ->get()
            ->keyBy(Product::COLUMN_ID);
        $inOrder = fn (array $ids): Collection => new Collection(array_values(array_filter(array_map(fn (int $id): ?Product => $products->get($id), $ids))));

        return ['related' => $inOrder($relatedIds), 'brand' => $inOrder($brandIds), 'recent' => $inOrder($recentIds)];
    }

    /**
     * Visible, in-stock products other than this one with $field equal to $value (or among $value), newest first;
     * null when there is nothing to match.
     *
     * @param  int|list<int>|null  $value
     */
    private function search(Product $product, string $field, int|array|null $value, int $limit): ?SearchQuery
    {
        if ($value === null) {
            return null;
        }

        $match = is_array($value) ? $field.' IN ['.implode(', ', $value).']' : $field.' = '.$value;

        return (new SearchQuery)
            ->setIndexUid((new Product)->indexableAs())
            ->setFilter(['is_visible = true', 'in_stock = true', 'id != '.$product->getId(), $match])
            ->setSort(['created_at:desc'])
            ->setAttributesToRetrieve(['id'])
            ->setLimit(max(0, $limit));
    }

    /**
     * The first LIMIT ids, without repeats and without those already shown.
     *
     * @param  list<int>  $ids
     * @param  list<int>  $shownIds
     * @return list<int>
     */
    private static function take(array $ids, array $shownIds): array
    {
        return array_slice(array_values(array_diff(array_unique($ids), $shownIds)), 0, self::LIMIT);
    }

    /**
     * @param  list<int>  $recentIds
     * @return array{related: Collection<int, Product>, brand: Collection<int, Product>, recent: Collection<int, Product>}
     */
    private function fromDatabase(Product $product, array $recentIds): array
    {
        $subcategoryId = $product->getPrimarySubcategoryId();
        $categoryId = $product->getPrimaryCategoryId();
        $brandId = $product->getBrandId();

        $related = $subcategoryId === null ? new Collection : $this->firstBuyable(Product::query()->where(Product::COLUMN_PRIMARY_SUBCATEGORY_ID, $subcategoryId), [$product->getId()]);

        if ($related->count() < self::LIMIT && $categoryId !== null) {
            $related = $related->concat($this->firstBuyable(Product::query()->where(Product::COLUMN_PRIMARY_CATEGORY_ID, $categoryId), [$product->getId(), ...self::ids($related)]))
                ->take(self::LIMIT)
                ->values();
        }

        $brand = $brandId === null ? new Collection : $this->firstBuyable(Product::query()->where(Product::COLUMN_BRAND_ID, $brandId), [$product->getId(), ...self::ids($related)]);
        $shownIds = [...self::ids($related), ...self::ids($brand)];
        $recentIds = array_values(array_diff($recentIds, $shownIds));

        $recent = $recentIds === [] ? new Collection : Product::query()->active()->with(ProductListing::CARD_RELATIONS)->whereKey($recentIds)->get()
            ->sortBy(fn (Product $recent): int|false => array_search($recent->getId(), $recentIds, true))
            ->take(self::LIMIT)
            ->values();

        return ['related' => $related, 'brand' => $brand, 'recent' => $recent];
    }

    /**
     * @param  Builder<Product>  $query
     * @param  list<int>  $exceptIds
     * @return Collection<int, Product>
     */
    private function firstBuyable(Builder $query, array $exceptIds): Collection
    {
        return $query->active()
            ->whereKeyNot($exceptIds)
            ->with(ProductListing::CARD_RELATIONS)
            ->latest(Product::COLUMN_CREATED_AT)
            ->latest(Product::COLUMN_ID)
            ->limit(self::SCAN_LIMIT)
            ->get()
            ->filter(fn (Product $product): bool => $product->isSellableType() && ($product->getDefaultVariant()?->isInStock() ?? false))
            ->take(self::LIMIT)
            ->values();
    }

    /**
     * @param  Collection<int, Product>  $products
     * @return list<int>
     */
    private static function ids(Collection $products): array
    {
        return array_values($products->map(fn (Product $product): int => $product->getId())->all());
    }
}
