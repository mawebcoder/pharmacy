<?php

declare(strict_types=1);

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Models\Subcategory;
use App\Modules\Catalog\Models\Tag;
use App\Modules\Content\Actions\SavePage;
use App\Modules\Content\Data\PageData;
use App\Modules\Content\Database\Seeders\DraftPagesSeeder;
use App\Modules\Content\Database\Seeders\MenusSeeder;
use App\Modules\Content\Enums\LinkType;
use App\Modules\Content\Enums\MenuLocation;
use App\Modules\Content\Enums\PageHubType;
use App\Modules\Content\Enums\PageType;
use App\Modules\Content\Filament\Resources\Pages\Pages\CreatePage;
use App\Modules\Content\Models\Menu;
use App\Modules\Content\Models\MenuItem;
use App\Modules\Content\Models\Page;
use App\Modules\Content\Queries\MenuLinks;
use App\Modules\Content\Support\ArticleBody;
use App\Modules\Identity\Database\Seeders\RolesSeeder;
use App\Modules\Identity\Enums\AdminRole;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Queries\SitemapUrls;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;

use function Pest\Livewire\livewire;

/*
| Guides (owner, 2026-12-15): static pages of type article, with their dates, reading time, reviewer, hub and featured
| products, Article structured data, the «مجلهٔ سلامت» list at /mag (once /guides) and a «مجلهٔ سلامت» line on their
| hub's page.
*/

/**
 * @return list<array<string, mixed>>
 */
function guideJsonLd(TestResponse $response): array
{
    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', (string) $response->getContent(), $matches);

    return array_map(fn (string $json): array => json_decode($json, true, flags: JSON_THROW_ON_ERROR), $matches[1]);
}

function guideProduct(string $name, bool $sellable = true): Product
{
    $product = Product::factory()->active()->create([Product::COLUMN_NAME_FA => $name]);

    if ($sellable) {
        ProductVariant::factory()->for($product)->create([ProductVariant::COLUMN_PRICE => 1_000_000, ProductVariant::COLUMN_OFFICIAL_PRICE => null]);
    }

    return $product;
}

/**
 * @param  array<string, mixed>  $fields
 */
function saveGuide(array $fields): Page
{
    return app(SavePage::class)(PageData::fromArray([
        Page::COLUMN_TITLE => 'راهنمای انتخاب ضدآفتاب',
        Page::COLUMN_SLUG => 'sunscreen-guide',
        Page::COLUMN_TYPE => PageType::Article->value,
        Page::COLUMN_BODY => '<p>ضدآفتاب را بر اساس نوع پوست انتخاب کنید.</p>',
        Page::COLUMN_IS_ACTIVE => true,
        ...$fields,
    ]));
}

describe('saving', function (): void {
    it('dates an article when it is first published and keeps that date afterwards', function (): void {
        Carbon::setTestNow('2026-12-15 10:00:00');
        $draft = saveGuide([Page::COLUMN_IS_ACTIVE => false]);
        expect($draft->getPublishedAt())->toBeNull();

        $published = app(SavePage::class)(PageData::fromArray([...$draft->only([Page::COLUMN_TITLE, Page::COLUMN_SLUG, Page::COLUMN_BODY]), Page::COLUMN_TYPE => 'article', Page::COLUMN_IS_ACTIVE => true]), $draft);
        Carbon::setTestNow('2026-12-20 10:00:00');
        $edited = app(SavePage::class)(PageData::fromArray([...$published->only([Page::COLUMN_TITLE, Page::COLUMN_SLUG, Page::COLUMN_BODY]), Page::COLUMN_TYPE => 'article', Page::COLUMN_IS_ACTIVE => true]), $published);

        expect($edited->getPublishedAt()?->toDateTimeString())->toBe('2026-12-15 10:00:00');
    });

    it('keeps the featured products in the admin order', function (): void {
        [$first, $second] = [guideProduct('کرم الف'), guideProduct('کرم ب')];

        $page = saveGuide(['products' => [$second->getId(), $first->getId()]]);

        expect($page->getProductIds())->toBe([$second->getId(), $first->getId()]);
    });

    it('drops the article fields from a plain page', function (): void {
        $page = saveGuide([
            Page::COLUMN_TYPE => PageType::Page->value,
            Page::COLUMN_REVIEWER => 'دکتر نمونه',
            Page::COLUMN_READING_MINUTES => 5,
            Page::COLUMN_HUB_TYPE => PageHubType::Tag->value,
            Page::COLUMN_HUB_ID => Tag::factory()->create()->getId(),
            'products' => [guideProduct('کرم الف')->getId()],
        ]);

        expect($page->getType())->toBe(PageType::Page)
            ->and($page->getPublishedAt())->toBeNull()
            ->and($page->getReviewer())->toBeNull()
            ->and($page->getReadingMinutes())->toBeNull()
            ->and($page->getHubType())->toBeNull()
            ->and($page->getProductIds())->toBe([]);
    });
});

