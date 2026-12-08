<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Enums\SeoEntityType;
use App\Modules\Seo\Mcp\Support\AdminDataChecks;
use App\Modules\Seo\Mcp\Support\AppPageRenderer;
use App\Modules\Seo\Mcp\Support\SeoIssue;
use App\Modules\Seo\Mcp\Support\SeoRecordChecks;
use App\Modules\Seo\Mcp\Support\SeoTool;
use App\Modules\Seo\Mcp\Support\SiteScan;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('seo_run_automated_seo_scan')]
#[Description('The whole-site SEO check against Google\'s guidance; call it with no arguments for everything. (1) Admin-managed data from the database: every product, category, subcategory, brand, page, tag and collection (missing, duplicate, badly sized or boilerplate titles and descriptions, thin listings, missing or shared product text, overlapping taxonomy, brand mismatches, health claims, empty listings), redirects (loops, chains, broken targets), menu and banner links, image alt text, store details. (2) The public site rendered inside the app: every sitemap page plus filter, sort, tracking and pagination variants, robots.txt (title, meta, canonical, robots, H1, JSON-LD, images, anchors, duplicates across pages). Each issue has a tier (CRITICAL, HIGH, MEDIUM, CONTINUOUS) and fix: proposal (new text to suggest in the report; read the record with seo_get_entity_snapshot), admin (fix the data in the panel), code (a developer; file named) or decision (the owner). Pages are checked in batches: pass next_offset back as page_offset to continue. It changes nothing.')]
#[IsReadOnly]
final class SeoRunAutomatedSeoScan extends SeoTool
{
    private const int MAX_ISSUES = 300;

    /** The tool to read next for each issue code (the record's facts before suggesting new text); anything else needs a developer or an admin decision. */
    private const array NEXT_TOOL = [
        'missing_title' => 'seo_get_entity_snapshot',
        'missing_description' => 'seo_get_entity_snapshot',
        'duplicate_title' => 'seo_get_entity_snapshot',
        'duplicate_description' => 'seo_get_entity_snapshot',
        'title_length' => 'seo_get_entity_snapshot',
        'description_length' => 'seo_get_entity_snapshot',
        'title_repetition' => 'seo_get_entity_snapshot',
        'title_script' => 'seo_get_entity_snapshot',
        'title_year' => 'seo_get_entity_snapshot',
        'title_boilerplate' => 'seo_get_entity_snapshot',
        'description_keyword_list' => 'seo_get_entity_snapshot',
        'noindex_empty' => 'seo_audit_canonicals_and_indexability',
        'thin_listing' => 'seo_get_entity_snapshot',
        'product_text_missing' => 'seo_get_entity_snapshot',
        'description_shared' => 'seo_get_entity_snapshot',
        'ymyl_claim_in_text' => 'seo_get_entity_snapshot',
        'media_alt_missing' => 'seo_get_entity_snapshot',
        'duplicate_page_title' => 'seo_get_entity_snapshot',
        'duplicate_page_description' => 'seo_get_entity_snapshot',
        'description_missing_on_page' => 'seo_get_entity_snapshot',
    ];

    private const int PAGES_PER_CALL = 150;

    /** What this scan cannot measure. */
    private const array NOT_COVERED = [
        'Core Web Vitals field data (LCP, INP, CLS): phase 3, CrUX and PageSpeed Insights',
        'Rankings, impressions, CTR and queries: not in this scan; use the gsc_* and seo_find_*/seo_detect_* Search Console tools',
        'Search volume and keyword difficulty: phase 3, a keyword provider',
        'Backlinks and brand mentions: phase 3, a backlink provider',
        'H1 overrides: phase 2',
    ];

    public function handle(Request $request, AppPageRenderer $renderer, SiteScan $sitemap): ResponseFactory
    {
        $input = $request->validate([
            'include_pages' => ['sometimes', 'boolean'],
            'page_offset' => ['sometimes', 'integer', 'min:0'],
            'max_pages' => ['sometimes', 'integer', 'min:1', 'max:300'],
            'entity_types' => ['sometimes', 'array'],
            'entity_types.*' => ['string', 'in:'.implode(',', array_column(SeoEntityType::pageTypes(), 'value'))],
            'priority_tiers' => ['sometimes', 'array'],
            'priority_tiers.*' => ['string', 'in:'.implode(',', SeoIssue::TIERS)],
        ]);
        $offset = (int) ($input['page_offset'] ?? 0);
        $types = isset($input['entity_types']) ? array_values(array_map(fn (string $type): SeoEntityType => SeoEntityType::from($type), $input['entity_types'])) : SeoEntityType::pageTypes();
        $wholeSite = ! isset($input['entity_types']);
        $issues = $offset === 0 ? SeoRecordChecks::run($types) : [];
        $site = null;

        if ($wholeSite && $offset === 0) {
            $issues = [...$issues, ...AdminDataChecks::run($renderer)];
        }

        if ($wholeSite && ($input['include_pages'] ?? true)) {
            $site = $sitemap->run($offset, (int) ($input['max_pages'] ?? self::PAGES_PER_CALL));
            $issues = [...$issues, ...$site['issues']];
        }

        $issues = SeoIssue::sorted($issues, $input['priority_tiers'] ?? SeoIssue::TIERS);
        $byTier = [];
        $byFix = [];

        foreach ($issues as $issue) {
            $byTier[$issue['tier']][$issue['code']] = ($byTier[$issue['tier']][$issue['code']] ?? 0) + 1;
            $byFix[$issue['fix']] = ($byFix[$issue['fix']] ?? 0) + 1;
        }

        return $this->answer([
            'summary' => [
                'total' => count($issues),
                'by_tier' => array_map(fn (array $codes): int => array_sum($codes), $byTier),
                'by_fix' => $byFix,
                'codes' => $byTier,
                'pages_checked' => $site === null ? 0 : $site['pages'],
                'pages_total' => $site === null ? 0 : $site['total_pages'],
                'next_offset' => $site['next_offset'] ?? null,
                'not_covered' => self::NOT_COVERED,
            ],
            'total' => count($issues),
            'issues' => array_map(
                fn (array $issue): array => $issue + ['next_tool' => self::NEXT_TOOL[$issue['code']] ?? 'manual'],
                array_slice($issues, 0, self::MAX_ISSUES),
            ),
            'truncated' => count($issues) > self::MAX_ISSUES,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'entity_types' => $schema->array()->items($schema->string()->enum(array_column(SeoEntityType::cases(), 'value')))->description('Only these record types, without admin data or pages. Leave out for the whole site.'),
            'priority_tiers' => $schema->array()->items($schema->string()->enum(SeoIssue::TIERS))->description('Default: all.'),
            'include_pages' => $schema->boolean()->description('Render and check the public pages (default true; whole-site scans only).'),
            'page_offset' => $schema->integer()->description('Continue the page check from next_offset of the previous call.'),
            'max_pages' => $schema->integer()->description('Pages per call, default 150, max 300.'),
        ];
    }
}
