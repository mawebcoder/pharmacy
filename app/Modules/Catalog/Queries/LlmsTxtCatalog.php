<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Queries;

use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\ProductCollection;
use App\Modules\Catalog\Models\Tag;
use Illuminate\Database\Eloquent\Builder;

/**
 * The catalog's named addresses for /llms.txt (owner, 2026-12-11), with the sitemap's rules: shown categories and
 * active brands with a product for sale, tags with a product for sale (featured first), and indexable collections.
 */
final readonly class LlmsTxtCatalog
{
    public function __construct(private CategoryTree $tree) {}

    /**
     * @return array{categories: list<array{name: string, url: string}>, brands: list<array{name: string, url: string}>, tags: list<array{name: string, url: string}>, collections: list<array{name: string, url: string}>}
     */
    public function entries(): array
    {
        $categoryIds = array_values(array_intersect($this->tree->visibleIds(), Category::query()->withProductsForSale()->pluck((new Category)->getQualifiedKeyName())->map(intval(...))->all()));

        return [
            'categories' => array_values(Category::query()->whereKey($categoryIds)->orderBy(Category::COLUMN_SORT)->get()
                ->map(fn (Category $category): array => ['name' => $category->getNameFa(), 'url' => $category->url()])->all()),
            'brands' => array_values(Brand::query()->active()->withProductsForSale()->orderBy(Brand::COLUMN_NAME_FA)->get()
                ->map(fn (Brand $brand): array => ['name' => trim($brand->getNameFa().' ('.($brand->getNameEn() ?? '').')', ' ()'), 'url' => route('brands.show', $brand)])->all()),
            'tags' => array_values(Tag::query()->whereHas('products', fn (Builder $products) => $products->sellable())->orderByDesc(Tag::COLUMN_IS_FEATURED)->orderBy(Tag::COLUMN_SORT)->get()
                ->map(fn (Tag $tag): array => ['name' => $tag->getNameFa(), 'url' => route('tags.show', $tag->getSlug())])->all()),
            'collections' => array_values(ProductCollection::query()->indexable()->get()
                ->map(fn (ProductCollection $collection): array => ['name' => $collection->getNameFa(), 'url' => route('collections.show', $collection->getSlug())])->all()),
        ];
    }
}
