<?php

declare(strict_types=1);

use App\Modules\Catalog\Enums\ProductType;
use App\Modules\Catalog\Events\ProductsSearchFieldsChanged;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\Tag;
use App\Modules\Content\Models\Page;
use App\Modules\Media\Actions\AttachImage;
use App\Modules\Media\Models\Media;
use App\Modules\Seo\Enums\SeoEntityType;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Mcp\HutanaSeoServer;
use App\Modules\Seo\Mcp\Tools\SeoApplyProposals;
use App\Modules\Seo\Mcp\Tools\SeoRevertChange;
use App\Modules\Seo\Mcp\Tools\SeoStageMetadataUpdate;
use App\Modules\Seo\Models\SeoChange;
use App\Modules\Seo\Models\SeoProposal;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

/*
| Editing through the SEO MCP server (user decision, 2026-12-06): the agent stages a change, shows the user the before
| and after, and applies it with seo_apply_proposals only after the user's yes in chat. Content fields are cleaned
| like the admin forms clean them and checked against invented facts, copied text and bad internal links.
*/

function stage(string $type, int $id, array $updates): void
{
    HutanaSeoServer::tool(SeoStageMetadataUpdate::class, ['items' => [['entity_type' => $type, 'entity_id' => $id, 'updates' => $updates, 'rationale' => 'بهبود متن.']]])->assertOk();
}

function applyAll(array $extra = []): TestResponse|Laravel\Mcp\Server\Testing\TestResponse
{
    return HutanaSeoServer::tool(SeoApplyProposals::class, ['proposal_ids' => SeoProposal::query()->where(SeoProposal::COLUMN_STATUS, SeoProposalStatus::Pending)->pluck('id')->all(), ...$extra]);
}

beforeEach(fn () => Http::preventStrayRequests());

it('applies a staged change after the user confirms, logs it as confirmed in chat, and undoes it the same way', function (): void {
    $category = Category::factory()->create([Category::COLUMN_SLUG => 'hair-care', Category::COLUMN_NAME_FA => 'مراقبت مو']);

    stage('category', $category->getId(), ['seo_title' => 'خرید شامپو و محصولات مراقبت مو']);
    expect($category->fresh()->getSeoTitle())->toBeNull();

    applyAll()->assertOk()->assertSee('"status":"applied"');

    expect($category->fresh()->getSeoTitle())->toBe('خرید شامپو و محصولات مراقبت مو')
        ->and(SeoChange::query()->sole())
        ->getApprovedVia()->toBe(SeoChange::VIA_CHAT)
        ->getApprovedBy()->toBeNull();
    $this->get($category->url())->assertSee('<title>خرید شامپو و محصولات مراقبت مو | هوتانا</title>', false);

    // Applying again does nothing: the proposal is no longer pending.
    HutanaSeoServer::tool(SeoApplyProposals::class, ['proposal_ids' => [SeoProposal::query()->sole()->getId()]])->assertSee(['refused', 'not_pending']);

    HutanaSeoServer::tool(SeoRevertChange::class, ['change_id' => SeoChange::query()->sole()->getId()])->assertOk();
    expect($category->fresh()->getSeoTitle())->toBe('خرید شامپو و محصولات مراقبت مو');

    applyAll()->assertSee('"status":"applied"');
    expect($category->fresh()->getSeoTitle())->toBeNull();
});

it('marks a proposal stale instead of overwriting a value an admin changed meanwhile', function (): void {
    $category = Category::factory()->create();
    stage('category', $category->getId(), ['seo_title' => 'خرید شامپو و محصولات مراقبت مو']);
    $category->forceFill([Category::COLUMN_SEO_TITLE => 'عنوانی که ادمین نوشت'])->save();

    applyAll()->assertSee('"status":"stale"');

    expect($category->fresh()->getSeoTitle())->toBe('عنوانی که ادمین نوشت')
        ->and(SeoChange::query()->count())->toBe(0);
});

