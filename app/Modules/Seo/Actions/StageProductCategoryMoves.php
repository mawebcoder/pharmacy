<?php

declare(strict_types=1);

namespace App\Modules\Seo\Actions;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\Subcategory;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Models\MarketingSuggestion;
use App\Modules\Seo\Models\ProductCategoryMove;
use Illuminate\Support\Facades\DB;

/**
 * Stages moves of products to another main subcategory (catalog_stage_category_moves, owner 2026-12-12), all or
 * nothing; nothing changes on the site. Every product must exist and not already have that main subcategory or a
 * pending move; the subcategory must exist. Each product's current main subcategory is kept so a later change makes
 * the move stale.
 */
final readonly class StageProductCategoryMoves
{
    public const int MAX_ITEMS = 20;

    public const int MAX_PRODUCTS = 100;

    /**
     * @param  list<array{to_subcategory_id: int, product_ids: list<int>, rationale: string, suggestion_id?: int|null}>  $items  validated by the tool
     * @return list<ProductCategoryMove>
     *
     * @throws SeoProposalRefused
     */
    public function __invoke(array $items, string $actor): array
    {
        if (count($items) > self::MAX_ITEMS) {
            throw SeoProposalRefused::batchTooLarge(self::MAX_ITEMS);
        }

        $staged = [];
        $rows = [];

        foreach ($items as $item) {
            $productIds = array_values(array_unique(array_map(intval(...), $item['product_ids'])));

            if ($productIds === [] || count($productIds) > self::MAX_PRODUCTS) {
                throw SeoProposalRefused::validationFailed('product_ids', '1 to '.self::MAX_PRODUCTS.' products per move.');
            }

            $subcategory = Subcategory::query()->find($item['to_subcategory_id']) ?? throw SeoProposalRefused::notFound('subcategory', $item['to_subcategory_id']);
            $products = Product::query()->whereKey($productIds)->pluck(Product::COLUMN_PRIMARY_SUBCATEGORY_ID, 'id');

            foreach ($productIds as $id) {
                if (! $products->has($id)) {
                    throw SeoProposalRefused::notFound('product', $id);
                }

                if ((int) $products->get($id) === $subcategory->getId()) {
                    throw SeoProposalRefused::validationFailed('product_ids', "Product {$id} already has this main subcategory.");
                }

                if (isset($staged[$id]) || self::hasPendingMove($id)) {
                    throw SeoProposalRefused::validationFailed('product_ids', "Product {$id} already has a pending move.");
                }

                $staged[$id] = true;
            }

            $suggestionId = isset($item['suggestion_id']) ? (int) $item['suggestion_id'] : null;

            if ($suggestionId !== null && ! MarketingSuggestion::query()->whereKey($suggestionId)->exists()) {
                throw SeoProposalRefused::notFound('suggestion', $suggestionId);
            }

            $rows[] = [
                ProductCategoryMove::COLUMN_TO_SUBCATEGORY_ID => $subcategory->getId(),
                ProductCategoryMove::COLUMN_PRODUCT_IDS => $productIds,
                ProductCategoryMove::COLUMN_BEFORE_SUBCATEGORY_IDS => $products->only($productIds)->map(fn (mixed $value): ?int => $value === null ? null : (int) $value)->all(),
                ProductCategoryMove::COLUMN_RATIONALE => trim($item['rationale']),
                ProductCategoryMove::COLUMN_MARKETING_SUGGESTION_ID => $suggestionId,
                ProductCategoryMove::COLUMN_STATUS => SeoProposalStatus::Pending,
                ProductCategoryMove::COLUMN_PROPOSED_BY => $actor,
            ];
        }

        return DB::transaction(fn (): array => array_map(fn (array $row): ProductCategoryMove => ProductCategoryMove::query()->create($row), $rows));
    }

    private static function hasPendingMove(int $productId): bool
    {
        return ProductCategoryMove::query()
            ->where(ProductCategoryMove::COLUMN_STATUS, SeoProposalStatus::Pending)
            ->whereJsonContains(ProductCategoryMove::COLUMN_PRODUCT_IDS, $productId)
            ->exists();
    }
}
