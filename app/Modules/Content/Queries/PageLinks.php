<?php

declare(strict_types=1);

namespace App\Modules\Content\Queries;

use App\Modules\Content\Models\Page;

/**
 * Static pages as banner targets (roadmap S29): picker options by title, labels, and the URL of a page that is live.
 */
final readonly class PageLinks
{
    /**
     * id => «title» («(پیش‌نویس)» added to pages not yet published), for the banner form.
     *
     * @return array<int, string>
     */
    public function options(): array
    {
        return Page::query()
            ->orderBy(Page::COLUMN_TITLE)
            ->get([Page::COLUMN_ID, Page::COLUMN_TITLE, Page::COLUMN_IS_ACTIVE])
            ->mapWithKeys(fn (Page $page): array => [$page->getId() => $page->getTitle().($page->isActive() ? '' : ' (پیش‌نویس)')])
            ->all();
    }

    public function label(int $pageId): ?string
    {
        return Page::query()->find($pageId)?->getTitle();
    }

    /**
     * The page's address now, or null when it is unpublished or deleted (the banner is then not shown).
     */
    public function url(int $pageId): ?string
    {
        return Page::query()->active()->find($pageId)?->url();
    }

    /**
     * The address of the page the admin picked, else of the page with the fallback slug (the sign-in page's «قوانین و
     * مقررات» and «حریم خصوصی», owner 2026-12-03); null while neither is published.
     */
    public function urlOfPicked(?int $pageId, string $fallbackSlug): ?string
    {
        return ($pageId === null ? null : $this->url($pageId)) ?? $this->urlOfSlug($fallbackSlug);
    }

    /**
     * The address of a fixed page such as «about», or null while it is unpublished (the header then leaves it out).
     */
    public function urlOfSlug(string $slug): ?string
    {
        return Page::query()->active()->where(Page::COLUMN_SLUG, $slug)->first()?->url();
    }
}
