<?php

declare(strict_types=1);

use App\Modules\Catalog\Actions\AddProductsToCollection;
use App\Modules\Catalog\Enums\ProductType;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductCollection;
use App\Modules\Identity\Enums\AdminRole;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Actions\ApplySeoProposal;
use App\Modules\Seo\Enums\SeoEntityType;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Mcp\HutanaSeoServer;
use App\Modules\Seo\Mcp\Tools\SeoAuditOnpageAndLinks;
use App\Modules\Seo\Mcp\Tools\SeoGetEntitySnapshot;
use App\Modules\Seo\Mcp\Tools\SeoRunAutomatedSeoScan;
use App\Modules\Seo\Mcp\Tools\SeoStageMetadataUpdate;
use App\Modules\Seo\Models\SeoChange;
use App\Modules\Seo\Models\SeoProposal;
use Illuminate\Support\Facades\Http;

const SEO_TITLE = 'خرید مکمل غذایی و ویتامین اصل';

const SEO_DESCRIPTION = 'خرید آنلاین ویتامین‌ها، مواد معدنی، امگا ۳ و پروبیوتیک‌ها از برندهای معتبر؛ مشخصات و دوز هر محصول را مقایسه کنید و سفارش دهید.';

function stageItem(string $type, int $id, array $updates): array
{
    return ['items' => [['entity_type' => $type, 'entity_id' => $id, 'updates' => $updates, 'rationale' => 'عنوان سئو خالی است.']]];
}

function seoApprover(AdminRole $role = AdminRole::SuperAdmin): AdminUser
{
    return AdminUser::factory()->withTwoFactorAuthentication()->withRole($role)->create();
}

beforeEach(fn () => Http::preventStrayRequests());

it('has three tools that change the live site, seo_apply_proposals, catalog_apply_collection_proposals and catalog_apply_tag_proposals, and nothing that deletes, creates or approves', function (): void {
    HutanaSeoServer::tools()->assertRegistered([SeoStageMetadataUpdate::class, SeoRunAutomatedSeoScan::class]);
    $names = collect((new ReflectionClass(HutanaSeoServer::class))->getDefaultProperties()['tools'])->map(fn (string $tool): string => app($tool)->name());

    expect($names)->toContain('seo_stage_metadata_update', 'seo_run_automated_seo_scan', 'seo_apply_proposals', 'seo_revert_change')
        ->and($names->filter(fn (string $name): bool => preg_match('/approve|apply|publish|delete|create/', $name) === 1)->values()->all())->toBe(['seo_apply_proposals', 'catalog_apply_collection_proposals', 'catalog_apply_tag_proposals', 'search_apply_synonym_proposals']);

    // In code too: only the four apply tools reach their Apply Action, and no tool saves, updates or deletes a model itself.
    foreach (glob(app_path('Modules/Seo/Mcp/Tools/*.php')) as $file) {
        $code = (string) file_get_contents($file);

        expect(str_contains($code, 'ApplySeoProposal'))->toBe(basename($file) === 'SeoApplyProposals.php')
            ->and(str_contains($code, 'ApplyCollectionProposal'))->toBe(basename($file) === 'CatalogApplyCollectionProposals.php')
            ->and(str_contains($code, 'ApplyTagProposal'))->toBe(basename($file) === 'CatalogApplyTagProposals.php')
            ->and(str_contains($code, 'ApplySynonymProposal'))->toBe(basename($file) === 'SearchApplySynonymProposals.php')
            ->and(preg_match('/->(save|update|delete|forceDelete|forceFill|fill)\(|::(create|insert|update|delete)\(|DB::/', $code))->toBe(0, basename($file));
    }
});

it('refuses fields, types and records outside the allowlist, and stores nothing', function (array $updates, string $type, string $code): void {
    $category = Category::factory()->create();

    HutanaSeoServer::tool(SeoStageMetadataUpdate::class, stageItem($type, $category->getId(), $updates))
        ->assertHasErrors([$code]);

    expect(SeoProposal::query()->count())->toBe(0);
})->with([
    'active switch' => [['is_active' => '0'], 'category', 'field_not_allowed'],
    'sort order' => [['sort' => '1'], 'category', 'field_not_allowed'],
    'a product field on a category' => [['short_description' => 'متن کوتاه'], 'category', 'field_not_allowed'],
    'spec name of the description' => [['meta_description' => SEO_DESCRIPTION], 'category', 'field_not_allowed'],
    'canonical' => [['canonical_url' => 'https://example.com'], 'category', 'field_not_allowed'],
    'a read-only type' => [['seo_title' => SEO_TITLE], 'tag', 'entity_not_allowed'],
    'an unknown type' => [['seo_title' => SEO_TITLE], 'order', 'entity_not_allowed'],
]);

