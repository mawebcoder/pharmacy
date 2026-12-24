<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Support;

use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductCollection;
use App\Modules\Catalog\Models\ProductFaq;
use App\Modules\Catalog\Models\Subcategory;
use App\Modules\Catalog\Models\Tag;
use App\Modules\Content\Models\Page;
use App\Modules\Content\Support\PageContent;
use App\Modules\Seo\Enums\SeoEntityType;
use App\Modules\Seo\Support\SeoContentRules;
use App\Modules\Seo\Support\SeoFieldAllowlist;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/**
 * What the SEO tools may tell the agent about a record (hutana-seo-mcp): names, texts, SEO fields and public state,
 * picked field by field. Never prices, commission, sales, scores, suppliers, costs or anything about customers.
 */
final class EntityFacts
{
    private const int TEXT_LIMIT = 2000;

    /**
     * @return array<string, mixed>
     */
    public static function row(SeoEntityType $type, Model $record): array
    {
        return [
            'entity_type' => $type->value,
            'id' => (int) $record->getKey(),
            'name' => $type->name($record),
            'slug' => (string) $record->getAttribute('slug'),
            'url' => $type->url($record),
            'public' => self::isPublic($record),
            'has_seo_title' => in_array(SeoFieldAllowlist::FIELD_TITLE, SeoFieldAllowlist::fieldsFor($type), true) && filled($record->getAttribute(SeoFieldAllowlist::FIELD_TITLE)),
            'has_seo_description' => in_array(SeoFieldAllowlist::FIELD_DESCRIPTION, SeoFieldAllowlist::fieldsFor($type), true) && filled($record->getAttribute(SeoFieldAllowlist::FIELD_DESCRIPTION)),
        ] + ($record instanceof Page ? ['page_type' => $record->getType()->value] : []);
    }

    /**
     * @return array<string, mixed>
     */
    public static function snapshot(SeoEntityType $type, Model $record): array
    {
        $facts = self::row($type, $record) + [
            'name_en' => $record->getAttribute('name_en'),
            'ymyl' => SeoContentRules::needsYmylReview($record),
        ];

        $facts += match (true) {
            $record instanceof Product => [
                'brand' => self::named($record->getBrand()),
                'category' => self::named($record->getPrimaryCategory()),
                'subcategory' => self::named($record->getPrimarySubcategory()),
                'product_type' => $record->getProductType()->value,
                'status' => $record->getStatus()->value,
                'sellable' => Product::query()->whereKey($record->getKey())->sellable()->exists(),
                'short_description' => $record->getShortDescription(),
                'description_text' => self::text($record->getDescription()),
                'ingredients' => self::text($record->getIngredients()),
                'usage' => self::text($record->getUsage()),
                'warnings' => self::text($record->getWarnings()),
                'side_effects' => self::text($record->getSideEffects()),
                'interactions' => self::text($record->getInteractions()),
                // The product page's «پرسش‌ها» tab, read only: an admin adds them in the product's «پرسش‌های متداول» (hutana-product-faq).
                'faqs' => $record->getFaqs()->map(fn (ProductFaq $faq): array => ['id' => $faq->getId(), 'question' => $faq->getQuestion(), 'answer' => self::text($faq->getAnswer())])->values()->all(),
            ],
            $record instanceof Subcategory => [
                'category' => self::named($record->getCategory()),
                'description_text' => self::text($record->getDescription()),
            ],
            $record instanceof Category => [
                'subcategories' => $record->getSubcategories()->map(fn (Subcategory $subcategory): ?array => self::named($subcategory))->values()->all(),
                'description_text' => self::text($record->getDescription()),
            ],
            $record instanceof Brand, $record instanceof ProductCollection => ['description_text' => self::text($record->getDescription())],
            $record instanceof Page => ['body_text' => self::text(PageContent::toHtml($record))] + ($record->isArticle() ? [
                // An article's guide fields, set by an admin in «صفحه‌های ثابت»; read only here (owner, 2026-12-15).
                'published_at' => $record->getPublishedAt()?->toAtomString(),
                'reviewer' => $record->getReviewer(),
                'hub' => $record->getHubType() === null ? null : [
                    'type' => $record->getHubType()->value,
                    'id' => $record->getHubId(),
                    'name_fa' => $record->hubLink()['name'] ?? null,
                ],
                'products' => self::featuredProducts($record->getProductIds()),
            ] : []),
            default => [],
        };

        if ($type->isWritable()) {
            $facts['editable'] = array_combine(SeoFieldAllowlist::fieldsFor($type), array_map(fn (string $field): ?string => SeoFieldAllowlist::value($record, $field), SeoFieldAllowlist::fieldsFor($type)));
            $facts['limits'] = self::limits($type, (int) $record->getKey());
        }

        return $facts;
    }

