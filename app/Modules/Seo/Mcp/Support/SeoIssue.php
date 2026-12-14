<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Support;

/**
 * The SEO problems the tools report and their priority (hutana-seo-mcp, references/google-guidance.md: each code
 * comes from a rule in Google's documentation). Tiers follow the spec's priority matrix.
 */
final class SeoIssue
{
    public const string CRITICAL = 'CRITICAL';

    public const string HIGH = 'HIGH';

    public const string MEDIUM = 'MEDIUM';

    public const string CONTINUOUS = 'CONTINUOUS';

    public const array TIERS = [self::CRITICAL, self::HIGH, self::MEDIUM, self::CONTINUOUS];

    /** Code => tier. */
    private const array CODES = [
        // Records
        'name_brand_mismatch' => self::CRITICAL,
        'ymyl_claim_in_text' => self::CRITICAL,
        'missing_title' => self::HIGH,
        'missing_description' => self::HIGH,
        'duplicate_title' => self::HIGH,
        'duplicate_description' => self::HIGH,
        'duplicate_name' => self::HIGH,
        'overlapping_taxonomy' => self::HIGH,
        'description_shared' => self::HIGH,
        'thin_listing' => self::HIGH,
        'product_text_missing' => self::HIGH,
        'title_length' => self::MEDIUM,
        'description_length' => self::MEDIUM,
        'title_repetition' => self::MEDIUM,
        'title_script' => self::MEDIUM,
        'title_year' => self::MEDIUM,
        'title_boilerplate' => self::MEDIUM,
        'description_keyword_list' => self::MEDIUM,
        'english_name_mismatch' => self::MEDIUM,
        'variants_without_group' => self::MEDIUM,
        'persian_slug' => self::MEDIUM,
        'noindex_empty' => self::CONTINUOUS,
        // Pages
        'page_status' => self::CRITICAL,
        'product_schema_required' => self::CRITICAL,
        'canonical_not_self' => self::HIGH,
        'canonical_relative' => self::HIGH,
        'canonical_to_noindex' => self::HIGH,
        'h1_count' => self::HIGH,
        'breadcrumb_schema' => self::HIGH,
        'sitemap_non_200' => self::HIGH,
        'sitemap_noindex' => self::HIGH,
        'sitemap_not_canonical' => self::HIGH,
        'sitemap_file_too_large' => self::HIGH,
        'redirect_chain' => self::HIGH,
        'title_h1_mismatch' => self::MEDIUM,
        'product_schema_recommended' => self::MEDIUM,
        'organization_schema' => self::MEDIUM,
        'site_name_consistency' => self::MEDIUM,
        'image_alt_missing' => self::MEDIUM,
        'image_alt_stuffed' => self::MEDIUM,
        'image_no_dimensions' => self::MEDIUM,
        'lcp_image_lazy' => self::MEDIUM,
        'anchor_generic' => self::MEDIUM,
        'anchor_empty' => self::MEDIUM,
        'internal_link_tracking' => self::MEDIUM,
        'orphan_page' => self::MEDIUM,
        'weak_inlinks' => self::MEDIUM,
        'deep_page' => self::MEDIUM,
        'anchor_shared' => self::MEDIUM,
        'link_to_redirect' => self::MEDIUM,
        'noindex_blocked_by_robots' => self::MEDIUM,
        'sitemap_lastmod_future' => self::MEDIUM,
        'robots_blocks_assets' => self::HIGH,
        'facet_not_noindex' => self::HIGH,
        'facet_empty_200' => self::CONTINUOUS,
        'pagination_link_missing' => self::MEDIUM,
        'no_landing_page' => self::MEDIUM,
        'cannibalization' => self::HIGH,
        // Admin-managed data and the whole site
        'redirect_loop' => self::CRITICAL,
        'redirect_hops' => self::HIGH,
        'redirect_target_broken' => self::HIGH,
        'link_broken' => self::HIGH,
        'link_to_noindex' => self::MEDIUM,
        'media_alt_missing' => self::MEDIUM,
        'settings_missing' => self::MEDIUM,
        'duplicate_page_title' => self::HIGH,
        'duplicate_page_description' => self::HIGH,
        'description_missing_on_page' => self::HIGH,
        // Crawl budget, product data, brand entity, Persian text (SEO engineering report, 2026-12-06)
        'facet_link_crawlable' => self::HIGH,
        'soft_404_risk' => self::MEDIUM,
        'http_caching_missing' => self::MEDIUM,
        'slow_render' => self::MEDIUM,
        'offer_price_mismatch' => self::CRITICAL,
        'offer_availability_mismatch' => self::CRITICAL,
        'product_group_missing' => self::MEDIUM,
        'rating_without_reviews' => self::CRITICAL,
        'nap_inconsistent' => self::HIGH,
        'trust_page_unpublished' => self::HIGH,
        'arabic_characters' => self::MEDIUM,
        'name_en_missing' => self::MEDIUM,
    ];

