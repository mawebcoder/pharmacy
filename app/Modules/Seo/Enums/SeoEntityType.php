<?php

declare(strict_types=1);

namespace App\Modules\Seo\Enums;

use App\Modules\Catalog\Http\Requests\StoreBrandRequest;
use App\Modules\Catalog\Http\Requests\StoreCategoryRequest;
use App\Modules\Catalog\Http\Requests\StoreCollectionRequest;
use App\Modules\Catalog\Http\Requests\StoreProductRequest;
use App\Modules\Catalog\Http\Requests\StoreSubcategoryRequest;
use App\Modules\Catalog\Http\Requests\StoreTagRequest;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductCollection;
use App\Modules\Catalog\Models\Subcategory;
use App\Modules\Catalog\Models\Tag;
use App\Modules\Content\Http\Requests\SavePageRequest;
use App\Modules\Content\Models\Page;
use App\Modules\Media\Models\Media;
use App\Modules\Seo\Support\SeoFieldAllowlist;
use App\Modules\Shared\Contracts\HasLabel;
use App\Modules\Shared\Enums\LabelledEnum;
use Illuminate\Database\Eloquent\Model;

/**
 * The records the SEO MCP server knows (hutana-seo-mcp): their model, public address and name. Tags are read-only, a
 * collection is edited only for its SEO title and meta description, and an image (media) only for its Persian alt text.
 */
enum SeoEntityType: string implements HasLabel
{
    use LabelledEnum;

    case Product = 'product';
    case Category = 'category';
    case Subcategory = 'subcategory';
    case Brand = 'brand';
    case Page = 'page';
    case Tag = 'tag';
    case Collection = 'collection';
    case Media = 'media';

    public function label(): string
    {
        return match ($this) {
            self::Product => 'محصول',
            self::Category => 'دسته',
            self::Subcategory => 'زیردسته',
            self::Brand => 'برند',
            self::Page => 'صفحه ثابت',
            self::Tag => 'برچسب',
            self::Collection => 'کالکشن',
            self::Media => 'تصویر',
        };
    }

    /**
     * @return class-string<Model>
     */
    public function modelClass(): string
    {
        return match ($this) {
            self::Product => Product::class,
            self::Category => Category::class,
            self::Subcategory => Subcategory::class,
            self::Brand => Brand::class,
            self::Page => Page::class,
            self::Tag => Tag::class,
            self::Collection => ProductCollection::class,
            self::Media => Media::class,
        };
    }

    /**
     * Whether the type has SEO fields of its own (tags too since 2026-12-10).
     */
    public function isWritable(): bool
    {
        return SeoFieldAllowlist::fieldsFor($this) !== [];
    }

    /**
     * The admin form's validation rules of the type's columns (the same rules Filament applies).
     *
     * @return array<string, mixed>
     */
    public function rules(?int $id): array
    {
        return match ($this) {
            self::Product => StoreProductRequest::baseRules($id),
            self::Category => StoreCategoryRequest::baseRules($id),
            self::Subcategory => StoreSubcategoryRequest::baseRules($id),
            self::Brand => StoreBrandRequest::baseRules($id),
            self::Collection => StoreCollectionRequest::baseRules($id),
            self::Page => SavePageRequest::baseRules($id),
            self::Media => ['image_alt' => ['nullable', 'string', 'max:125']],
            self::Tag => StoreTagRequest::baseRules($id),
        };
    }

    public function url(Model $record): string
    {
        return match (true) {
            $record instanceof Category, $record instanceof Subcategory, $record instanceof Page => $record->url(),
            $record instanceof Product => route('products.show', $record->getSlug()),
            $record instanceof Brand => route('brands.show', $record->getSlug()),
            $record instanceof Tag => route('tags.show', $record->getSlug()),
            $record instanceof ProductCollection => route('collections.show', $record->getSlug()),
            $record instanceof Media => ($owner = SeoEntityType::forModel($record->getAttribute('model'))) === null ? '' : $owner->url($record->getAttribute('model')),
            default => '',
        };
    }

    public function name(Model $record): string
    {
        return match (true) {
            $record instanceof Page => $record->getTitle(),
            $record instanceof Media => (string) ($record->getAltFa() ?? $record->getAttribute('file_name')),
            default => (string) $record->getAttribute('name_fa'),
        };
    }

    /**
     * The type of a record, when it is one the SEO server knows.
     */
    public static function forModel(?Model $record): ?self
    {
        foreach (self::cases() as $type) {
            if ($record !== null && $record::class === $type->modelClass()) {
                return $type;
            }
        }

        return null;
    }

    /**
     * Record types whose pages the scans check (images are checked through their pages and the media library).
     *
     * @return list<self>
     */
    public static function pageTypes(): array
    {
        return [...array_filter(self::cases(), fn (self $type): bool => $type !== self::Media)];
    }
}
