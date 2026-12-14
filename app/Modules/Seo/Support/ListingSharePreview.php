<?php

declare(strict_types=1);

namespace App\Modules\Seo\Support;

use App\Modules\Seo\Data\ShareImage;

/**
 * What a page's product list shows, for its link preview (owner, 2026-12-13): the applied filters' names and the first
 * product's share photo. The list (Catalog's ProductListing) fills it in while the page renders, before the layout's
 * <x-seo::head> reads it, so a shared category, tag, collection or filtered list previews its own products instead of
 * the branded card. One per request (scoped), never carried over to the next one under Octane.
 */
final class ListingSharePreview
{
    private bool $described = false;

    /** @var list<string> */
    private array $filterLabels = [];

    private ?ShareImage $image = null;

    /**
     * @param  list<string>  $filterLabels
     */
    public function describe(array $filterLabels, ?ShareImage $image): void
    {
        $this->described = true;
        $this->filterLabels = $filterLabels;
        $this->image = $image;
    }

    public function isDescribed(): bool
    {
        return $this->described;
    }

    /**
     * @return list<string>
     */
    public function filterLabels(): array
    {
        return $this->filterLabels;
    }

    public function image(): ?ShareImage
    {
        return $this->image;
    }
}
