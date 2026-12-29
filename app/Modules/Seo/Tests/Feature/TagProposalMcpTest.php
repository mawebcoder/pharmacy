<?php

declare(strict_types=1);

use App\Modules\Catalog\Enums\TagType;
use App\Modules\Catalog\Events\ProductsSearchFieldsChanged;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\Tag;
use App\Modules\Identity\Enums\AdminRole;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Actions\ApplyTagProposal;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Mcp\HutanaSeoServer;
use App\Modules\Seo\Mcp\Tools\CatalogApplyTagProposals;
use App\Modules\Seo\Mcp\Tools\CatalogListTagProposals;
use App\Modules\Seo\Mcp\Tools\CatalogStageTagProposals;
use App\Modules\Seo\Models\TagProposal;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;

/*
| Tags through the SEO MCP server (user request, 2026-12-07): the agent stages a new tag or products to tag with an
| existing one, shows the user the plan, and applies it with catalog_apply_tag_proposals only after the user's yes in
| chat (or an admin approves it in the admin).
*/

function taggable(): Product
{
    return Product::factory()->active()->withVariants()->create();
}

function tagToCreate(array $productIds, array $overrides = []): array
{
    return ['items' => [[
        'action' => 'create',
        'name_fa' => 'پوست خشک',
        'name_en' => 'Dry Skin',
        'slug' => 'dry-skin',
        'type' => 'need',
        'is_featured' => true,
        'product_ids' => $productIds,
        'rationale' => 'جست‌وجوی پرتکرار برای پوست خشک.',
        ...$overrides,
    ]]];
}

beforeEach(fn () => Http::preventStrayRequests());

it('stages a new tag without creating it, then creates it with its products and rebuilds their search documents after the user confirms', function (): void {
    Event::fake([ProductsSearchFieldsChanged::class]);
    [$first, $second] = [taggable(), taggable()];

    HutanaSeoServer::tool(CatalogStageTagProposals::class, tagToCreate([$first->getId(), $second->getId()]))->assertOk();
    expect(Tag::query()->where(Tag::COLUMN_SLUG, 'dry-skin')->exists())->toBeFalse();

    $proposal = TagProposal::query()->sole();
    HutanaSeoServer::tool(CatalogListTagProposals::class, ['status' => 'pending'])->assertSee(['"proposal_id":'.$proposal->getId(), '"type":"need"']);
    HutanaSeoServer::tool(CatalogApplyTagProposals::class, ['proposal_ids' => [$proposal->getId()]])
        ->assertSee(['"status":"applied"', '/t/dry-skin', '"products_count":2']);

    $tag = Tag::query()->where(Tag::COLUMN_SLUG, 'dry-skin')->sole();
    expect($tag->getNameFa())->toBe('پوست خشک')
        ->and($tag->getType())->toBe(TagType::Need)
        ->and($tag->isFeatured())->toBeTrue()
        ->and($tag->products()->pluck('products.id')->sort()->values()->all())->toBe([$first->getId(), $second->getId()])
        ->and($proposal->fresh()->getTagId())->toBe($tag->getId());
    Event::assertDispatched(ProductsSearchFieldsChanged::class, fn (ProductsSearchFieldsChanged $event): bool => $event->productIds === [$first->getId(), $second->getId()]);

    // Applying again does nothing: the proposal is no longer pending.
    HutanaSeoServer::tool(CatalogApplyTagProposals::class, ['proposal_ids' => [$proposal->getId()]])->assertSee(['refused', 'not_pending']);
});

it('creates a tag without products', function (): void {
    HutanaSeoServer::tool(CatalogStageTagProposals::class, tagToCreate([], ['product_ids' => null, 'type' => 'nutrient', 'name_fa' => 'نیاسینامید', 'name_en' => 'Niacinamide', 'slug' => 'niacinamide', 'is_featured' => false]))->assertOk();

    HutanaSeoServer::tool(CatalogApplyTagProposals::class, ['proposal_ids' => [TagProposal::query()->sole()->getId()]])->assertSee('"status":"applied"');

    expect(Tag::query()->where(Tag::COLUMN_SLUG, 'niacinamide')->sole()->products()->count())->toBe(0);
});

