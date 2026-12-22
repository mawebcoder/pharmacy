<?php

declare(strict_types=1);

namespace App\Modules\Content\Queries;

use App\Modules\Content\Models\Page;
use Illuminate\Support\Carbon;

/**
 * The admin's active static pages for sitemap.xml (roadmap S38), and «مجلهٔ سلامت» (/mag) while a guide is published,
 * dated by the newest change to one (owner, 2026-12-15).
 */
final readonly class PageAddresses
{
    /**
     * @return list<array{loc: string, lastmod: ?Carbon}>
     */
    public function active(): array
    {
        $pages = Page::query()->active()->get();
        $guides = $pages->filter(fn (Page $page): bool => $page->isArticle());

        return array_values(array_filter([
            $guides->isEmpty() ? null : ['loc' => route('guides.index'), 'lastmod' => $guides->max(fn (Page $page): ?Carbon => $page->getUpdatedAt())],
            ...$pages->map(fn (Page $page): array => ['loc' => route('pages.show', $page->getSlug()), 'lastmod' => $page->getUpdatedAt()])->all(),
        ]));
    }
}