it('stages a second proposal for a field that already has one with a warning, and applying one turns the other stale', function (): void {
    $category = Category::factory()->create();
    stage('category', $category->getId(), ['seo_title' => 'خرید شامپو و محصولات مراقبت مو']);
    $first = SeoProposal::query()->sole();

    HutanaSeoServer::tool(SeoStageMetadataUpdate::class, ['items' => [['entity_type' => 'category', 'entity_id' => $category->getId(), 'updates' => ['seo_title' => 'شامپو و ماسک مو برای انواع مو'], 'rationale' => 'x']]])
        ->assertHasNoErrors()
        ->assertSee('pending_warning')
        ->assertSee("#{$first->getId()}");
    $second = SeoProposal::query()->whereKeyNot($first->getId())->sole();

    HutanaSeoServer::tool(SeoApplyProposals::class, ['proposal_ids' => [$second->getId()]])->assertSee('"status":"applied"');
    HutanaSeoServer::tool(SeoApplyProposals::class, ['proposal_ids' => [$first->getId()]])->assertSee('"status":"stale"');

    expect($category->fresh()->getSeoTitle())->toBe('شامپو و ماسک مو برای انواع مو');
});

it('needs a review note to apply health content', function (): void {
    $product = Product::factory()->active()->create([Product::COLUMN_PRODUCT_TYPE => ProductType::Supplement, Product::COLUMN_NAME_FA => 'کپسول امگا ۳']);
    stage('product', $product->getId(), ['seo_title' => 'خرید کپسول امگا ۳ روغن ماهی']);

    applyAll()->assertSee('review_note_required');
    applyAll(['review_note' => 'کاربر عبارت را بدون ادعای درمانی تأیید کرد.'])->assertSee('"status":"applied"');
});

it('cleans rich text like the admin editor and keeps only the editor\'s tags', function (): void {
    $category = Category::factory()->create();

    stage('category', $category->getId(), ['description' => '<h2>راهنمای خرید</h2><p onclick="x()">متن <strong>مهم</strong></p><script>alert(1)</script><img src="x" onerror="y()">']);

    $after = SeoProposal::query()->sole()->getAfter();
    expect($after)->toContain('<h2>راهنمای خرید</h2>', '<strong>مهم</strong>')
        ->not->toContain('script', 'onclick', 'onerror', '<img');

    $page = Page::factory()->create();
    stage('page', $page->getId(), ['body' => '<p>متن صفحه</p><iframe src="https://evil.example"></iframe>']);
    expect(SeoProposal::query()->where(SeoProposal::COLUMN_FIELD, 'body')->sole()->getAfter())->not->toContain('iframe');
});

it('refuses internal links that leave the site, are broken or lead to noindex pages', function (string $href): void {
    $category = Category::factory()->create();
    Category::factory()->create([Category::COLUMN_SLUG => 'empty']);

    HutanaSeoServer::tool(SeoStageMetadataUpdate::class, ['items' => [['entity_type' => 'category', 'entity_id' => $category->getId(), 'rationale' => 'پیوند', 'updates' => ['description' => '<p>ببینید: <a href="'.$href.'">شامپوها</a></p>']]]])
        ->assertHasErrors(['link_invalid']);
})->with(['https://evil.example/x', '//evil.example/x', '/no-such-page', '/categories/empty', '/cart']);

it('accepts an internal link to an indexable page', function (): void {
    $category = Category::factory()->create();

    stage('category', $category->getId(), ['description' => '<p>پرسش‌های رایج را در <a href="/faq">پرسش‌های متداول</a> بخوانید.</p>']);

    expect(SeoProposal::query()->sole()->getAfter())->toContain('href="/faq"');
});

it('refuses numbers the record does not state and text copied from another record', function (): void {
    $product = Product::factory()->active()->create([Product::COLUMN_SHORT_DESCRIPTION => 'کرم مرطوب‌کننده با اوره ۱۰ درصد', Product::COLUMN_DESCRIPTION => null]);

    HutanaSeoServer::tool(SeoStageMetadataUpdate::class, ['items' => [['entity_type' => 'product', 'entity_id' => $product->getId(), 'rationale' => 'x', 'updates' => ['description' => '<p>حاوی ۲۰ درصد اوره و SPF 50</p>']]]])
        ->assertHasErrors(['unverified_fact']);
    stage('product', $product->getId(), ['description' => '<p>کرم مرطوب‌کننده حاوی ۱۰ درصد اوره برای پوست‌های خشک.</p>']);

    $text = '<p>'.str_repeat('مکمل‌های این دسته از برندهای معتبر تهیه شده‌اند و مشخصات کامل هر محصول در صفحه آن آمده است. ', 3).'</p>';
    Category::factory()->create([Category::COLUMN_DESCRIPTION => $text]);
    $other = Category::factory()->create();

    HutanaSeoServer::tool(SeoStageMetadataUpdate::class, ['items' => [['entity_type' => 'category', 'entity_id' => $other->getId(), 'rationale' => 'x', 'updates' => ['description' => $text]]]])
        ->assertHasErrors(['duplicate_content']);
});