describe('the reading time', function (): void {
    it('is estimated from the text at 200 words a minute, ignoring tags and [[products]], and is never under a minute', function (): void {
        $words = static fn (int $count): string => '<p>'.implode(' ', array_fill(0, $count, 'می‌خواهم')).'</p>';

        expect(ArticleBody::readingMinutes(''))->toBe(1)
            ->and(ArticleBody::readingMinutes($words(200)))->toBe(1)
            ->and(ArticleBody::readingMinutes($words(201).'<p>[[products]]</p>'))->toBe(2)
            ->and(ArticleBody::readingMinutes('<h2>عنوان</h2>'.$words(999)))->toBe(5);
    });

    it('uses the minutes the admin set over the estimate', function (): void {
        expect(saveGuide([Page::COLUMN_READING_MINUTES => '7'])->readingMinutes())->toBe(7)
            ->and(saveGuide([Page::COLUMN_SLUG => 'other-guide', Page::COLUMN_READING_MINUTES => ''])->readingMinutes())->toBe(1);
    });
});

describe('the article page', function (): void {
    it('shows its dates, reviewer, products for sale in order and its hub', function (): void {
        $category = Category::factory()->create([Category::COLUMN_NAME_FA => 'ضدآفتاب', Category::COLUMN_SLUG => 'sunscreen']);
        [$first, $second, $unsellable] = [guideProduct('ضدآفتاب فلوئیدی'), guideProduct('ضدآفتاب کرمی'), guideProduct('ضدآفتاب ناموجود', sellable: false)];
        saveGuide([
            Page::COLUMN_PUBLISHED_AT => '2026-12-01 08:00:00',
            Page::COLUMN_REVIEWER => 'دکتر سارا احمدی، داروساز',
            Page::COLUMN_HUB_TYPE => PageHubType::Category->value,
            Page::COLUMN_HUB_ID => $category->getId(),
            'products' => [$second->getId(), $unsellable->getId(), $first->getId()],
        ]);

        $this->get('/pages/sunscreen-guide')
            ->assertOk()
            ->assertSeeInOrder(['مجلهٔ سلامت', 'راهنمای انتخاب ضدآفتاب', 'انتشار:', 'به‌روزرسانی:', 'زمان مطالعه: ۱ دقیقه', 'بازبینی‌شده توسط دکتر سارا احمدی، داروساز'])
            ->assertSeeInOrder(['ضدآفتاب را بر اساس نوع پوست', 'محصولات این راهنما', 'ضدآفتاب کرمی', 'ضدآفتاب فلوئیدی', 'خرید ضدآفتاب در هوتانا'])
            ->assertDontSee('ضدآفتاب ناموجود')
            ->assertSee('href="'.$category->url().'"', false);
    });

    it('puts the products where the text says [[products]] and never shows the placeholder', function (): void {
        saveGuide([
            Page::COLUMN_BODY => '<p>مقدمه راهنما</p><p>[[products]]</p><p>جمع‌بندی راهنما</p>',
            'products' => [guideProduct('ضدآفتاب کرمی')->getId()],
        ]);

        $this->get('/pages/sunscreen-guide')
            ->assertOk()
            ->assertSeeInOrder(['مقدمه راهنما', 'ضدآفتاب کرمی', 'جمع‌بندی راهنما'])
            ->assertDontSee('[[products]]');
    });

    it('carries Article structured data with its dates, the store as author and publisher, and its reviewer', function (): void {
        Carbon::setTestNow('2026-12-10 09:30:00');
        $page = saveGuide([Page::COLUMN_PUBLISHED_AT => '2026-12-01 08:00:00', Page::COLUMN_REVIEWER => 'دکتر سارا احمدی', Page::COLUMN_READING_MINUTES => 6, Page::COLUMN_SEO_DESCRIPTION => 'انتخاب ضدآفتاب مناسب هر پوست.']);

        $blocks = collect(guideJsonLd($this->get('/pages/sunscreen-guide')->assertOk()))->keyBy('@type');

        expect($blocks['Article'])->toMatchArray([
            'headline' => 'راهنمای انتخاب ضدآفتاب',
            'description' => 'انتخاب ضدآفتاب مناسب هر پوست.',
            'url' => $page->url(),
            'datePublished' => '2026-12-01T08:00:00+00:00',
            'dateModified' => '2026-12-10T09:30:00+00:00',
            'timeRequired' => 'PT6M',
        ])
            ->and($blocks['Article']['author'])->toMatchArray(['@type' => 'Organization', 'name' => config('app.display_name')])
            ->and($blocks['Article']['publisher']['logo']['url'])->toBe(url('/icon-512.png'))
            ->and($blocks['Article']['mainEntityOfPage']['reviewedBy'])->toBe(['@type' => 'Person', 'name' => 'دکتر سارا احمدی'])
            ->and(collect($blocks['BreadcrumbList']['itemListElement'])->pluck('name')->all())->toBe([config('app.display_name'), 'مجلهٔ سلامت', 'راهنمای انتخاب ضدآفتاب']);
    });

    it('opens with a table of contents linking to each H2 and H3, also after [[products]]', function (): void {
        saveGuide([
            Page::COLUMN_BODY => '<p>مقدمه</p><h2>ضدآفتاب چیست؟</h2><p>الف</p><h3>SPF یعنی چه</h3><p>[[products]]</p><h2>ضدآفتاب چیست؟</h2><p>ب</p>',
            'products' => [guideProduct('ضدآفتاب کرمی')->getId()],
        ]);

        $this->get('/pages/sunscreen-guide')
            ->assertOk()
            ->assertSeeInOrder(['فهرست مطالب', 'href="#ضدآفتاب-چیست"', 'href="#SPF-یعنی-چه"', 'href="#ضدآفتاب-چیست-2"', 'مقدمه'], false)
            ->assertSee('<h2 id="ضدآفتاب-چیست">', false)
            ->assertSee('<h3 id="SPF-یعنی-چه">', false)
            ->assertSee('<h2 id="ضدآفتاب-چیست-2">', false);
    });

    it('shows no table of contents for an article with fewer than two H2 sections', function (): void {
        saveGuide([Page::COLUMN_BODY => '<p>مقدمه</p><h2>ضدآفتاب چیست؟</h2><p>الف</p>']);

        $this->get('/pages/sunscreen-guide')->assertOk()->assertDontSee('فهرست مطالب');
    });

    it('names the store as reviewer when the reviewer line names it', function (): void {
        saveGuide([Page::COLUMN_REVIEWER => 'داروساز مسئول '.config('app.display_name')]);

        $article = collect(guideJsonLd($this->get('/pages/sunscreen-guide')))->firstWhere('@type', 'Article');

        expect($article['mainEntityOfPage']['reviewedBy']['@type'])->toBe('Organization');
    });

    it('leaves a plain page as it was: no dates, reviewer, products, guides trail or Article data', function (): void {
        Page::factory()->create([
            Page::COLUMN_TITLE => 'شیوه ارسال',
            Page::COLUMN_SLUG => 'shipping-ways',
            Page::COLUMN_BODY => '<p>دو تا سه روز کاری.</p><p>[[products]]</p>',
        ]);

        $response = $this->get('/pages/shipping-ways')->assertOk()
            ->assertSee('دو تا سه روز کاری.')
            ->assertDontSee('[[products]]')
            ->assertDontSee('به‌روزرسانی:')
            ->assertDontSee('زمان مطالعه')
            ->assertDontSee(route('guides.index'), false);

        expect(collect(guideJsonLd($response))->pluck('@type')->all())->toBe(['BreadcrumbList']);
    });
});

