<?php

declare(strict_types=1);

namespace App\Modules\Content\Models;

use App\Modules\Catalog\Queries\CatalogLinks;
use App\Modules\Content\Database\Factories\PageFactory;
use App\Modules\Content\Enums\PageHubType;
use App\Modules\Content\Enums\PageType;
use App\Modules\Content\Queries\MenuLinks;
use App\Modules\Content\Support\ArticleBody;
use App\Modules\Shared\Contracts\HasActivityLogLabel;
use App\Modules\Shared\Contracts\HasSlugAddresses;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A static page (roadmap D3.6, S29) at /pages/{slug}: «درباره ما», «شرایط استفاده», … The body is rich-editor HTML,
 * sanitised again when shown; images in it live on the default filesystem disk. Only active pages are public.
 * A page of type article (owner, 2026-12-15) is a buying or comparison guide: listed at /guides, with its publish and
 * update dates, its reading time, an optional reviewer line, an optional hub (a category, subcategory or tag) and featured products.
 */
final class Page extends Model implements HasActivityLogLabel, HasSlugAddresses
{
    /** @use HasFactory<PageFactory> */
    use HasFactory;

    use LogsActivity;
    use SoftDeletes;

    public const string COLUMN_ID = 'id';

    public const string COLUMN_TITLE = 'title';

    public const string COLUMN_SLUG = 'slug';

    public const string COLUMN_TYPE = 'type';

    public const string COLUMN_BODY = 'body';

    public const string COLUMN_IS_ACTIVE = 'is_active';

    public const string COLUMN_PUBLISHED_AT = 'published_at';

    public const string COLUMN_REVIEWER = 'reviewer';

    public const string COLUMN_READING_MINUTES = 'reading_minutes';

    public const string COLUMN_HUB_TYPE = 'hub_type';

    public const string COLUMN_HUB_ID = 'hub_id';

    public const string COLUMN_SEO_TITLE = 'seo_title';

    public const string COLUMN_SEO_DESCRIPTION = 'seo_description';

    public const string COLUMN_UPDATED_AT = 'updated_at';

    /** The featured products of an article, in order. */
    public const string PRODUCTS_TABLE = 'page_product';

    public const string PIVOT_SORT = 'sort';

    /** At most this many featured products per article. */
    public const int MAX_PRODUCTS = 6;

    /** The longest reading time an admin can set, in minutes. */
    public const int MAX_READING_MINUTES = 120;

    /** Where the text shows the featured products, when it says so; otherwise they follow the text. */
    public const string PRODUCTS_PLACEHOLDER = '[[products]]';

    /** Where the rich editor stores page images on the default disk. */
    public const string ATTACHMENTS_DIRECTORY = 'pages';

    public function getId(): int
    {
        return (int) $this->getAttribute(self::COLUMN_ID);
    }

    public function getTitle(): string
    {
        return (string) $this->getAttribute(self::COLUMN_TITLE);
    }

    public function setTitle(string $title): static
    {
        return $this->setAttribute(self::COLUMN_TITLE, $title);
    }

    public function getSlug(): string
    {
        return (string) $this->getAttribute(self::COLUMN_SLUG);
    }

    public function setSlug(string $slug): static
    {
        return $this->setAttribute(self::COLUMN_SLUG, $slug);
    }

    public function getType(): PageType
    {
        $value = $this->getAttribute(self::COLUMN_TYPE);

        return $value instanceof PageType ? $value : PageType::Page;
    }

    public function setType(PageType $type): static
    {
        return $this->setAttribute(self::COLUMN_TYPE, $type);
    }

    public function isArticle(): bool
    {
        return $this->getType() === PageType::Article;
    }

    public function getBody(): ?string
    {
        $value = $this->getAttribute(self::COLUMN_BODY);

        return $value === null ? null : (string) $value;
    }

    public function setBody(?string $body): static
    {
        return $this->setAttribute(self::COLUMN_BODY, $body);
    }

    public function isActive(): bool
    {
        return (bool) $this->getAttribute(self::COLUMN_IS_ACTIVE);
    }

    public function setIsActive(bool $isActive): static
    {
        return $this->setAttribute(self::COLUMN_IS_ACTIVE, $isActive);
    }

    public function getPublishedAt(): ?Carbon
    {
        return $this->getAttribute(self::COLUMN_PUBLISHED_AT);
    }

    public function setPublishedAt(?Carbon $publishedAt): static
    {
        return $this->setAttribute(self::COLUMN_PUBLISHED_AT, $publishedAt);
    }

    public function getReviewer(): ?string
    {
        $value = $this->getAttribute(self::COLUMN_REVIEWER);

        return $value === null ? null : (string) $value;
    }

    public function setReviewer(?string $reviewer): static
    {
        return $this->setAttribute(self::COLUMN_REVIEWER, $reviewer);
    }

