<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Support;

use App\Modules\Catalog\Enums\StockStatus;
use App\Modules\Shared\Support\Toman;

/**
 * Checks of one rendered page against Google's guidance (references/google-guidance.md): status, canonical, a single
 * H1 that agrees with the title, title text, images, anchors and structured data.
 */
final class SeoPageChecks
{
    /** Query parameters of the product lists' filters and sorting (ProductListing's #[Url] names). */
    public const array FACET_PARAMETERS = ['sort', 'min', 'max', 'brand', 'brand[]', 'f', 'f[]', 'stock', 'off', 'deal'];

    /** Above this, a page's server render time is worth a look (a hint, not a Core Web Vitals measurement). */
    public const int SLOW_RENDER_MS = 1000;

    /**
     * @return list<array<string, mixed>>
     */
    public static function check(RenderedPage $page, bool $checkAnchors = true): array
    {
        $issues = [];
        $at = ['path' => $page->path];

        if ($page->status !== 200) {
            return [SeoIssue::make('page_status', "Answers {$page->status}.", $at)];
        }

        if (count($page->redirects) > 1) {
            $issues[] = SeoIssue::make('redirect_chain', 'Reached through '.count($page->redirects).' redirects: '.implode(' → ', $page->redirects), $at);
        }

        if (! $page->isNoindex()) {
            $issues = [...$issues, ...self::canonical($page, $at)];
        }

        if (count($page->h1) !== 1) {
            $issues[] = SeoIssue::make('h1_count', count($page->h1).' H1 headings; a page needs exactly one main heading.', $at);
        } elseif (! SeoTextChecks::shareWord($page->title, $page->h1[0])) {
            $issues[] = SeoIssue::make('title_h1_mismatch', "The title «{$page->title}» and the H1 «{$page->h1[0]}» share no word.", $at);
        }

        if (($word = SeoTextChecks::repeatedWord($page->title)) !== null) {
            $issues[] = SeoIssue::make('title_repetition', "«{$word}» repeats in the title.", $at);
        }

        if (SeoTextChecks::isLatinOnly($page->title)) {
            $issues[] = SeoIssue::make('title_script', 'The title has no Persian text.', $at);
        }

        if (($year = SeoTextChecks::outdatedYear($page->title)) !== null) {
            $issues[] = SeoIssue::make('title_year', "The title names the year {$year}.", $at);
        }

        if (SeoTextChecks::isKeywordList($page->description)) {
            $issues[] = SeoIssue::make('description_keyword_list', 'The meta description is a list of keywords.', $at);
        }

        if ($page->renderMs > self::SLOW_RENDER_MS) {
            $issues[] = SeoIssue::make('slow_render', 'The server took '.round($page->renderMs).' ms to render the page (measured in the app; slow responses cost crawl budget and LCP).', $at);
        }

        $issues = [...$issues, ...self::images($page, $at), ...self::structuredData($page, $at)];

        return $checkAnchors ? [...$issues, ...self::anchors($page, $at)] : $issues;
    }

    /**
     * @param  array<string, string>  $at
     * @return list<array<string, mixed>>
     */
    public static function images(RenderedPage $page, array $at): array
    {
        $issues = [];

        foreach ($page->images as $index => $image) {
            if ($image['alt'] === null) {
                $issues[] = SeoIssue::make('image_alt_missing', "No alt on {$image['src']}.", $at);
            } elseif (($word = SeoTextChecks::repeatedWord($image['alt'])) !== null) {
                $issues[] = SeoIssue::make('image_alt_stuffed', "«{$word}» repeats in the alt of {$image['src']}.", $at);
            }

            if ($image['width'] === null || $image['height'] === null) {
                $issues[] = SeoIssue::make('image_no_dimensions', "No width/height on {$image['src']} (layout shift).", $at);
            }

            if ($index === 0 && $image['loading'] === 'lazy') {
                $issues[] = SeoIssue::make('lcp_image_lazy', "The first image {$image['src']} is lazy-loaded; it is likely the LCP element.", $at);
            }
        }

        return $issues;
    }

