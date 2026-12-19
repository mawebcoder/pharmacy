<?php

declare(strict_types=1);

use App\Modules\Catalog\Actions\DeleteTag;
use App\Modules\Catalog\Actions\SaveTag;
use App\Modules\Catalog\Data\TagData;
use App\Modules\Catalog\Enums\TagType;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Models\Tag;
use Illuminate\Support\Str;

it('builds the tag slug from the English name, else the Persian name', function (): void {
    $iron = app(SaveTag::class)(TagData::fromArray([Tag::COLUMN_NAME_FA => 'آهن', Tag::COLUMN_NAME_EN => 'Iron', Tag::COLUMN_TYPE => 'nutrient']));
    $insomnia = app(SaveTag::class)(TagData::fromArray([Tag::COLUMN_NAME_FA => 'بی‌خوابی', Tag::COLUMN_TYPE => 'need']));

    expect($iron->getSlug())->toBe('iron')
        ->and($insomnia->getSlug())->toBe('بی-خوابی');
});

it('removes a deleted tag from its products and keeps its slug reserved', function (): void {
    $tag = Tag::factory()->create([Tag::COLUMN_SLUG => 'iron']);
    $product = Product::factory()->create();
    $product->tags()->attach($tag);

    app(DeleteTag::class)($tag);
    $again = app(SaveTag::class)(TagData::fromArray([Tag::COLUMN_NAME_FA => 'آهن', Tag::COLUMN_NAME_EN => 'Iron', Tag::COLUMN_TYPE => 'nutrient']));

    expect($product->tags()->count())->toBe(0)
        ->and($again->getSlug())->toBe('iron-2');
});

it('shows the featured tags on the home page in their order, linking to /t/{slug}', function (): void {
    Tag::factory()->featured(2)->create([Tag::COLUMN_NAME_FA => 'ویتامین D', Tag::COLUMN_SLUG => 'vitamin-d']);
    Tag::factory()->featured(1)->create([Tag::COLUMN_NAME_FA => 'آهن', Tag::COLUMN_SLUG => 'iron']);
    Tag::factory()->create([Tag::COLUMN_NAME_FA => 'برچسب عادی']);

    $this->get(route('home'))
        ->assertOk()
        ->assertSeeInOrder(['آهن', 'ویتامین D'])
        ->assertSee('href="'.route('tags.show', 'iron').'"', escape: false)
        ->assertDontSee('برچسب عادی');
});

it('ends the tag page with the other featured tags as links, not its own', function (): void {
    Tag::factory()->featured()->create([Tag::COLUMN_NAME_FA => 'آهن', Tag::COLUMN_SLUG => 'iron']);
    Tag::factory()->featured()->create([Tag::COLUMN_NAME_FA => 'پوست خشک', Tag::COLUMN_SLUG => 'dry-skin']);

    $page = $this->get('/t/iron')
        ->assertOk()
        ->assertSee('<title>آهن', escape: false)
        ->assertSee('href="'.route('tags.show', 'dry-skin').'"', escape: false)
        ->getContent();
    $otherTags = Str::between($page, 'نیازهای دیگر:', '</nav>');

    expect($otherTags)->toContain('پوست خشک')->not->toContain('آهن');
});

it('does not show deleted or unknown tags', function (Closure $makeTag): void {
    $makeTag();

    $this->get('/t/iron')->assertNotFound();
})->with([
    'deleted' => [fn () => Tag::factory()->create([Tag::COLUMN_SLUG => 'iron'])->delete()],
    'unknown' => [fn (): null => null],
]);

it('shows a product\'s tags at the bottom of its page in their order, each linking to its tag page', function (): void {
    $product = Product::factory()->active()->create();
    ProductVariant::factory()->for($product)->create();
    $product->tags()->attach([
        Tag::factory()->create([Tag::COLUMN_NAME_FA => 'نیاسینامید', Tag::COLUMN_SLUG => 'niacinamide', Tag::COLUMN_SORT => 2])->getId(),
        Tag::factory()->create([Tag::COLUMN_NAME_FA => 'پوست چرب', Tag::COLUMN_SLUG => 'oily-skin', Tag::COLUMN_SORT => 1])->getId(),
    ]);

    $this->get(route('products.show', $product->getSlug()))
        ->assertOk()
        ->assertSeeInOrder(['نیاز و ترکیب:', 'پوست چرب', 'نیاسینامید'])
        ->assertSee('href="'.route('tags.show', 'oily-skin').'"', escape: false);
});