    /**
     * The reading time the admin set, in minutes, else null.
     */
    public function getReadingMinutes(): ?int
    {
        $value = $this->getAttribute(self::COLUMN_READING_MINUTES);

        return $value === null ? null : (int) $value;
    }

    public function setReadingMinutes(?int $readingMinutes): static
    {
        return $this->setAttribute(self::COLUMN_READING_MINUTES, $readingMinutes);
    }

    /**
     * The reading time shown on the article: the admin's, else estimated from the text (ArticleBody::readingMinutes).
     */
    public function readingMinutes(): int
    {
        return $this->getReadingMinutes() ?? ArticleBody::readingMinutes((string) $this->getBody());
    }

    public function getHubType(): ?PageHubType
    {
        $value = $this->getAttribute(self::COLUMN_HUB_TYPE);

        return $value instanceof PageHubType ? $value : null;
    }

    public function setHubType(?PageHubType $hubType): static
    {
        return $this->setAttribute(self::COLUMN_HUB_TYPE, $hubType);
    }

    public function getHubId(): ?int
    {
        $value = $this->getAttribute(self::COLUMN_HUB_ID);

        return $value === null ? null : (int) $value;
    }

    public function setHubId(?int $hubId): static
    {
        return $this->setAttribute(self::COLUMN_HUB_ID, $hubId);
    }

    /**
     * The hub's name and storefront address while its page is live, else null (a hub switched off or deleted).
     *
     * @return array{name: string, url: string}|null
     */
    public function hubLink(): ?array
    {
        $type = $this->getHubType();
        $id = $this->getHubId();

        if ($type === null || $id === null) {
            return null;
        }

        $links = app(CatalogLinks::class);
        $url = $links->url($type->value, $id);
        $name = $links->label($type->value, $id);

        return $url === null || $name === null ? null : ['name' => $name, 'url' => $url];
    }

    /**
     * The article's featured product ids, in the admin's order (page_product).
     *
     * @return list<int>
     */
    public function getProductIds(): array
    {
        if (! $this->exists) {
            return [];
        }

        return array_values(array_map(intval(...), DB::table(self::PRODUCTS_TABLE)
            ->where('page_id', $this->getId())
            ->orderBy(self::PIVOT_SORT)
            ->orderBy('product_id')
            ->pluck('product_id')
            ->all()));
    }

    /**
     * Replaces the featured products, keeping the given order.
     *
     * @param  list<int>  $productIds
     */
    public function syncProductIds(array $productIds): void
    {
        DB::transaction(function () use ($productIds): void {
            DB::table(self::PRODUCTS_TABLE)->where('page_id', $this->getId())->delete();
            DB::table(self::PRODUCTS_TABLE)->insert(array_map(fn (int $productId, int $index): array => [
                'page_id' => $this->getId(),
                'product_id' => $productId,
                self::PIVOT_SORT => $index + 1,
            ], $productIds, array_keys($productIds)));
        });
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

    public function getUpdatedAt(): ?Carbon
    {
        return $this->getAttribute(self::COLUMN_UPDATED_AT);
    }

    public function url(): string
    {
        return route('pages.show', $this->getSlug());
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeArticles(Builder $query): Builder
    {
        return $query->where(self::COLUMN_TYPE, PageType::Article);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where(self::COLUMN_IS_ACTIVE, true);
    }

    public function activityLogLabel(): string
    {
        return 'صفحه: '.$this->getTitle();
    }

    /**
     * Audit trail: who changed which page (the body is logged as changed, not copied).
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('content')
            ->logOnly([self::COLUMN_TITLE, self::COLUMN_SLUG, self::COLUMN_TYPE, self::COLUMN_IS_ACTIVE, self::COLUMN_PUBLISHED_AT, self::COLUMN_REVIEWER, self::COLUMN_READING_MINUTES, self::COLUMN_HUB_TYPE, self::COLUMN_HUB_ID, self::COLUMN_SEO_TITLE, self::COLUMN_SEO_DESCRIPTION])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Menus show a page only while it is live, so their cache is cleared when a page changes.
     */
    protected static function booted(): void
    {
        self::saved(fn () => MenuLinks::forget());
        self::deleted(fn () => MenuLinks::forget());
        self::restored(fn () => MenuLinks::forget());
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            self::COLUMN_TYPE => PageType::class,
            self::COLUMN_IS_ACTIVE => 'boolean',
            self::COLUMN_PUBLISHED_AT => 'datetime',
            self::COLUMN_READING_MINUTES => 'integer',
            self::COLUMN_HUB_TYPE => PageHubType::class,
        ];
    }

    /**
     * @return list<string>
     */
    public function addressesForSlug(string $slug): array
    {
        return [route('pages.show', $slug, absolute: false)];
    }
}
