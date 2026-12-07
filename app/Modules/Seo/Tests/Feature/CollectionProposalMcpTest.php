<?php

declare(strict_types=1);

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductCollection;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Models\Tag;
use App\Modules\Identity\Enums\AdminRole;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Actions\ApplyCollectionProposal;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Mcp\HutanaSeoServer;
use App\Modules\Seo\Mcp\Tools\CatalogApplyCollectionProposals;
use App\Modules\Seo\Mcp\Tools\CatalogListBrands;
use App\Modules\Seo\Mcp\Tools\CatalogListCategories;
use App\Modules\Seo\Mcp\Tools\CatalogListCollections;
use App\Modules\Seo\Mcp\Tools\CatalogListProducts;
use App\Modules\Seo\Mcp\Tools\CatalogListTags;
use App\Modules\Seo\Mcp\Tools\CatalogStageCollectionProposals;
use App\Modules\Seo\Models\CollectionProposal;
use Illuminate\Support\Facades\Http;

/*
| Collections through the SEO MCP server (user decision, 2026-12-07): the agent reads the catalog, stages a new
| collection or products to add to an existing one, shows the user the plan, and creates it with
| catalog_apply_collection_proposals only after the user's yes in chat (or an admin approves it in the admin).
*/

function collectionMember(int $priceRial = 1_250_000): Product
{
    return Product::factory()->active()->has(ProductVariant::factory()->state([ProductVariant::COLUMN_PRICE => $priceRial, ProductVariant::COLUMN_SALE_PRICE => null]), 'variants')->create();
}

function collectionToCreate(array $productIds, array $overrides = []): array
{
    return ['items' => [[
        'action' => 'create',
        'name_fa' => 'آبرسان زمستانه',
        'name_en' => 'Winter Hydration',
        'slug' => 'winter-hydration',
        'description' => 'کرم‌ها و سرم‌های آبرسان برای پوست خشک در روزهای سرد.',
        'is_active' => false,
        'product_ids' => $productIds,
        'rationale' => 'تقاضای فصلی زمستان.',
        ...$overrides,
    ]]];
}

beforeEach(fn () => Http::preventStrayRequests());

it('lists products with their lowest price in toman and stock, and without cost, commission or sales figures', function (): void {
    $product = collectionMember(1_250_000);
    Product::factory()->create();

    $response = HutanaSeoServer::tool(CatalogListProducts::class, [])
        ->assertOk()
        ->assertSee(['"price_toman":125000', '"in_stock":true', '"sellable":true', '"id":'.$product->getId()]);

    foreach (['commission', 'cost', 'sales_30d', 'units_sold', 'score', 'supplier'] as $forbidden) {
        $response->assertDontSee('"'.$forbidden);
    }

    // Drafts are left out unless asked for.
    expect(Product::query()->count())->toBe(2);
    HutanaSeoServer::tool(CatalogListProducts::class, ['max_price_toman' => 100_000])->assertSee('"items":[]');
});

it('counts only products for sale under each category, subcategory, brand and tag', function (): void {
    $product = collectionMember();
    Product::factory()->create([Product::COLUMN_BRAND_ID => $product->getBrand()->getId(), Product::COLUMN_PRIMARY_SUBCATEGORY_ID => $product->getPrimarySubcategory()->getId()]);
    $tag = Tag::factory()->create();
    $tag->products()->attach($product->getId());

    HutanaSeoServer::tool(CatalogListCategories::class, [])->assertOk()->assertSee('"sellable_products":1')->assertDontSee('"sellable_products":2');
    HutanaSeoServer::tool(CatalogListBrands::class, [])->assertOk()->assertSee('"sellable_products":1');
    HutanaSeoServer::tool(CatalogListTags::class, [])->assertOk()->assertSee(['"id":'.$tag->getId(), '"sellable_products":1']);
});

it('lists collections with their members in the admin\'s order and how many are for sale', function (): void {
    $collection = ProductCollection::factory()->create();
    [$first, $second] = [collectionMember(), Product::factory()->create()];
    $collection->products()->attach([$second->getId() => [ProductCollection::PIVOT_SORT => 2], $first->getId() => [ProductCollection::PIVOT_SORT => 1]]);

    HutanaSeoServer::tool(CatalogListCollections::class, ['with_members' => true])
        ->assertOk()
        ->assertSee(['"members_count":2', '"sellable_members_count":1', '"members":[{"id":'.$first->getId()]);
});