    /** Who fixes it: the agent by proposal, an admin in the panel, a developer in code, or the owner's decision. */
    public const string FIX_PROPOSAL = 'proposal';

    public const string FIX_ADMIN = 'admin';

    public const string FIX_CODE = 'code';

    public const string FIX_DECISION = 'decision';

    private const array FIXES = [
        'missing_title' => self::FIX_PROPOSAL, 'missing_description' => self::FIX_PROPOSAL, 'duplicate_title' => self::FIX_PROPOSAL,
        'duplicate_description' => self::FIX_PROPOSAL, 'title_length' => self::FIX_PROPOSAL, 'description_length' => self::FIX_PROPOSAL,
        'title_repetition' => self::FIX_PROPOSAL, 'title_script' => self::FIX_PROPOSAL, 'title_year' => self::FIX_PROPOSAL,
        'title_boilerplate' => self::FIX_PROPOSAL, 'description_keyword_list' => self::FIX_PROPOSAL, 'title_h1_mismatch' => self::FIX_PROPOSAL,
        'duplicate_page_title' => self::FIX_PROPOSAL, 'duplicate_page_description' => self::FIX_PROPOSAL, 'description_missing_on_page' => self::FIX_PROPOSAL,
        'name_brand_mismatch' => self::FIX_ADMIN, 'ymyl_claim_in_text' => self::FIX_PROPOSAL, 'duplicate_name' => self::FIX_ADMIN,
        'description_shared' => self::FIX_PROPOSAL, 'thin_listing' => self::FIX_PROPOSAL, 'product_text_missing' => self::FIX_PROPOSAL,
        'english_name_mismatch' => self::FIX_ADMIN, 'noindex_empty' => self::FIX_ADMIN, 'redirect_loop' => self::FIX_ADMIN,
        'redirect_hops' => self::FIX_ADMIN, 'redirect_target_broken' => self::FIX_ADMIN, 'redirect_chain' => self::FIX_ADMIN,
        'link_broken' => self::FIX_ADMIN, 'link_to_noindex' => self::FIX_ADMIN, 'media_alt_missing' => self::FIX_PROPOSAL,
        'settings_missing' => self::FIX_ADMIN, 'orphan_page' => self::FIX_ADMIN, 'weak_inlinks' => self::FIX_PROPOSAL,
        'deep_page' => self::FIX_PROPOSAL, 'anchor_shared' => self::FIX_PROPOSAL, 'link_to_redirect' => self::FIX_ADMIN,
        'overlapping_taxonomy' => self::FIX_DECISION, 'persian_slug' => self::FIX_DECISION, 'noindex_blocked_by_robots' => self::FIX_DECISION,
        'no_landing_page' => self::FIX_DECISION, 'cannibalization' => self::FIX_DECISION, 'facet_empty_200' => self::FIX_DECISION,
        'soft_404_risk' => self::FIX_DECISION, 'trust_page_unpublished' => self::FIX_ADMIN, 'name_en_missing' => self::FIX_ADMIN,
        'arabic_characters' => self::FIX_ADMIN,
    ];