it('shows a tag\'s intro and uses its own SEO title and description, else the name and the intro', function (): void {
    $oily = app(SaveTag::class)(TagData::fromArray([
        Tag::COLUMN_NAME_FA => 'پوست چرب',
        Tag::COLUMN_NAME_EN => 'Oily Skin',
        Tag::COLUMN_TYPE => 'need',
        Tag::COLUMN_DESCRIPTION => '<p>محصولاتی که برای پوست چرب ساخته شده‌اند.</p>',
        Tag::COLUMN_SEO_TITLE => 'محصولات پوست چرب',
        Tag::COLUMN_SEO_DESCRIPTION => 'ژل شستشو، کرم آبرسان و ضدآفتاب مناسب پوست چرب.',
    ]));
    $acne = app(SaveTag::class)(TagData::fromArray([
        Tag::COLUMN_NAME_FA => 'آکنه و جوش',
        Tag::COLUMN_NAME_EN => 'Acne',
        Tag::COLUMN_TYPE => 'need',
        Tag::COLUMN_DESCRIPTION => '<p>برای پوست مستعد جوش.</p>',
        Tag::COLUMN_SEO_TITLE => '  ',
    ]));

    $this->get('/t/oily-skin')
        ->assertOk()
        ->assertSee('<title>محصولات پوست چرب', escape: false)
        ->assertSee('<meta name="description" content="ژل شستشو، کرم آبرسان و ضدآفتاب مناسب پوست چرب.">', escape: false)
        ->assertSee('محصولاتی که برای پوست چرب ساخته شده‌اند.');

    expect($oily->getSlug())->toBe('oily-skin')
        ->and($acne->getSeoTitle())->toBeNull();
    $this->get('/t/acne')
        ->assertSee('<title>آکنه و جوش', escape: false)
        ->assertSee('<meta name="description" content="برای پوست مستعد جوش.">', escape: false);
});

it('offers the concern tags of a category\'s products for sale under its product list', function (): void {
    $category = Category::factory()->create();
    $forSale = Product::factory()->active()->create([Product::COLUMN_PRIMARY_CATEGORY_ID => $category->getId(), Product::COLUMN_NAME_FA => 'شامپو تقویت مو']);
    ProductVariant::factory()->for($forSale)->create();
    $notForSale = Product::factory()->create([Product::COLUMN_PRIMARY_CATEGORY_ID => $category->getId()]);
    $forSale->tags()->attach([
        Tag::factory()->create([Tag::COLUMN_NAME_FA => 'ریزش مو', Tag::COLUMN_TYPE => TagType::Need])->getId(),
        Tag::factory()->create([Tag::COLUMN_NAME_FA => 'کافئین', Tag::COLUMN_TYPE => TagType::Nutrient])->getId(),
    ]);
    $notForSale->tags()->attach(Tag::factory()->create([Tag::COLUMN_NAME_FA => 'شوره سر', Tag::COLUMN_TYPE => TagType::Need]));

    $this->get($category->url())
        ->assertOk()
        ->assertSeeInOrder(['شامپو تقویت مو', 'خرید بر اساس نیاز:', 'ریزش مو'])
        ->assertDontSee('کافئین')
        ->assertDontSee('شوره سر');
});

it('lists in the sitemap and lets search engines index only tags with at least three products for sale', function (): void {
    $forSale = array_map(function (): Product {
        $product = Product::factory()->active()->create();
        ProductVariant::factory()->for($product)->create();

        return $product;
    }, range(1, Tag::MIN_INDEXABLE_PRODUCTS));
    $enough = Tag::factory()->create([Tag::COLUMN_SLUG => 'iron']);
    $enough->products()->attach(array_map(fn (Product $product): int => $product->getId(), $forSale));
    $thin = Tag::factory()->create([Tag::COLUMN_SLUG => 'anemia']);
    $thin->products()->attach([$forSale[0]->getId(), $forSale[1]->getId(), Product::factory()->create()->getId()]);

    $this->get('/sitemaps/tags.xml')
        ->assertOk()
        ->assertSee(route('tags.show', 'iron'), false)
        ->assertDontSee(route('tags.show', 'anemia'), false);
    $this->get(route('tags.show', 'iron'))->assertSee('<meta name="robots" content="index, follow', escape: false);
    $this->get(route('tags.show', 'anemia'))->assertSee('<meta name="robots" content="noindex, follow', escape: false);
});