describe('the guides list', function (): void {
    it('lists published articles only, newest first, with structured data, and is indexable', function (): void {
        Page::factory()->article()->create([Page::COLUMN_TITLE => 'راهنمای قدیمی', Page::COLUMN_PUBLISHED_AT => now()->subMonth()]);
        Page::factory()->article()->create([Page::COLUMN_TITLE => 'راهنمای تازه', Page::COLUMN_PUBLISHED_AT => now()->subDay(), Page::COLUMN_READING_MINUTES => 4]);
        Page::factory()->article()->inactive()->create([Page::COLUMN_TITLE => 'راهنمای پیش‌نویس']);
        Page::factory()->create([Page::COLUMN_TITLE => 'درباره ما']);

        $response = $this->get('/mag')->assertOk()
            ->assertSeeInOrder(['مجلهٔ سلامت هوتانا', 'راهنمای تازه', '۴ دقیقه مطالعه', 'راهنمای قدیمی', '۱ دقیقه مطالعه'])
            ->assertDontSee('راهنمای پیش‌نویس')
            ->assertDontSee('درباره ما')
            ->assertDontSee('noindex');
        $list = collect(guideJsonLd($response))->firstWhere('@type', 'CollectionPage');

        expect(collect($list['mainEntity']['itemListElement'])->pluck('name')->all())->toBe(['راهنمای تازه', 'راهنمای قدیمی']);
    });

    it('stays out of search results and the sitemap while there is no guide', function (): void {
        $pagesInSitemap = fn (): array => array_column(app(SitemapUrls::class)->section('pages'), 'loc');
        $this->get('/mag')->assertOk()->assertSee('noindex', false);
        expect($pagesInSitemap())->not->toContain(route('guides.index'));

        Page::factory()->article()->create();

        expect($pagesInSitemap())->toContain(route('guides.index'));
    });

    it('is linked from the first footer column once a guide is published', function (): void {
        $this->seed(DraftPagesSeeder::class);
        $this->seed(MenusSeeder::class);
        $labels = fn (): array => array_column(app(MenuLinks::class)->for(MenuLocation::Footer1)['links'], 'label');

        expect($labels())->not->toContain('مجلهٔ سلامت');

        Page::factory()->article()->create();

        expect($labels())->toContain('مجلهٔ سلامت');
    });

    it('joins a footer column built before it once', function (): void {
        $menu = (new Menu)->setLocation(MenuLocation::Footer1)->setTitle('راهنمای خرید');
        $menu->save();

        $this->seed(MenusSeeder::class);
        $this->seed(MenusSeeder::class);

        expect($menu->items()->where(MenuItem::COLUMN_LINK_TYPE, LinkType::Guides)->count())->toBe(1);
    });

    it('sends the old /guides address to /mag for good', function (): void {
        $this->get('/guides')->assertStatus(301)->assertRedirect('/mag');
    });

    it('renames the old «راهنماها» footer item, and leaves a title the admin chose', function (string $title, string $expected): void {
        $menu = (new Menu)->setLocation(MenuLocation::Footer1)->setTitle('راهنمای خرید');
        $menu->save();
        $item = (new MenuItem)->setMenuId($menu->getId())->setTitle($title)->setLinkType(LinkType::Guides)->setSort(1)->setIsActive(false);
        $item->save();

        $this->seed(MenusSeeder::class);

        expect($item->refresh()->getTitle())->toBe($expected)
            ->and($item->isActive())->toBeFalse();
    })->with([
        'old title' => ['راهنماها', 'مجلهٔ سلامت'],
        'admin title' => ['مقاله‌ها', 'مقاله‌ها'],
    ]);
});