it('refuses titles and descriptions that break the editorial rules', function (array $updates, string $code): void {
    $category = Category::factory()->create();

    HutanaSeoServer::tool(SeoStageMetadataUpdate::class, stageItem('category', $category->getId(), $updates))
        ->assertHasErrors([$code]);
})->with([
    'title too long' => [['seo_title' => str_repeat('مکمل ', 12)], 'length_out_of_range'],
    'description too short' => [['seo_description' => 'خرید مکمل'], 'length_out_of_range'],
    'brand in the title' => [['seo_title' => 'خرید مکمل غذایی از هوتانا'], 'validation_failed'],
    'treatment claim' => [['seo_title' => 'مکمل برای درمان ریزش مو'], 'ymyl_claim'],
    'cure claim' => [['seo_title' => 'کرمی برای شفای پوست'], 'ymyl_claim'],
]);

it('does not read «شفاف» (clear) as the claim «شفا»', function (): void {
    $category = Category::factory()->create();

    HutanaSeoServer::tool(SeoStageMetadataUpdate::class, stageItem('category', $category->getId(), ['seo_title' => 'ژل شستشوی شفاف‌کننده پوست']))
        ->assertOk();
});

it('stages a pending proposal per field without touching the record, and flags supplements for a pharmacist', function (): void {
    $supplements = Category::factory()->create([Category::COLUMN_NAME_FA => 'مکمل‌ها']);

    HutanaSeoServer::tool(SeoStageMetadataUpdate::class, stageItem('category', $supplements->getId(), ['seo_title' => SEO_TITLE, 'seo_description' => SEO_DESCRIPTION]))
        ->assertOk()
        ->assertSee('pending');

    expect(SeoProposal::query()->pluck(SeoProposal::COLUMN_FIELD)->all())->toEqualCanonicalizing(['seo_title', 'seo_description'])
        ->and(SeoProposal::query()->first()->needsYmylReview())->toBeTrue()
        ->and($supplements->fresh()->getSeoTitle())->toBeNull();

    HutanaSeoServer::tool(SeoStageMetadataUpdate::class, stageItem('category', $supplements->getId(), ['seo_title' => 'خرید ویتامین و مولتی‌ویتامین']))
        ->assertHasErrors(['pending_exists']);
});

it('flags supplement products for review even when the agent does not', function (): void {
    $product = Product::factory()->active()->create([Product::COLUMN_PRODUCT_TYPE => ProductType::Supplement]);

    HutanaSeoServer::tool(SeoStageMetadataUpdate::class, stageItem('product', $product->getId(), ['seo_title' => 'کپسول امگا ۳ روغن ماهی ۱۰۰۰']))->assertOk();

    expect(SeoProposal::query()->sole()->getFlags())->toBe([SeoProposal::FLAG_YMYL_REVIEW]);
});

it('publishes an approved proposal: only that column changes, the change is logged and the page shows it', function (): void {
    $category = Category::factory()->create([Category::COLUMN_SLUG => 'hair-care', Category::COLUMN_NAME_FA => 'مراقبت مو']);
    $proposal = SeoProposal::factory()->create([SeoProposal::COLUMN_ENTITY_ID => $category->getId(), SeoProposal::COLUMN_AFTER => 'خرید محصولات مراقبت مو و شامپو']);
    $admin = seoApprover();

    expect(app(ApplySeoProposal::class)($proposal, $admin))->toBe(SeoProposalStatus::Applied);

    $category->refresh();
    expect($category->getSeoTitle())->toBe('خرید محصولات مراقبت مو و شامپو')
        ->and($category->getNameFa())->toBe('مراقبت مو')
        ->and($proposal->fresh()->getStatus())->toBe(SeoProposalStatus::Applied)
        ->and(SeoChange::query()->sole())
        ->getAfter()->toBe('خرید محصولات مراقبت مو و شامپو')
        ->getApprovedBy()->toBe($admin->getKey());

    $this->get($category->url())->assertSee('<title>خرید محصولات مراقبت مو و شامپو | هوتانا</title>', false);
});