it('stages a health-claim word with a warning instead of refusing it, in text and names', function (array $updates): void {
    $category = Category::factory()->create();

    HutanaSeoServer::tool(SeoStageMetadataUpdate::class, ['items' => [['entity_type' => 'category', 'entity_id' => $category->getId(), 'rationale' => 'x', 'updates' => $updates]]])
        ->assertHasNoErrors()
        ->assertSee('claim_warning')
        ->assertSee('درمان');

    expect(SeoProposal::query()->sole()->getFlags())->toBe([SeoProposal::FLAG_YMYL_REVIEW, SeoProposal::FLAG_CLAIM_WORD]);
})->with([
    'description' => [['description' => '<p>این مکمل‌ها برای درمان ریزش مو هستند.</p>']],
    'name' => [['name_fa' => 'درمان پوست']],
]);

it('writes Persian alt text on an existing image', function (): void {
    Storage::fake(variantsDisk());
    $product = Product::factory()->active()->create();
    $media = app(AttachImage::class)($product, Product::IMAGE_GALLERY, testImage(1200, 1200));

    stage('media', $media->getKey(), ['image_alt' => 'کرم آبرسان صورت در تیوب سفید']);
    applyAll()->assertSee('"status":"applied"');

    expect(Media::query()->find($media->getKey())->getAltFa())->toBe('کرم آبرسان صورت در تیوب سفید');
});

it('renames a product and moves it to a new slug, the old address redirecting to the new one', function (): void {
    Event::fake([ProductsSearchFieldsChanged::class]);
    $product = Product::factory()->active()->create([
        Product::COLUMN_NAME_FA => 'کرم ضد لک قوی',
        Product::COLUMN_SLUG => 'strong-cream',
        Product::COLUMN_SHORT_DESCRIPTION => 'کرم ضد لک با روغن هسته آلبالو، بدون هیدروکینون.',
    ]);

    HutanaSeoServer::tool(SeoStageMetadataUpdate::class, ['items' => [['entity_type' => 'product', 'entity_id' => $product->getId(), 'rationale' => 'نام گویا.', 'updates' => [
        'name_fa' => 'كرم ضد لک بدون هیدروکینون روغن هسته آلبالو',
        'name_en' => 'Anti Pigmentation Cream With Cherry Kernel Oil',
        'slug' => 'anti-pigmentation-cream-cherry-kernel-oil',
    ]]]])->assertOk();
    expect($product->fresh()->getSlug())->toBe('strong-cream');

    applyAll()->assertOk()->assertSee(['"status":"applied"', '"new_url":"'.route('products.show', 'anti-pigmentation-cream-cherry-kernel-oil')], false);

    $product->refresh();
    expect($product->getNameFa())->toBe('کرم ضد لک بدون هیدروکینون روغن هسته آلبالو')
        ->and($product->getNameEn())->toBe('Anti Pigmentation Cream With Cherry Kernel Oil')
        ->and($product->getSlug())->toBe('anti-pigmentation-cream-cherry-kernel-oil')
        ->and(SeoChange::query()->count())->toBe(3);
    $this->get('/products/strong-cream')->assertRedirect(route('products.show', 'anti-pigmentation-cream-cherry-kernel-oil'))->assertStatus(301);
    $this->get(route('products.show', $product->getSlug()))->assertSee('<h1', false)->assertSee('کرم ضد لک بدون هیدروکینون روغن هسته آلبالو');
    Event::assertDispatched(ProductsSearchFieldsChanged::class);
});

