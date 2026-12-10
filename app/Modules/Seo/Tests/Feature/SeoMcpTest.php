<?php

declare(strict_types=1);

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Seo\Enums\SeoEntityType;
use App\Modules\Seo\Mcp\HutanaSeoServer;
use App\Modules\Seo\Mcp\Tools\SeoAuditOnpageAndLinks;
use App\Modules\Seo\Mcp\Tools\SeoGetEntitySnapshot;
use App\Modules\Seo\Mcp\Tools\SeoRunAutomatedSeoScan;
use Illuminate\Support\Facades\Http;

beforeEach(fn () => Http::preventStrayRequests());

it('changes the live site only through tags and synonyms: no tool stages or applies SEO fields, collections or code', function (): void {
    HutanaSeoServer::tools()->assertRegistered([SeoRunAutomatedSeoScan::class, SeoGetEntitySnapshot::class]);
    $names = collect((new ReflectionClass(HutanaSeoServer::class))->getDefaultProperties()['tools'])->map(fn (string $tool): string => app($tool)->name());

    expect($names)->toContain('seo_run_automated_seo_scan', 'gsc_query_performance', 'seo_find_ctr_anomalies')
        ->not->toContain('seo_stage_metadata_update', 'seo_apply_proposals', 'seo_revert_change', 'catalog_stage_collection_proposals', 'catalog_apply_collection_proposals')
        ->and($names->filter(fn (string $name): bool => preg_match('/stage|approve|apply|publish|revert|delete|create/', $name) === 1)->values()->all())
        // analytics_stage_event_proposals writes proposal rows only; the code change is made on dev, never by the server.
        ->toBe(['catalog_stage_tag_proposals', 'catalog_apply_tag_proposals', 'search_stage_synonym_proposals', 'search_apply_synonym_proposals', 'analytics_stage_event_proposals']);

    // In code too: only the two apply tools reach their Apply Action, and no tool saves, updates or deletes a model itself.
    foreach (glob(app_path('Modules/Seo/Mcp/Tools/*.php')) as $file) {
        $code = (string) file_get_contents($file);

        expect(str_contains($code, 'ApplyTagProposal'))->toBe(basename($file) === 'CatalogApplyTagProposals.php')
            ->and(str_contains($code, 'ApplySynonymProposal'))->toBe(basename($file) === 'SearchApplySynonymProposals.php')
            ->and(preg_match('/->(save|update|delete|forceDelete|forceFill|fill)\(|::(create|insert|update|delete)\(|DB::/', $code))->toBe(0, basename($file));
    }
});

it('tells the agent record facts but never prices, commission, sales or scores', function (): void {
    $product = Product::factory()->active()->create();

    HutanaSeoServer::tool(SeoGetEntitySnapshot::class, ['entity_type' => 'product', 'identifier' => (string) $product->getId()])
        ->assertOk()
        ->assertSee($product->getNameFa())
        ->assertDontSee(['commission', 'haraj', 'units_sold', 'sales_30d', '"score"', '"price"']);
});

it('audits pages inside the app and refuses other hosts', function (): void {
    Category::factory()->create([Category::COLUMN_SLUG => 'hair-care']);

    HutanaSeoServer::tool(SeoAuditOnpageAndLinks::class, ['urls_or_ids' => ['/categories/hair-care']])
        ->assertOk()
        ->assertSee('canonical');

    HutanaSeoServer::tool(SeoAuditOnpageAndLinks::class, ['urls_or_ids' => ['https://evil.example/x']])->assertHasErrors(['invalid_path']);
    HutanaSeoServer::tool(SeoAuditOnpageAndLinks::class, ['urls_or_ids' => ['//evil.example/x']])->assertHasErrors(['invalid_path']);
});

it('scans records and reports missing and duplicate SEO text with the record to read before suggesting new text', function (): void {
    Category::factory()->count(2)->create([Category::COLUMN_NAME_FA => 'مراقبت پوست']);

    HutanaSeoServer::tool(SeoRunAutomatedSeoScan::class, ['entity_types' => [SeoEntityType::Category->value]])
        ->assertOk()
        ->assertSee(['missing_title', 'duplicate_title', 'seo_get_entity_snapshot'])
        ->assertDontSee('seo_stage_metadata_update');
});