it('edits a collection\'s SEO title and meta description only, never its name, slug or text', function (array $updates, ?string $code): void {
    $collection = ProductCollection::factory()->create([ProductCollection::COLUMN_NAME_FA => 'ضدآفتاب‌ها', ProductCollection::COLUMN_SLUG => 'sunscreens']);

    $response = HutanaSeoServer::tool(SeoStageMetadataUpdate::class, stageItem('collection', $collection->getId(), $updates));

    $code === null ? $response->assertOk() : $response->assertHasErrors([$code]);
    expect(SeoProposal::query()->count())->toBe($code === null ? count($updates) : 0)
        ->and($collection->fresh())->getNameFa()->toBe('ضدآفتاب‌ها')->getSlug()->toBe('sunscreens')->getSeoTitle()->toBeNull();
})->with([
    'seo title and description' => [['seo_title' => 'خرید ضدآفتاب تابستانی اصل', 'seo_description' => SEO_DESCRIPTION], null],
    'name' => [['name_fa' => 'ضدآفتاب‌های تابستان'], 'field_not_allowed'],
    'slug' => [['slug' => 'summer-sunscreens'], 'field_not_allowed'],
    'description' => [['description' => 'متن تازه کالکشن'], 'field_not_allowed'],
]);

it('shows an applied collection SEO title on the collection page', function (): void {
    $collection = ProductCollection::factory()->create([ProductCollection::COLUMN_NAME_FA => 'ضدآفتاب‌ها']);
    app(AddProductsToCollection::class)($collection, [Product::factory()->active()->withVariants()->create()->getId()]);
    $proposal = SeoProposal::factory()->create([
        SeoProposal::COLUMN_ENTITY_TYPE => SeoEntityType::Collection,
        SeoProposal::COLUMN_ENTITY_ID => $collection->getId(),
        SeoProposal::COLUMN_URL => route('collections.show', $collection),
        SeoProposal::COLUMN_AFTER => 'خرید ضدآفتاب تابستانی اصل',
    ]);

    expect(app(ApplySeoProposal::class)($proposal, null))->toBe(SeoProposalStatus::Applied)
        ->and($collection->fresh()->getSeoTitle())->toBe('خرید ضدآفتاب تابستانی اصل');

    $this->get(route('collections.show', $collection))->assertSee('<title>خرید ضدآفتاب تابستانی اصل | هوتانا</title>', false);
});

it('needs a pharmacist note to approve health content', function (): void {
    $proposal = SeoProposal::factory()->ymyl()->create();

    expect(fn () => app(ApplySeoProposal::class)($proposal, seoApprover()))->toThrow(SeoProposalRefused::class)
        ->and(app(ApplySeoProposal::class)($proposal, seoApprover(), 'بازبینی شد؛ ادعای درمانی ندارد.'))->toBe(SeoProposalStatus::Applied);
});

it('does not apply a proposal whose live value changed after it was made, and marks it stale', function (): void {
    $proposal = SeoProposal::factory()->create();
    Category::query()->whereKey($proposal->getEntityId())->update([Category::COLUMN_SEO_TITLE => 'عنوانی که ادمین نوشت']);

    expect(app(ApplySeoProposal::class)($proposal, seoApprover()))->toBe(SeoProposalStatus::Stale)
        ->and(Category::query()->find($proposal->getEntityId())->getSeoTitle())->toBe('عنوانی که ادمین نوشت')
        ->and($proposal->fresh()->getStatus())->toBe(SeoProposalStatus::Stale)
        ->and(SeoChange::query()->count())->toBe(0);
});

it('lets only admins with Approve:SeoProposal approve, and keeps the change log append-only', function (): void {
    $proposal = SeoProposal::factory()->create();

    expect(fn () => app(ApplySeoProposal::class)($proposal, seoApprover(AdminRole::ContentEditor)))->toThrow(SeoProposalRefused::class);

    app(ApplySeoProposal::class)($proposal, seoApprover());

    expect(fn () => SeoChange::query()->sole()->update([SeoChange::COLUMN_AFTER => 'x']))->toThrow(LogicException::class)
        ->and(fn () => SeoChange::query()->sole()->delete())->toThrow(LogicException::class);
});

it('shows the approval page to super admins only', function (): void {
    SeoProposal::factory()->create();

    $this->actingAs(seoApprover(AdminRole::ContentEditor), 'admin')->get('/admin/seo-proposals')->assertForbidden();
    $this->actingAs(seoApprover(), 'admin')->get('/admin/seo-proposals')->assertOk()->assertSee('پیشنهادهای سئو');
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

it('scans records and reports missing and duplicate SEO text with the tool to fix it', function (): void {
    Category::factory()->count(2)->create([Category::COLUMN_NAME_FA => 'مراقبت پوست']);

    HutanaSeoServer::tool(SeoRunAutomatedSeoScan::class, ['entity_types' => [SeoEntityType::Category->value]])
        ->assertOk()
        ->assertSee(['missing_title', 'duplicate_title', 'seo_stage_metadata_update']);
});