describe('the hub page', function (): void {
    it('links the published guides that name it as their hub', function (string $hubType): void {
        $category = Category::factory()->create([Category::COLUMN_SLUG => 'hair']);
        $subcategory = Subcategory::factory()->of($category)->create([Subcategory::COLUMN_SLUG => 'shampoo']);
        $tag = Tag::factory()->create([Tag::COLUMN_SLUG => 'dandruff']);
        [$hub, $url] = match ($hubType) {
            'category' => [$category, '/categories/hair'],
            'subcategory' => [$subcategory, '/categories/hair/shampoo'],
            'tag' => [$tag, '/t/dandruff'],
        };
        $guide = Page::factory()->article()->create([Page::COLUMN_TITLE => 'راهنمای انتخاب شامپو', Page::COLUMN_HUB_TYPE => $hubType, Page::COLUMN_HUB_ID => $hub->getKey()]);
        Page::factory()->article()->inactive()->create([Page::COLUMN_TITLE => 'راهنمای پیش‌نویس', Page::COLUMN_HUB_TYPE => $hubType, Page::COLUMN_HUB_ID => $hub->getKey()]);
        Page::factory()->article()->create([Page::COLUMN_TITLE => 'راهنمای هاب دیگر', Page::COLUMN_HUB_TYPE => $hubType, Page::COLUMN_HUB_ID => $hub->getKey() + 1000]);

        $this->get($url)->assertOk()
            ->assertSee('مجلهٔ سلامت:')
            ->assertSee('href="'.$guide->url().'"', false)
            ->assertDontSee('راهنمای پیش‌نویس')
            ->assertDontSee('راهنمای هاب دیگر');
    })->with(['category', 'subcategory', 'tag']);

    it('shows no guides line when no guide leads to it', function (): void {
        Tag::factory()->create([Tag::COLUMN_SLUG => 'dandruff']);

        $this->get('/t/dandruff')->assertOk()->assertDontSee('مجلهٔ سلامت:');
    });
});

