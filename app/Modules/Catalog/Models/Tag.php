<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Models;

use App\Modules\Catalog\Database\Factories\TagFactory;
use App\Modules\Catalog\Enums\TagMenuGroup;
use App\Modules\Catalog\Enums\TagType;
use App\Modules\Catalog\Search\NameDocument;
use App\Modules\Media\Concerns\InteractsWithImagePresets;
use App\Modules\Media\Contracts\HasImagePresets;
use App\Modules\Media\Contracts\StoredImage;
use App\Modules\Shared\Contracts\HasActivityLogLabel;
use App\Modules\Shared\Contracts\HasSlugAddresses;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Scout\Searchable;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A nutrient or need shortcut, e.g. «آهن» or «بی‌خوابی» (roadmap D3.1, B1 Darochi). Shown as chips on its products'
 * pages and as a listing filter; featured tags are suggested on the search page and other tags' pages, and a home
 * «برچسب‌ها» widget shows the ones an admin picks, each with its photo beside its name (owner, 2026-12-23). /t/{slug} lists
 * its products under its intro. Tags take no icon (owner, 2026-12-10): icons stored earlier stay but are neither edited
 * nor shown.
 */
final class Tag extends Model implements HasActivityLogLabel, HasImagePresets, HasSlugAddresses
{
    /** @use HasFactory<TagFactory> */
    use HasFactory;

    use InteractsWithImagePresets;
    use LogsActivity;
    use Searchable;
    use SoftDeletes;

    /**
     * Fewer products for sale than this and the tag page is thin: out of the sitemap and noindex (owner, 2026-12-19,
     * marketing suggestion #107; the same minimum hutana-tags uses to create a tag).
     */
    public const int MIN_INDEXABLE_PRODUCTS = 3;

    public const string COLUMN_ID = 'id';

    public const string COLUMN_NAME_FA = 'name_fa';

    public const string COLUMN_NAME_EN = 'name_en';

    public const string COLUMN_SLUG = 'slug';

    public const string COLUMN_TYPE = 'type';

    public const string COLUMN_MENU_GROUP = 'menu_group';

    public const string COLUMN_DESCRIPTION = 'description';

    public const string COLUMN_SEO_TITLE = 'seo_title';

    public const string COLUMN_SEO_DESCRIPTION = 'seo_description';

    public const string COLUMN_IS_FEATURED = 'is_featured';

    public const string COLUMN_SORT = 'sort';

    public const string COLUMN_DELETED_AT = 'deleted_at';

    /**
     * Chip icon (preset category_icon: SVG preferred).
     */
    public const string IMAGE_ICON = 'icon';

    /**
     * Square photo beside the name on the home tags widget (preset tag_image, owner 2026-12-23).
     */
    public const string IMAGE_PHOTO = 'photo';

    public function getId(): int
    {
        return (int) $this->getAttribute(self::COLUMN_ID);
    }

    public function getNameFa(): string
    {
        return (string) $this->getAttribute(self::COLUMN_NAME_FA);
    }

    public function setNameFa(string $nameFa): static
    {
        return $this->setAttribute(self::COLUMN_NAME_FA, $nameFa);
    }

    public function getNameEn(): ?string
    {
        $value = $this->getAttribute(self::COLUMN_NAME_EN);

        return $value === null ? null : (string) $value;
    }

    public function setNameEn(?string $nameEn): static
    {
        return $this->setAttribute(self::COLUMN_NAME_EN, $nameEn);
    }

    public function getSlug(): string
    {
        return (string) $this->getAttribute(self::COLUMN_SLUG);
    }

    public function setSlug(string $slug): static
    {
        return $this->setAttribute(self::COLUMN_SLUG, $slug);
    }

    public function getType(): TagType
    {
        return $this->getAttribute(self::COLUMN_TYPE);
    }

    public function setType(TagType $type): static
    {
        return $this->setAttribute(self::COLUMN_TYPE, $type);
    }

    /**
     * The «خرید بر اساس نیاز» group of a need tag, or null when it is not listed there (owner, 2026-12-14).
     */
    public function getMenuGroup(): ?TagMenuGroup
    {
        return $this->getAttribute(self::COLUMN_MENU_GROUP);
    }

    public function setMenuGroup(?TagMenuGroup $menuGroup): static
    {
        return $this->setAttribute(self::COLUMN_MENU_GROUP, $menuGroup);
    }

    /**
     * The intro on its page (rich text, cleaned like a category's).
     */
    public function getDescription(): ?string
    {
        $value = $this->getAttribute(self::COLUMN_DESCRIPTION);

        return $value === null ? null : (string) $value;
    }

    public function setDescription(?string $description): static
    {
        return $this->setAttribute(self::COLUMN_DESCRIPTION, $description);
    }