    /**
     * Product JSON-LD: Google's required and recommended merchant-listing properties, the offer agreeing with the
     * price and stock the page shows, variants as a ProductGroup, and no rating without visible reviews.
     *
     * @param  array<string, mixed>  $block
     * @param  array<string, string>  $at
     * @return list<array<string, mixed>>
     */
    private static function product(RenderedPage $page, array $block, array $at): array
    {
        $issues = [];
        $offers = is_array($block['offers'] ?? null) ? $block['offers'] : [];
        $aggregate = ($offers['@type'] ?? null) === 'AggregateOffer';
        $offer = $aggregate ? ($offers['offers'][0] ?? []) : (array_is_list($offers) ? ($offers[0] ?? []) : $offers);

        $missing = array_keys(array_filter([
            'name' => blank($block['name'] ?? null),
            'image' => blank($block['image'] ?? null),
            'offers.price' => ! is_numeric($offer['price'] ?? null) || (float) $offer['price'] <= 0,
            'offers.priceCurrency' => preg_match('/^[A-Z]{3}$/', (string) ($offer['priceCurrency'] ?? '')) !== 1,
        ]));

        if ($offers !== [] && $missing !== []) {
            $issues[] = SeoIssue::make('product_schema_required', 'Product JSON-LD lacks: '.implode(', ', $missing).'.', $at);
        }

        $recommended = array_keys(array_filter([
            'brand' => blank($block['brand'] ?? null),
            'sku or gtin' => blank($block['sku'] ?? null) && blank($block['gtin13'] ?? null) && blank($block['gtin'] ?? null),
            'offers.availability' => blank($offer['availability'] ?? null),
            'offers.shippingDetails' => blank($offer['shippingDetails'] ?? null),
            'offers.hasMerchantReturnPolicy' => blank($offer['hasMerchantReturnPolicy'] ?? null),
        ]));

        if ($offers !== [] && $recommended !== []) {
            $issues[] = SeoIssue::make('product_schema_recommended', 'Product JSON-LD could add: '.implode(', ', $recommended).' (a code change, not an agent proposal).', $at);
        }

        if (is_numeric($offer['price'] ?? null) && $page->bodyText !== '' && ! str_contains($page->bodyText, Toman::format((int) $offer['price'], false))) {
            $issues[] = SeoIssue::make('offer_price_mismatch', 'The Offer price ('.Toman::format((int) $offer['price']).') does not appear on the page; markup must match the visible price.', $at);
        }

        $stock = match ((string) ($offer['availability'] ?? '')) {
            'https://schema.org/InStock' => StockStatus::Available,
            'https://schema.org/BackOrder' => StockStatus::OnRequest,
            'https://schema.org/OutOfStock' => StockStatus::OutOfStock,
            default => null,
        };

        // A whole word: «موجود» (in stock) is also inside «ناموجود» (out of stock).
        if ($stock !== null && $page->bodyText !== '' && preg_match('/(?<![\p{L}\x{200C}])'.preg_quote($stock->label(), '/').'(?![\p{L}\x{200C}])/u', $page->bodyText) !== 1) {
            $issues[] = SeoIssue::make('offer_availability_mismatch', "The Offer says {$offer['availability']} but the page does not show «{$stock->label()}».", $at);
        }

        if ($aggregate) {
            $issues[] = SeoIssue::make('product_group_missing', 'Several variants are marked up as one Product with an AggregateOffer; Google\'s variant markup is a ProductGroup with hasVariant, variesBy and productGroupID.', $at);
        }

        if (isset($block['aggregateRating']) || isset($block['review'])) {
            $issues[] = SeoIssue::make('rating_without_reviews', 'Product JSON-LD has a rating or reviews, but the site shows no product reviews; ratings must come from reviews visible on the page.', $at);
        }

        return $issues;
    }