describe('the admin', function (): void {
    it('creates an article with its reviewer, hub and products', function (): void {
        Filament::setCurrentPanel('admin');
        $this->seed(RolesSeeder::class);
        $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::ContentEditor)->create(), 'admin');
        $tag = Tag::factory()->create();
        $product = guideProduct('شامپو ضدشوره');

        livewire(CreatePage::class)
            ->fillForm([Page::COLUMN_TITLE => 'راهنمای شامپو', Page::COLUMN_SLUG => 'shampoo-guide', Page::COLUMN_TYPE => PageType::Article->value])
            ->fillForm([
                Page::COLUMN_REVIEWER => 'دکتر نمونه، داروساز',
                Page::COLUMN_READING_MINUTES => 8,
                Page::COLUMN_HUB_TYPE => PageHubType::Tag->value,
            ])
            ->fillForm([Page::COLUMN_HUB_ID => $tag->getId(), 'products' => [$product->getId()]])
            ->call('create')
            ->assertHasNoFormErrors();

        $page = Page::query()->where(Page::COLUMN_SLUG, 'shampoo-guide')->sole();

        expect($page->isArticle())->toBeTrue()
            ->and($page->getReviewer())->toBe('دکتر نمونه، داروساز')
            ->and($page->getReadingMinutes())->toBe(8)
            ->and($page->getHubType())->toBe(PageHubType::Tag)
            ->and($page->getHubId())->toBe($tag->getId())
            ->and($page->getProductIds())->toBe([$product->getId()]);
    });

    it('keeps the article fields off a plain page form', function (): void {
        Filament::setCurrentPanel('admin');
        $this->seed(RolesSeeder::class);
        $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::ContentEditor)->create(), 'admin');

        livewire(CreatePage::class)
            ->assertSchemaStateSet([Page::COLUMN_TYPE => PageType::Page->value])
            ->assertFormFieldHidden(Page::COLUMN_REVIEWER)
            ->assertFormFieldHidden(Page::COLUMN_READING_MINUTES)
            ->assertFormFieldHidden('products');
    });
});