    public function getSeoTitle(): ?string
    {
        $value = $this->getAttribute(self::COLUMN_SEO_TITLE);

        return $value === null ? null : (string) $value;
    }

    public function setSeoTitle(?string $seoTitle): static
    {
        return $this->setAttribute(self::COLUMN_SEO_TITLE, $seoTitle);
    }

    public function getSeoDescription(): ?string
    {
        $value = $this->getAttribute(self::COLUMN_SEO_DESCRIPTION);

        return $value === null ? null : (string) $value;
    }

    public function setSeoDescription(?string $seoDescription): static
    {
        return $this->setAttribute(self::COLUMN_SEO_DESCRIPTION, $seoDescription);
    }

    public function isFeatured(): bool
    {
        return (bool) $this->getAttribute(self::COLUMN_IS_FEATURED);
    }

    public function getIsFeatured(): bool
    {
        return $this->isFeatured();
    }

    public function setIsFeatured(bool $isFeatured): static
    {
        return $this->setAttribute(self::COLUMN_IS_FEATURED, $isFeatured);
    }

    public function getSort(): int
    {
        return (int) $this->getAttribute(self::COLUMN_SORT);
    }

    public function setSort(int $sort): static
    {
        return $this->setAttribute(self::COLUMN_SORT, $sort);
    }

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }

    /**
     * @return array<string, string>
     */
    public function imagePresets(): array
    {
        return [self::IMAGE_ICON => 'category_icon', self::IMAGE_PHOTO => 'tag_image'];
    }

    public function getIcon(): ?StoredImage
    {
        return $this->image(self::IMAGE_ICON);
    }

    public function getPhoto(): ?StoredImage
    {
        return $this->image(self::IMAGE_PHOTO);
    }

    /**
     * Featured tags in their chip order.
     *
     * @param  Builder<Tag>  $query
     * @return Builder<Tag>
     */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where(self::COLUMN_IS_FEATURED, true)->orderBy(self::COLUMN_SORT)->orderBy(self::COLUMN_ID);
    }

    /**
     * Concern tags («نیاز») with a product for sale among the given products, in their chip order: the «خرید بر اساس
     * نیاز» row of a category page (owner, 2026-12-10).
     *
     * @param  Builder<Tag>  $query
     * @param  \Closure(Builder<Product>): mixed  $products
     * @return Builder<Tag>
     */
    public function scopeNeedsAmong(Builder $query, \Closure $products): Builder
    {
        return $query->where(self::COLUMN_TYPE, TagType::Need)
            ->whereHas('products', fn (Builder $tagged) => $products($tagged->sellable()))
            ->orderBy(self::COLUMN_SORT)
            ->orderBy(self::COLUMN_ID);
    }

    /**
     * Tags whose page search engines should find: at least MIN_INDEXABLE_PRODUCTS products for sale.
     *
     * @param  Builder<Tag>  $query
     * @return Builder<Tag>
     */
    public function scopeIndexable(Builder $query): Builder
    {
        return $query->whereHas('products', fn (Builder $products) => $products->sellable(), '>=', self::MIN_INDEXABLE_PRODUCTS);
    }

    public function getRouteKeyName(): string
    {
        return self::COLUMN_SLUG;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('catalog')
            ->logOnly([
                self::COLUMN_NAME_FA, self::COLUMN_NAME_EN, self::COLUMN_SLUG, self::COLUMN_TYPE, self::COLUMN_DESCRIPTION,
                self::COLUMN_SEO_TITLE, self::COLUMN_SEO_DESCRIPTION, self::COLUMN_IS_FEATURED, self::COLUMN_SORT,
            ])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function activityLogLabel(): string
    {
        return 'برچسب: '.$this->getNameFa();
    }

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            self::COLUMN_TYPE => TagType::class,
            self::COLUMN_MENU_GROUP => TagMenuGroup::class,
            self::COLUMN_IS_FEATURED => 'boolean',
            self::COLUMN_SORT => 'integer',
        ];
    }

    /**
     * @return list<string>
     */
    public function addressesForSlug(string $slug): array
    {
        return [route('tags.show', $slug, absolute: false)];
    }

    /**
     * Tags have their own search index (owner, 2026-11-27, S39), like brands and categories, so the search panel finds
     * them with typo tolerance and synonyms.
     */
    public function searchableAs(): string
    {
        return config('scout.prefix').'tags';
    }

    public function shouldBeSearchable(): bool
    {
        return ! $this->trashed();
    }

    /**
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return NameDocument::for($this->getId(), $this->getNameFa(), $this->getNameEn(), true, $this->getSlug(), $this->getAttribute('updated_at'));
    }
}