    /**
     * @param  array<string, string>  $at
     * @return list<array<string, mixed>>
     */
    private static function canonical(RenderedPage $page, array $at): array
    {
        if ($page->canonical === null) {
            return [SeoIssue::make('canonical_not_self', 'No canonical link.', $at)];
        }

        if (! str_starts_with($page->canonical, 'http')) {
            return [SeoIssue::make('canonical_relative', "Relative canonical «{$page->canonical}».", $at)];
        }

        parse_str((string) parse_url($page->path, PHP_URL_QUERY), $query);
        $expected = url((string) parse_url($page->path, PHP_URL_PATH)).(isset($query['page']) && (int) $query['page'] > 1 ? '?page='.(int) $query['page'] : '');

        return rawurldecode($page->canonical) === rawurldecode($expected)
            ? []
            : [SeoIssue::make('canonical_not_self', "Indexable page with canonical {$page->canonical}.", $at)];
    }

    /**
     * @param  array<string, string>  $at
     * @return list<array<string, mixed>>
     */
    private static function anchors(RenderedPage $page, array $at): array
    {
        $issues = [];

        foreach ($page->links as $link) {
            if ($link['text'] === '') {
                continue;
            }

            if (SeoTextChecks::isGenericAnchor($link['text'])) {
                $issues[] = SeoIssue::make('anchor_generic', "Link to {$link['path']} says only «{$link['text']}».", $at);
            }
        }

        foreach ($page->links as $link) {
            if (preg_match('/[?&](utm_[a-z]+|ref|fbclid|gclid|sid|session)=/i', $link['path']) === 1) {
                $issues[] = SeoIssue::make('internal_link_tracking', "Internal link with tracking parameters: {$link['path']}.", $at);
            }

            parse_str((string) parse_url($link['path'], PHP_URL_QUERY), $query);

            if (array_intersect(array_map(fn (int|string $key): string => (string) $key, array_keys($query)), self::FACET_PARAMETERS) !== []) {
                $issues[] = SeoIssue::make('facet_link_crawlable', "Crawlable link to a filtered or sorted list: {$link['path']}. Every filter combination is a URL Googlebot may crawl; keep filters and sorting as buttons (wire:click), or add rel=nofollow.", $at);
            }
        }

        return $issues;
    }

    /**
     * Required and recommended properties of the JSON-LD types Google uses for Hutana's pages.
     *
     * @param  array<string, string>  $at
     * @return list<array<string, mixed>>
     */
    public static function structuredData(RenderedPage $page, array $at): array
    {
        $issues = [];

        foreach ($page->jsonLd as $block) {
            $type = $block['@type'] ?? null;

            if ($type === 'Product') {
                $issues = [...$issues, ...self::product($page, $block, $at)];
            }

            if ($type === 'BreadcrumbList') {
                $items = $block['itemListElement'] ?? [];
                $withoutUrl = array_filter(array_slice($items, 0, -1), fn (array $item): bool => blank($item['item'] ?? null));

                if (count($items) < 2 || $withoutUrl !== []) {
                    $issues[] = SeoIssue::make('breadcrumb_schema', 'BreadcrumbList needs two or more items, with item URLs on all but the last.', $at);
                }
            }

            if (in_array($type, ['Organization', 'OnlineStore', 'Store'], true)) {
                $missing = array_keys(array_filter([
                    'name' => blank($block['name'] ?? null),
                    'url' => blank($block['url'] ?? null),
                    'logo' => blank($block['logo'] ?? null),
                    'hasMerchantReturnPolicy' => blank($block['hasMerchantReturnPolicy'] ?? null),
                    'hasShippingService' => blank($block['hasShippingService'] ?? null),
                ]));

                if ($missing !== []) {
                    $issues[] = SeoIssue::make('organization_schema', "{$type} JSON-LD could add: ".implode(', ', $missing).'.', $at);
                }
            }

            if ($type === 'WebSite' && filled($block['name'] ?? null) && ! str_contains((string) $page->title, (string) $block['name'])) {
                $issues[] = SeoIssue::make('site_name_consistency', "WebSite name «{$block['name']}» is not in the home title «{$page->title}».", $at);
            }
        }

        return $issues;
    }
}