    /** Where a developer fixes a code issue. */
    private const array FILES = [
        'product_schema_required' => 'app/Modules/Catalog/Support/ProductSeo.php',
        'product_schema_recommended' => 'app/Modules/Catalog/Support/ProductSeo.php',
        'variants_without_group' => 'app/Modules/Catalog/Support/ProductSeo.php',
        'product_group_missing' => 'app/Modules/Catalog/Support/ProductSeo.php',
        'offer_price_mismatch' => 'app/Modules/Catalog/Support/ProductSeo.php',
        'offer_availability_mismatch' => 'app/Modules/Catalog/Support/ProductSeo.php',
        'rating_without_reviews' => 'app/Modules/Catalog/Support/ProductSeo.php',
        'http_caching_missing' => 'bootstrap/app.php (a response middleware; Livewire pages carry a CSRF token, so design it carefully)',
        'nap_inconsistent' => 'app/Modules/Seo/Support/StructuredData.php, resources/views/components/layout/footer.blade.php',
        'organization_schema' => 'app/Modules/Seo/Support/StructuredData.php',
        'site_name_consistency' => 'app/Modules/Seo/Support/StructuredData.php',
        'breadcrumb_schema' => 'app/Modules/Seo/Support/StructuredData.php',
        'canonical_not_self' => 'app/Modules/Seo/Support/SeoDefaults.php',
        'canonical_relative' => 'app/Modules/Seo/Support/SeoDefaults.php',
        'canonical_to_noindex' => 'app/Modules/Seo/Support/SeoDefaults.php',
        'facet_not_noindex' => 'app/Modules/Seo/Support/SeoDefaults.php',
        'robots_blocks_assets' => 'app/Modules/Seo/Http/Controllers/RobotsController.php',
        'sitemap_non_200' => 'app/Modules/Catalog/Queries/SitemapAddresses.php',
        'sitemap_noindex' => 'app/Modules/Catalog/Queries/SitemapAddresses.php',
        'sitemap_not_canonical' => 'app/Modules/Catalog/Queries/SitemapAddresses.php',
        'sitemap_file_too_large' => 'app/Modules/Catalog/Queries/SitemapAddresses.php',
        'sitemap_lastmod_future' => 'app/Modules/Catalog/Queries/SitemapAddresses.php',
    ];

    /** The Livewire page that renders a path, for template issues (headings, images, anchors). */
    private const array VIEWS = [
        '/products/' => 'app/Modules/Catalog/resources/views/livewire/⚡product-page.blade.php',
        '/products' => 'app/Modules/Catalog/resources/views/livewire/⚡product-index.blade.php',
        '/categories/' => 'app/Modules/Catalog/resources/views/livewire/⚡category-page.blade.php',
        '/categories' => 'app/Modules/Catalog/resources/views/livewire/⚡category-index.blade.php',
        '/brands/' => 'app/Modules/Catalog/resources/views/livewire/⚡brand-page.blade.php',
        '/t/' => 'app/Modules/Catalog/resources/views/livewire/⚡tag-page.blade.php',
        '/collections/' => 'app/Modules/Catalog/resources/views/livewire/⚡collection-page.blade.php',
        '/pages/' => 'app/Modules/Content/resources/views/livewire/⚡static-page.blade.php',
        '/faq' => 'app/Modules/Content/resources/views/livewire/⚡faq-page.blade.php',
        '/contact' => 'app/Modules/Content/resources/views/livewire/⚡contact-page.blade.php',
        '/pharmacist' => 'app/Modules/Settings/resources/views/livewire/⚡pharmacist-page.blade.php',
        '/deals' => 'app/Modules/Catalog/resources/views/livewire/⚡deals-page.blade.php',
        '/' => 'app/Modules/Content/resources/views/livewire/⚡home-page.blade.php',
    ];

    public static function tier(string $code): string
    {
        return self::CODES[$code] ?? self::MEDIUM;
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    public static function make(string $code, string $detail, array $extra = []): array
    {
        $fix = self::FIXES[$code] ?? self::FIX_CODE;
        $file = self::FILES[$code] ?? ($fix === self::FIX_CODE && isset($extra['path']) ? self::view((string) $extra['path']) : null);

        return ['tier' => self::tier($code), 'code' => $code, 'fix' => $fix, 'detail' => $detail] + array_filter(['file' => $file]) + $extra;
    }

    public static function fix(string $code): string
    {
        return self::FIXES[$code] ?? self::FIX_CODE;
    }

    private static function view(string $path): ?string
    {
        $path = (string) parse_url($path, PHP_URL_PATH);

        foreach (self::VIEWS as $prefix => $view) {
            if ($prefix === '/' ? $path === '/' : ($path === $prefix || (str_ends_with($prefix, '/') && str_starts_with($path, $prefix)))) {
                return $view;
            }
        }

        return null;
    }

    /**
     * Issues of the asked tiers, the most urgent first.
     *
     * @param  list<array<string, mixed>>  $issues
     * @param  list<string>  $tiers
     * @return list<array<string, mixed>>
     */
    public static function sorted(array $issues, array $tiers = self::TIERS): array
    {
        $issues = array_values(array_filter($issues, fn (array $issue): bool => in_array($issue['tier'], $tiers, true)));
        usort($issues, fn (array $a, array $b): int => array_search($a['tier'], self::TIERS, true) <=> array_search($b['tier'], self::TIERS, true));

        return $issues;
    }
}