    /**
     * Records whose page answers 200: active ones (a category's page also needs its category active).
     */
    public static function isPublic(Model $record): bool
    {
        return match (true) {
            $record instanceof Product => $record->isActive(),
            $record instanceof Subcategory => $record->isActive() && (bool) $record->getCategory()?->isActive(),
            $record instanceof Category, $record instanceof Brand, $record instanceof Page, $record instanceof ProductCollection => $record->isActive(),
            default => true,
        };
    }

    /**
     * Why the page is kept out of search results, when its record decides it.
     */
    public static function noindexReason(Model $record): ?string
    {
        $forSale = match (true) {
            $record instanceof Category, $record instanceof Subcategory => $record->newQuery()->whereKey($record->getKey())->withProductsForSale()->exists(),
            $record instanceof Brand, $record instanceof Tag => $record->products()->sellable()->exists(),
            default => true,
        };

        return $forSale ? null : 'no_product_for_sale';
    }

    /**
     * @return Builder<Model>
     */
    public static function query(SeoEntityType $type): Builder
    {
        $query = $type->modelClass()::query();

        return $type === SeoEntityType::Subcategory ? $query->with('category') : $query;
    }

    /**
     * @return array<string, array{max: int|null, editorial: array{0: int, 1: int}}>
     */
    private static function limits(SeoEntityType $type, int $id): array
    {
        $limits = [];

        foreach (SeoFieldAllowlist::fieldsFor($type) as $field) {
            $max = Arr::first((array) ($type->rules($id)[$field] ?? []), fn (mixed $rule): bool => is_string($rule) && str_starts_with($rule, 'max:'));
            $limits[$field] = ['max' => $max === null ? null : (int) substr($max, 4), 'editorial' => SeoContentRules::lengthRange($field)];
        }

        return $limits;
    }

    /**
     * A guide's featured products, in its order, with whether each is for sale.
     *
     * @param  list<int>  $ids
     * @return list<array{id: int, name_fa: string, sellable: bool}>
     */
    private static function featuredProducts(array $ids): array
    {
        $products = Product::query()->whereKey($ids)->get()->keyBy(fn (Product $product): int => $product->getId());
        $sellable = Product::query()->whereKey($ids)->sellable()->pluck('id')->map(intval(...))->all();

        $facts = [];

        foreach ($ids as $id) {
            $product = $products->get($id);

            if ($product instanceof Product) {
                $facts[] = ['id' => $id, 'name_fa' => $product->getNameFa(), 'sellable' => in_array($id, $sellable, true)];
            }
        }

        return $facts;
    }

    /**
     * @return array{id: int, name_fa: string}|null
     */
    private static function named(?Model $record): ?array
    {
        return $record === null ? null : ['id' => (int) $record->getKey(), 'name_fa' => (string) $record->getAttribute('name_fa')];
    }

    private static function text(?string $html): ?string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

        return $text === '' ? null : mb_substr($text, 0, self::TEXT_LIMIT);
    }
}
