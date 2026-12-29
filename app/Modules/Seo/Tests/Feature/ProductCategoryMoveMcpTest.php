<?php

declare(strict_types=1);

use App\Modules\Catalog\Events\ProductsSearchFieldsChanged;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\Subcategory;
use App\Modules\Identity\Database\Seeders\RolesSeeder;
use App\Modules\Identity\Enums\AdminRole;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Actions\ApplyProductCategoryMove;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Filament\Resources\MarketingSuggestions\Pages\ManageMarketingSuggestions;
use App\Modules\Seo\Mcp\HutanaSeoServer;
use App\Modules\Seo\Mcp\Tools\CatalogApplyCategoryMoves;
use App\Modules\Seo\Mcp\Tools\CatalogListCategoryMoves;
use App\Modules\Seo\Mcp\Tools\CatalogStageCategoryMoves;
use App\Modules\Seo\Models\MarketingSuggestion;
use App\Modules\Seo\Models\ProductCategoryMove;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;

use function Pest\Livewire\livewire;

/*
| Product category moves through the SEO MCP server (owner, 2026-12-12): the agent stages products to move to another
| main subcategory so one page owns a query, shows the user the plan, and applies it with catalog_apply_category_moves
| only after the user's yes in chat (or an admin approves it in «جابه‌جایی محصول‌ها»).
*/

beforeEach(fn () => Http::preventStrayRequests());

it('stages a move without changing the site and refuses products already there or already pending', function (): void {
    $sunscreens = Subcategory::factory()->create();
    $product = Product::factory()->active()->withVariants()->create();
    $already = Product::factory()->active()->withVariants()->create([Product::COLUMN_PRIMARY_SUBCATEGORY_ID => $sunscreens->getId(), Product::COLUMN_PRIMARY_CATEGORY_ID => $sunscreens->getCategoryId()]);
    $suggestion = MarketingSuggestion::factory()->create();
    $before = $product->getPrimarySubcategoryId();

    HutanaSeoServer::tool(CatalogStageCategoryMoves::class, ['items' => [['to_subcategory_id' => $sunscreens->getId(), 'product_ids' => [$already->getId()], 'rationale' => 'یک صفحه']]])
        ->assertHasErrors(['validation_failed']);
    HutanaSeoServer::tool(CatalogStageCategoryMoves::class, ['items' => [['to_subcategory_id' => $sunscreens->getId() + 100, 'product_ids' => [$product->getId()], 'rationale' => 'یک صفحه']]])
        ->assertHasErrors(['not_found']);

    HutanaSeoServer::tool(CatalogStageCategoryMoves::class, ['items' => [['to_subcategory_id' => $sunscreens->getId(), 'product_ids' => [$product->getId()], 'rationale' => 'همهٔ ضد آفتاب‌ها در یک صفحه', 'suggestion_id' => $suggestion->getId()]]])
        ->assertOk()->assertSee(['"status":"pending"', '"suggestion_id":'.$suggestion->getId(), $sunscreens->url()]);
    HutanaSeoServer::tool(CatalogStageCategoryMoves::class, ['items' => [['to_subcategory_id' => $sunscreens->getId(), 'product_ids' => [$product->getId()], 'rationale' => 'دوباره']]])
        ->assertHasErrors(['validation_failed']);

    expect($product->fresh()->getPrimarySubcategoryId())->toBe($before)
        ->and(ProductCategoryMove::query()->sole()->getBeforeSubcategoryIds())->toBe([$product->getId() => $before]);
});

it('moves the products only when the user confirmed, with the new category, and rebuilds their search documents', function (): void {
    Event::fake([ProductsSearchFieldsChanged::class]);
    $move = ProductCategoryMove::factory()->create();
    $product = Product::query()->findOrFail($move->getProductIds()[0]);
    $to = Subcategory::query()->findOrFail($move->getToSubcategoryId());
    $product->subcategories()->attach($to->getId());

    HutanaSeoServer::tool(CatalogApplyCategoryMoves::class, ['move_ids' => [$move->getId()]])->assertOk()->assertSee(['"status":"applied"', $to->url()]);
    HutanaSeoServer::tool(CatalogApplyCategoryMoves::class, ['move_ids' => [$move->getId()]])->assertOk()->assertSee('"reason":"not_pending"');

    $product->refresh();
    expect($product->getPrimarySubcategoryId())->toBe($to->getId())
        ->and($product->getPrimaryCategoryId())->toBe($to->getCategoryId())
        ->and($product->subcategories()->count())->toBe(0)
        ->and($move->fresh()->getStatus())->toBe(SeoProposalStatus::Applied);
    Event::assertDispatched(ProductsSearchFieldsChanged::class);
    HutanaSeoServer::tool(CatalogListCategoryMoves::class, ['status' => 'applied'])->assertOk()->assertSee('"move_id":'.$move->getId());
});

it('turns stale and changes nothing when a product moved since the move was staged', function (): void {
    $move = ProductCategoryMove::factory()->create();
    $product = Product::query()->findOrFail($move->getProductIds()[0]);
    $elsewhere = Subcategory::factory()->create();
    $product->setPrimarySubcategoryId($elsewhere->getId())->save();

    HutanaSeoServer::tool(CatalogApplyCategoryMoves::class, ['move_ids' => [$move->getId()]])->assertOk()->assertSee('"status":"stale"');

    expect($product->fresh()->getPrimarySubcategoryId())->toBe($elsewhere->getId());
});

it('lets only admins with Approve:ProductCategoryMove apply a move on «پیشنهادها» in the panel', function (): void {
    Filament::setCurrentPanel('admin');
    $this->seed(RolesSeeder::class);
    $move = ProductCategoryMove::factory()->create();

    $editor = AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::ContentEditor)->create();
    expect(fn () => app(ApplyProductCategoryMove::class)($move, $editor))->toThrow(SeoProposalRefused::class);

    $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::SuperAdmin)->create(), 'admin');
    $row = MarketingSuggestion::query()->findOrFail($move->getId());
    livewire(ManageMarketingSuggestions::class)
        ->assertCanSeeTableRecords([$row])
        ->callTableAction('apply', $row)
        ->assertHasNoTableActionErrors();

    expect($move->fresh()->getStatus())->toBe(SeoProposalStatus::Applied);
});