it('stages a new collection without creating it, then creates it hidden with its products in order after the user confirms', function (): void {
    [$first, $second] = [collectionMember(), collectionMember()];

    HutanaSeoServer::tool(CatalogStageCollectionProposals::class, collectionToCreate([$second->getId(), $first->getId()]))->assertOk();
    expect(ProductCollection::query()->where(ProductCollection::COLUMN_SLUG, 'winter-hydration')->exists())->toBeFalse();

    $proposal = CollectionProposal::query()->sole();
    HutanaSeoServer::tool(CatalogApplyCollectionProposals::class, ['proposal_ids' => [$proposal->getId()]])
        ->assertSee(['"status":"applied"', '/collections/winter-hydration']);

    $collection = ProductCollection::query()->where(ProductCollection::COLUMN_SLUG, 'winter-hydration')->sole();
    expect($collection->getNameFa())->toBe('آبرسان زمستانه')
        ->and($collection->isActive())->toBeFalse()
        ->and($collection->products()->pluck('products.id')->all())->toBe([$second->getId(), $first->getId()])
        ->and($proposal->fresh()->getCollectionId())->toBe($collection->getId());

    // Applying again does nothing: the proposal is no longer pending.
    HutanaSeoServer::tool(CatalogApplyCollectionProposals::class, ['proposal_ids' => [$proposal->getId()]])->assertSee(['refused', 'not_pending']);
});

it('adds products to the end of an existing collection', function (): void {
    $collection = ProductCollection::factory()->create();
    [$present, $added] = [collectionMember(), collectionMember()];
    $collection->products()->attach($present->getId(), [ProductCollection::PIVOT_SORT => 1]);

    HutanaSeoServer::tool(CatalogStageCollectionProposals::class, ['items' => [['action' => 'add_products', 'collection_id' => $collection->getId(), 'product_ids' => [$present->getId()], 'rationale' => 'افزودن.']]])
        ->assertHasErrors(['already_in_collection']);
    HutanaSeoServer::tool(CatalogStageCollectionProposals::class, ['items' => [['action' => 'add_products', 'collection_id' => $collection->getId(), 'product_ids' => [$added->getId()], 'rationale' => 'افزودن.']]])
        ->assertOk();

    HutanaSeoServer::tool(CatalogApplyCollectionProposals::class, ['proposal_ids' => [CollectionProposal::query()->sole()->getId()]])->assertSee('"status":"applied"');

    expect($collection->products()->pluck('products.id')->all())->toBe([$present->getId(), $added->getId()]);
});

it('refuses a collection that breaks the rules, and stores nothing', function (Closure $overrides, string $code): void {
    ProductCollection::factory()->create([ProductCollection::COLUMN_SLUG => 'taken-slug']);
    $product = collectionMember();

    HutanaSeoServer::tool(CatalogStageCollectionProposals::class, collectionToCreate([$product->getId()], $overrides()))
        ->assertHasErrors([$code]);

    expect(CollectionProposal::query()->count())->toBe(0);
})->with([
    'no decision about going live' => [fn (): array => ['is_active' => null], 'validation_failed'],
    'a Persian slug' => [fn (): array => ['slug' => 'آبرسان'], 'validation_failed'],
    'a taken slug' => [fn (): array => ['slug' => 'taken-slug'], 'duplicate_value'],
    'a Latin-only Persian name' => [fn (): array => ['name_fa' => 'Winter Hydration'], 'validation_failed'],
    'a health claim' => [fn (): array => ['description' => 'سرمی برای درمان قطعی خشکی پوست در زمستان.'], 'ymyl_claim'],
    'a draft product' => [fn (): array => ['product_ids' => [Product::factory()->create()->getId()]], 'product_not_sellable'],
]);

it('marks the proposal stale and creates nothing when the slug was taken after it was proposed', function (): void {
    $proposal = CollectionProposal::factory()->create();
    ProductCollection::factory()->create([ProductCollection::COLUMN_SLUG => $proposal->getSlug()]);

    HutanaSeoServer::tool(CatalogApplyCollectionProposals::class, ['proposal_ids' => [$proposal->getId()]])->assertSee('"status":"stale"');

    expect($proposal->fresh()->getStatus())->toBe(SeoProposalStatus::Stale)
        ->and(ProductCollection::query()->where(ProductCollection::COLUMN_SLUG, $proposal->getSlug())->count())->toBe(1);
});

it('lets only admins with Approve:CollectionProposal approve in the admin', function (): void {
    $editor = AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::ContentEditor)->create();
    $proposal = CollectionProposal::factory()->create();

    expect(fn () => app(ApplyCollectionProposal::class)($proposal, $editor))->toThrow(SeoProposalRefused::class);
    $this->actingAs($editor, 'admin')->get('/admin/collection-proposals')->assertForbidden();

    $admin = AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::SuperAdmin)->create();
    expect(app(ApplyCollectionProposal::class)($proposal, $admin))->toBe(SeoProposalStatus::Applied);
});
