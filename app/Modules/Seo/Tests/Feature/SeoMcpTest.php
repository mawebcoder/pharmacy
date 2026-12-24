<?php

declare(strict_types=1);

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductFaq;
use App\Modules\Catalog\Models\Tag;
use App\Modules\Content\Enums\PageHubType;
use App\Modules\Content\Models\Page;
use App\Modules\Seo\Enums\SeoEntityType;
use App\Modules\Seo\Mcp\HutanaSeoServer;
use App\Modules\Seo\Mcp\Tools\SeoAuditOnpageAndLinks;
use App\Modules\Seo\Mcp\Tools\SeoGetEntitySnapshot;
use App\Modules\Seo\Mcp\Tools\SeoListEntities;
use App\Modules\Seo\Mcp\Tools\SeoRunAutomatedSeoScan;
use App\Modules\Seo\Support\SeoFieldAllowlist;
use Illuminate\Support\Facades\Http;

beforeEach(fn () => Http::preventStrayRequests());

it('changes the live site only through confirmed SEO, tag and synonym proposals, never collections or code', function (): void {
    HutanaSeoServer::tools()->assertRegistered([SeoRunAutomatedSeoScan::class, SeoGetEntitySnapshot::class]);
    $names = collect((new ReflectionClass(HutanaSeoServer::class))->getDefaultProperties()['tools'])->map(fn (string $tool): string => app($tool)->name());

    expect($names)->toContain('seo_run_automated_seo_scan', 'gsc_query_performance', 'seo_find_ctr_anomalies')
        ->not->toContain('catalog_stage_collection_proposals', 'catalog_apply_collection_proposals')
        ->and($names->filter(fn (string $name): bool => preg_match('/stage|approve|apply|publish|revert|delete|create/', $name) === 1)->values()->all())
        // SEO fields go live only through seo_apply_proposals (ApplySeoProposal) after the user's yes (owner, 2026-12-11);
        // seo_revert_change only stages. analytics_stage_event_proposals and gtm_stage_changes write proposal rows only; gtm_apply_changes and gtm_publish
        // change Google Tag Manager only through ApplyGtmChanges and PublishGtmWorkspace after the user's confirmation.
        // catalog_apply_category_moves (ApplyProductCategoryMove) and ga4_create_key_events also need the user's yes (owner, 2026-12-12).
        // content_create_banner saves nothing: it answers a signed one-time upload link, and the upload creates the banner switched off (owner, 2026-12-22).
        ->toBe(['seo_stage_metadata_update', 'seo_apply_proposals', 'seo_revert_change', 'catalog_stage_tag_proposals', 'catalog_apply_tag_proposals', 'catalog_stage_category_moves', 'catalog_apply_category_moves', 'ga4_create_key_events', 'gtm_stage_changes', 'gtm_apply_changes', 'gtm_publish', 'search_stage_synonym_proposals', 'search_apply_synonym_proposals', 'content_create_banner', 'analytics_stage_event_proposals']);

    // In code too: only the apply tools reach their Apply Action, and no tool saves, updates or deletes a model itself.
    foreach (glob(app_path('Modules/Seo/Mcp/Tools/*.php')) as $file) {
        $code = (string) file_get_contents($file);

        expect(str_contains($code, 'ApplyTagProposal'))->toBe(basename($file) === 'CatalogApplyTagProposals.php')
            ->and(str_contains($code, 'ApplySynonymProposal'))->toBe(basename($file) === 'SearchApplySynonymProposals.php')
            ->and(str_contains($code, 'ApplySeoProposal'))->toBe(basename($file) === 'SeoApplyProposals.php')
            ->and(str_contains($code, 'ApplyProductCategoryMove'))->toBe(basename($file) === 'CatalogApplyCategoryMoves.php')
            ->and(str_contains($code, 'createKeyEvent('))->toBe(basename($file) === 'Ga4CreateKeyEvents.php')
            ->and(preg_match('/->(save|update|delete|forceDelete|forceFill|fill)\(|::(create|insert|update|delete)\(|DB::/', $code))->toBe(0, basename($file));
    }
});

it('tells the agent record facts but never prices, commission, sales or scores', function (): void {
    $product = Product::factory()->active()->create();
    ProductFaq::factory()->for($product)->create([ProductFaq::COLUMN_QUESTION => 'برای پوست چرب مناسب است؟']);

    HutanaSeoServer::tool(SeoGetEntitySnapshot::class, ['entity_type' => 'product', 'identifier' => (string) $product->getId()])
        ->assertOk()
        ->assertSee([$product->getNameFa(), 'برای پوست چرب مناسب است؟'])
        ->assertDontSee(['commission', 'haraj', 'units_sold', 'sales_30d', '"score"', '"price"']);
});

it('shows a guide page\'s type, hub and products read only, its editable fields unchanged', function (): void {
    $tag = Tag::factory()->create([Tag::COLUMN_NAME_FA => 'شوره سر']);
    $product = Product::factory()->active()->create([Product::COLUMN_NAME_FA => 'شامپو ضدشوره']);
    $guide = Page::factory()->article()->create([Page::COLUMN_REVIEWER => 'دکتر نمونه', Page::COLUMN_HUB_TYPE => PageHubType::Tag, Page::COLUMN_HUB_ID => $tag->getId()]);
    $guide->syncProductIds([$product->getId()]);

    HutanaSeoServer::tool(SeoListEntities::class, ['entity_type' => 'page'])->assertOk()->assertSee('"page_type":"article"');
    HutanaSeoServer::tool(SeoGetEntitySnapshot::class, ['entity_type' => 'page', 'identifier' => (string) $guide->getId()])
        ->assertOk()
        ->assertSee(['"reviewer":"دکتر نمونه"', '"type":"tag"', 'شوره سر', 'شامپو ضدشوره']);

    // The guide fields stay the admin's: nothing stages them (owner, 2026-12-15).
    expect(SeoFieldAllowlist::fieldsFor(SeoEntityType::Page))->not->toContain('type', 'published_at', 'reviewer', 'hub_type', 'hub_id', 'products');
});

it('audits pages inside the app and refuses other hosts', function (): void {
    Category::factory()->create([Category::COLUMN_SLUG => 'hair-care']);

    HutanaSeoServer::tool(SeoAuditOnpageAndLinks::class, ['urls_or_ids' => ['/categories/hair-care']])
        ->assertOk()
        ->assertSee('canonical');

    HutanaSeoServer::tool(SeoAuditOnpageAndLinks::class, ['urls_or_ids' => ['https://evil.example/x']])->assertHasErrors(['invalid_path']);
    HutanaSeoServer::tool(SeoAuditOnpageAndLinks::class, ['urls_or_ids' => ['//evil.example/x']])->assertHasErrors(['invalid_path']);
});

it('scans records and reports missing and duplicate SEO text with the tool that stages the fix', function (): void {
    Category::factory()->count(2)->create([Category::COLUMN_NAME_FA => 'مراقبت پوست']);

    HutanaSeoServer::tool(SeoRunAutomatedSeoScan::class, ['entity_types' => [SeoEntityType::Category->value]])
        ->assertOk()
        ->assertSee(['missing_title', 'duplicate_title', 'seo_stage_metadata_update']);
});