it('attaches products to an existing tag and refuses those that already carry it', function (): void {
    $tag = Tag::factory()->create();
    [$present, $added] = [taggable(), taggable()];
    $tag->products()->attach($present->getId());

    HutanaSeoServer::tool(CatalogStageTagProposals::class, ['items' => [['action' => 'attach_products', 'tag_id' => $tag->getId(), 'product_ids' => [$present->getId()], 'rationale' => 'افزودن.']]])
        ->assertHasErrors(['already_tagged']);
    HutanaSeoServer::tool(CatalogStageTagProposals::class, ['items' => [['action' => 'attach_products', 'tag_id' => $tag->getId(), 'product_ids' => [$added->getId()], 'rationale' => 'افزودن.']]])
        ->assertOk();

    HutanaSeoServer::tool(CatalogApplyTagProposals::class, ['proposal_ids' => [TagProposal::query()->sole()->getId()]])->assertSee('"status":"applied"');

    expect($tag->products()->pluck('products.id')->sort()->values()->all())->toBe([$present->getId(), $added->getId()]);
});

it('refuses a tag that breaks the rules, and stores nothing', function (Closure $overrides, string $code): void {
    Tag::factory()->create([Tag::COLUMN_SLUG => 'taken-slug', Tag::COLUMN_NAME_FA => 'نام گرفته‌شده']);
    TagProposal::factory()->create([TagProposal::COLUMN_SLUG => 'pending-slug', TagProposal::COLUMN_NAME_FA => 'در انتظار']);
    $product = taggable();

    HutanaSeoServer::tool(CatalogStageTagProposals::class, tagToCreate([$product->getId()], $overrides()))
        ->assertHasErrors([$code]);

    expect(TagProposal::query()->count())->toBe(1);
})->with([
    'no decision about featuring' => [fn (): array => ['is_featured' => null], 'validation_failed'],
    'no type' => [fn (): array => ['type' => null], 'validation_failed'],
    'a Persian slug' => [fn (): array => ['slug' => 'پوست-خشک'], 'validation_failed'],
    'a taken slug' => [fn (): array => ['slug' => 'taken-slug'], 'duplicate_value'],
    'a taken name' => [fn (): array => ['name_fa' => 'نام گرفته‌شده'], 'duplicate_value'],
    'a deleted tag\'s slug' => [fn (): array => ['slug' => tap(Tag::factory()->create([Tag::COLUMN_SLUG => 'old-slug']))->delete()->getSlug()], 'duplicate_value'],
    'a pending proposal\'s slug' => [fn (): array => ['slug' => 'pending-slug'], 'duplicate_value'],
    'a Latin-only Persian name' => [fn (): array => ['name_fa' => 'Dry Skin'], 'validation_failed'],
    'a health claim' => [fn (): array => ['name_fa' => 'درمان ریزش مو'], 'ymyl_claim'],
    'a draft product' => [fn (): array => ['product_ids' => [Product::factory()->create()->getId()]], 'product_not_sellable'],
]);

it('stores nothing of a call when one item breaks a rule', function (): void {
    $product = taggable();
    $call = tagToCreate([$product->getId()]);
    $call['items'][] = ['action' => 'attach_products', 'tag_id' => 999_999, 'product_ids' => [$product->getId()], 'rationale' => 'افزودن.'];

    HutanaSeoServer::tool(CatalogStageTagProposals::class, $call)->assertHasErrors(['not_found']);

    expect(TagProposal::query()->count())->toBe(0);
});

it('marks the proposal stale and creates nothing when the slug was taken after it was proposed', function (): void {
    $proposal = TagProposal::factory()->create();
    Tag::factory()->create([Tag::COLUMN_SLUG => $proposal->getSlug()]);

    HutanaSeoServer::tool(CatalogApplyTagProposals::class, ['proposal_ids' => [$proposal->getId()]])->assertSee('"status":"stale"');

    expect($proposal->fresh()->getStatus())->toBe(SeoProposalStatus::Stale)
        ->and(Tag::query()->where(Tag::COLUMN_SLUG, $proposal->getSlug())->count())->toBe(1);
});

it('lets only admins with Approve:TagProposal approve on «پیشنهادها» in the admin', function (): void {
    $editor = AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::ContentEditor)->create();
    $proposal = TagProposal::factory()->create();

    expect(fn () => app(ApplyTagProposal::class)($proposal, $editor))->toThrow(SeoProposalRefused::class);
    $this->actingAs($editor, 'admin')->get('/admin/marketing/suggestions')->assertForbidden();

    $admin = AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::SuperAdmin)->create();
    $this->actingAs($admin, 'admin')->get('/admin/marketing/suggestions')->assertOk()->assertSee('پوست خشک');
    expect(app(ApplyTagProposal::class)($proposal, $admin))->toBe(SeoProposalStatus::Applied);
});
