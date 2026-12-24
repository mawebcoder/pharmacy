<?php

declare(strict_types=1);

namespace App\Modules\Content\Data;

use App\Modules\Content\Enums\PageHubType;
use App\Modules\Content\Enums\PageType;
use App\Modules\Content\Models\Page;
use App\Modules\Content\Support\PageHtml;
use App\Modules\Shared\Support\PersianNormalizer;
use Illuminate\Support\Carbon;

/**
 * Input for creating or updating a static page. The body is cleaned (PageHtml); title and SEO texts are plain text
 * with tags stripped (Blade escapes them when shown); the slug is lower-cased; empty SEO fields are null. The article
 * fields (publish date, reviewer, reading time, hub, products) are kept only for an article; a plain page has none.
 */
final readonly class PageData
{
    public function __construct(
        public string $title,
        public string $slug,
        public ?string $body,
        public bool $isActive,
        public ?string $seoTitle,
        public ?string $seoDescription,
        public PageType $type = PageType::Page,
        public ?Carbon $publishedAt = null,
        public ?string $reviewer = null,
        public ?int $readingMinutes = null,
        public ?PageHubType $hubType = null,
        public ?int $hubId = null,
        /** @var list<int> */
        public array $productIds = [],
    ) {}

    /**
     * @param  array<string, mixed>  $data  keys are the pages columns (Page::COLUMN_*), and 'products' (product ids in order)
     */
    public static function fromArray(array $data): self
    {
        $text = static fn (string $key): string => PersianNormalizer::normalize(trim(strip_tags((string) ($data[$key] ?? ''))));
        $optional = static fn (string $key): ?string => ($value = $text($key)) === '' ? null : $value;
        $body = $data[Page::COLUMN_BODY] ?? null;
        $type = PageType::tryFrom((string) ($data[Page::COLUMN_TYPE] ?? '')) ?? PageType::Page;
        $isArticle = $type === PageType::Article;
        $hubType = $isArticle ? PageHubType::tryFrom((string) ($data[Page::COLUMN_HUB_TYPE] ?? '')) : null;
        $hubId = $hubType === null ? null : (int) ($data[Page::COLUMN_HUB_ID] ?? 0);
        $publishedAt = $data[Page::COLUMN_PUBLISHED_AT] ?? null;

        return new self(
            title: $text(Page::COLUMN_TITLE),
            slug: mb_strtolower(PersianNormalizer::normalize(trim((string) ($data[Page::COLUMN_SLUG] ?? '')))),
            body: is_string($body) ? PageHtml::clean($body) : null,
            isActive: (bool) ($data[Page::COLUMN_IS_ACTIVE] ?? false),
            seoTitle: $optional(Page::COLUMN_SEO_TITLE),
            seoDescription: $optional(Page::COLUMN_SEO_DESCRIPTION),
            type: $type,
            publishedAt: $isArticle && filled($publishedAt) ? Carbon::parse($publishedAt) : null,
            reviewer: $isArticle ? $optional(Page::COLUMN_REVIEWER) : null,
            readingMinutes: $isArticle && filled($data[Page::COLUMN_READING_MINUTES] ?? null) ? (int) $data[Page::COLUMN_READING_MINUTES] : null,
            hubType: $hubId ? $hubType : null,
            hubId: $hubId ?: null,
            productIds: $isArticle ? array_values(array_unique(array_map(intval(...), (array) ($data['products'] ?? [])))) : [],
        );
    }
}
