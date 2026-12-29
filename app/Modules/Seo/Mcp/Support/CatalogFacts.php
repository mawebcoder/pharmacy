<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Support;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductCollection;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Models\Tag;
use App\Modules\Seo\Models\ProductCategoryMove;
use App\Modules\Seo\Models\TagProposal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * What the catalog tools may tell the agent for planning collections (hutana-seo-mcp, user decision 2026-12-07):
 * names, places in the catalog, tags, collections, whether a product is for sale and in stock, and its lowest current
 * price in toman. Picked field by field; never commission, cost, sales figures, suppliers or anything about customers.
 */
final class CatalogFacts
{
    private const int SHORT_TEXT = 200;

    /**
     * Products with what their rows need, without one query per product.
     *
     * @return Builder<Product>
     */
    public static function products(): Builder
    {
        return Product::query()->with(self::productRelations());
    }

    /**
     * @return array<int|string, mixed>
     */
    public static function productRelations(): array
    {
        return [
            'brand:id,name_fa',
            'primaryCategory:id,name_fa',
            'primarySubcategory:id,name_fa',
            'tags:id,name_fa',
            'collections:id',
            'variants' => fn ($variants) => $variants->where(ProductVariant::COLUMN_IS_ACTIVE, true),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function product(Product $product): array
    {
        $variants = $product->getVariants();
        $prices = $variants->map(fn (ProductVariant $variant): int => $variant->currentPrice())->filter(fn (int $price): bool => $price > 0);

        return [
            'id' => $product->getId(),
            'name_fa' => $product->getNameFa(),
            'name_en' => $product->getNameEn(),
            'url' => route('products.show', $product->getSlug()),
            'brand' => self::named($product->getBrand()),
            'category' => self::named($product->getPrimaryCategory()),
            'subcategory' => self::named($product->getPrimarySubcategory()),
            'product_type' => $product->getProductType()->value,
            'sellable' => $product->isShownOnStorefront(),
            'in_stock' => $variants->contains(fn (ProductVariant $variant): bool => $variant->isInStock()),
            'price_toman' => $prices->isEmpty() ? null : intdiv((int) $prices->min(), 10),
            'on_sale' => $variants->contains(fn (ProductVariant $variant): bool => $variant->currentPrice() < $variant->getPrice()),
            'tags' => $product->getTags()->map(fn (Tag $tag): string => $tag->getNameFa())->values()->all(),
            'collection_ids' => $product->getCollections()->map(fn (ProductCollection $collection): int => $collection->getId())->values()->all(),
            'short_description' => $product->getShortDescription() === null ? null : Str::limit(strip_tags($product->getShortDescription()), self::SHORT_TEXT),
        ];
    }

    /**
     * Collections with their member counts: all members and those for sale.
     *
     * @return Builder<ProductCollection>
     */
    public static function collections(): Builder
    {
        return ProductCollection::query()->withCount([
            'products as members_count',
            'products as sellable_members_count' => fn ($products) => $products->sellable(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function collection(ProductCollection $collection): array
    {
        return [
            'id' => $collection->getId(),
            'name_fa' => $collection->getNameFa(),
            'name_en' => $collection->getNameEn(),
            'slug' => $collection->getSlug(),
            'url' => route('collections.show', $collection->getSlug()),
            'description' => $collection->getDescription(),
            'is_system' => $collection->isSystem(),
            'is_active' => $collection->isActive(),
            'visible_now' => $collection->isVisible(),
            'starts_at' => $collection->getStartsAt()?->toIso8601String(),
            'ends_at' => $collection->getEndsAt()?->toIso8601String(),
            'kind' => $collection->getKind()->value,
            'noindex' => $collection->isNoindex(),
            'kept_out_of_search' => $collection->keepsOutOfSearch(),
            'redirect_to' => $collection->getRedirectTo(),
            'off_season' => $collection->isOffSeason(),
            'in_sitemap' => $collection->isIndexableWith((int) $collection->getAttribute('sellable_members_count')),
            'has_icon' => $collection->getIcon() !== null,
            'members_count' => (int) $collection->getAttribute('members_count'),
            'sellable_members_count' => (int) $collection->getAttribute('sellable_members_count'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function tagProposal(TagProposal $proposal): array
    {
        $tag = $proposal->getTag();

        return [
            'proposal_id' => $proposal->getId(),
            'action' => $proposal->getAction()->value,
            'tag_id' => $proposal->getTagId(),
            'tag_url' => $tag === null ? null : route('tags.show', $tag->getSlug()),
            'name_fa' => $proposal->getNameFa() ?? $tag?->getNameFa(),
            'name_en' => $proposal->getNameEn(),
            'slug' => $proposal->getSlug(),
            'type' => $proposal->getType()?->value,
            'is_featured' => $proposal->getIsFeatured(),
            'product_ids' => $proposal->getProductIds(),
            'rationale' => $proposal->getRationale(),
            'status' => $proposal->getStatus()->apiName(),
            'review_note' => $proposal->getReviewNote(),
            'created_at' => $proposal->getCreatedAt()?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function categoryMove(ProductCategoryMove $move): array
    {
        $subcategory = $move->getToSubcategory();

        return [
            'move_id' => $move->getId(),
            'to_subcategory_id' => $move->getToSubcategoryId(),
            'to_subcategory' => $subcategory?->getNameFa(),
            'to_url' => $subcategory?->url(),
            'product_ids' => $move->getProductIds(),
            'before_subcategory_ids' => $move->getBeforeSubcategoryIds(),
            'suggestion_id' => $move->getMarketingSuggestionId(),
            'rationale' => $move->getRationale(),
            'status' => $move->getStatus()->apiName(),
            'review_note' => $move->getReviewNote(),
            'created_at' => $move->getCreatedAt()?->toIso8601String(),
        ];
    }

    /**
     * @return array{id: int, name_fa: string}|null
     */
    public static function named(?Model $record): ?array
    {
        return $record === null ? null : ['id' => (int) $record->getKey(), 'name_fa' => (string) $record->getAttribute('name_fa')];
    }
}