it('refuses names and slugs that are malformed, taken, cleared or claim a cure', function (string $type, array $updates, string $code): void {
    Category::factory()->create([Category::COLUMN_SLUG => 'hair-care', Category::COLUMN_NAME_FA => 'مراقبت مو']);
    $category = Category::factory()->create([Category::COLUMN_SLUG => 'skin-care', Category::COLUMN_NAME_FA => 'مراقبت پوست']);
    $id = $type === 'page' ? Page::factory()->create()->getId() : $category->getId();

    HutanaSeoServer::tool(SeoStageMetadataUpdate::class, stageItem($type, $id, $updates))->assertHasErrors([$code]);

    expect(SeoProposal::query()->count())->toBe(0);
})->with([
    'Persian slug' => ['category', ['slug' => 'مراقبت-پوست'], 'validation_failed'],
    'capitals in the slug' => ['category', ['slug' => 'Skin-Care'], 'validation_failed'],
    'double hyphen' => ['category', ['slug' => 'skin--care'], 'validation_failed'],
    'slug taken' => ['category', ['slug' => 'hair-care'], 'duplicate_value'],
    'name taken' => ['category', ['name_fa' => 'مراقبت مو'], 'duplicate_value'],
    'cleared name' => ['category', ['name_fa' => ''], 'validation_failed'],
    'cleared slug' => ['category', ['slug' => ''], 'validation_failed'],
    'Persian in the English name' => ['category', ['name_en' => 'Skin مراقبت'], 'validation_failed'],
    'Latin-only Persian name' => ['category', ['name_fa' => 'Skin Care'], 'validation_failed'],
    'name too long' => ['category', ['name_fa' => str_repeat('مراقبت پوست ', 10)], 'length_out_of_range'],
    'a page slug' => ['page', ['slug' => 'new-page'], 'field_not_allowed'],
]);

it('refuses a number in a new name that the record does not state', function (): void {
    $product = Product::factory()->active()->create([Product::COLUMN_NAME_FA => 'کرم ضد آفتاب', Product::COLUMN_NAME_EN => null, Product::COLUMN_SHORT_DESCRIPTION => null, Product::COLUMN_DESCRIPTION => null]);

    HutanaSeoServer::tool(SeoStageMetadataUpdate::class, stageItem('product', $product->getId(), ['name_fa' => 'کرم ضد آفتاب SPF50']))->assertHasErrors(['unverified_fact']);
});

it('renames a static page without touching its slug', function (): void {
    $page = Page::factory()->create();
    $slug = $page->getSlug();

    stage('page', $page->getId(), ['title' => 'شیوه‌های ارسال سفارش']);
    applyAll()->assertSee('"status":"applied"');

    expect($page->fresh())->getTitle()->toBe('شیوه‌های ارسال سفارش')->getSlug()->toBe($slug);
}); /**
 * One staged update of a record's SEO fields, as the agent sends it.
 *
 * @param  array<string, string|null>  $updates
 * @return array<string, mixed>
 */
function stageItem(string $type, int $id, array $updates): array
{
    return ['items' => [['entity_type' => $type, 'entity_id' => $id, 'updates' => $updates, 'rationale' => 'عنوان سئو خالی است.']]];
}

it('stages a tag\'s SEO title but never renames or re-slugs a tag', function (): void {
    $tag = Tag::factory()->create();

    HutanaSeoServer::tool(SeoStageMetadataUpdate::class, stageItem('tag', $tag->getId(), ['seo_title' => 'محصولات مناسب پوست خشک']))->assertOk();
    HutanaSeoServer::tool(SeoStageMetadataUpdate::class, stageItem('tag', $tag->getId(), ['name' => 'پوست خشک و حساس']))->assertHasErrors(['field_not_allowed']);
    HutanaSeoServer::tool(SeoStageMetadataUpdate::class, stageItem('tag', $tag->getId(), ['slug' => 'dry-sensitive-skin']))->assertHasErrors(['field_not_allowed']);

    expect(SeoProposal::query()->count())->toBe(1);
});

it('offers every writable record type in the stage tool\'s schema, so clients can stage a tag\'s SEO fields', function (): void {
    $writable = array_values(array_map(
        fn (SeoEntityType $type): string => $type->value,
        array_filter(SeoEntityType::cases(), fn (SeoEntityType $type): bool => $type->isWritable()),
    ));

    expect(app(SeoStageMetadataUpdate::class)->toArray()['inputSchema']['properties']['items']['items']['properties']['entity_type']['enum'])
        ->toEqualCanonicalizing($writable);
});
