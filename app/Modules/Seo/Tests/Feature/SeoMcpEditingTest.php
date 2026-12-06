<?php

declare(strict_types=1);

use App\Modules\Catalog\Enums\ProductType;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Content\Models\Page;
use App\Modules\Media\Actions\AttachImage;
use App\Modules\Media\Models\Media;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Mcp\HutanaSeoServer;
use App\Modules\Seo\Mcp\Tools\SeoApplyProposals;
use App\Modules\Seo\Mcp\Tools\SeoRevertChange;
use App\Modules\Seo\Mcp\Tools\SeoStageMetadataUpdate;
use App\Modules\Seo\Models\SeoChange;
use App\Modules\Seo\Models\SeoProposal;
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

it('refuses health claims in every editable field', function (): void {
    $category = Category::factory()->create();

    HutanaSeoServer::tool(SeoStageMetadataUpdate::class, ['items' => [['entity_type' => 'category', 'entity_id' => $category->getId(), 'rationale' => 'x', 'updates' => ['description' => '<p>این مکمل‌ها برای درمان ریزش مو هستند.</p>']]]])
        ->assertHasErrors(['ymyl_claim']);
});

it('writes Persian alt text on an existing image', function (): void {
    Storage::fake(variantsDisk());
    $product = Product::factory()->active()->create();
    $media = app(AttachImage::class)($product, Product::IMAGE_GALLERY, testImage(1200, 1200));

    stage('media', $media->getKey(), ['image_alt' => 'کرم آبرسان صورت در تیوب سفید']);
    applyAll()->assertSee('"status":"applied"');

    expect(Media::query()->find($media->getKey())->getAltFa())->toBe('کرم آبرسان صورت در تیوب سفید');
});
