<?php

declare(strict_types=1);

namespace App\Modules\Content\Queries;

use App\Modules\Content\Enums\PageHubType;
use App\Modules\Content\Models\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * The published guides (owner, 2026-12-15): active pages of type article, newest first, for «مجلهٔ سلامت» (/mag), the
 * sitemap and the «مجلهٔ سلامت» line on a hub's page (the articles that name it as their hub).
 */
final readonly class Guides
{
    /**
     * @return Collection<int, Page>
     */
    public function active(): Collection
    {
        return $this->query()->get();
    }

    public function exist(): bool
    {
        return $this->query()->exists();
    }

    /**
     * @return Collection<int, Page>
     */
    public function forHub(PageHubType $type, int $id): Collection
    {
        return $this->query()
            ->where(Page::COLUMN_HUB_TYPE, $type)
            ->where(Page::COLUMN_HUB_ID, $id)
            ->get([Page::COLUMN_ID, Page::COLUMN_TITLE, Page::COLUMN_SLUG]);
    }

    /**
     * @return Builder<Page>
     */
    private function query(): Builder
    {
        return Page::query()->active()->articles()
            ->orderByDesc(Page::COLUMN_PUBLISHED_AT)
            ->orderByDesc(Page::COLUMN_ID);
    }
}
