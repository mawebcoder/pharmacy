<?php

declare(strict_types=1);

use App\Modules\Catalog\Actions\AddProductsToCollection;
use App\Modules\Catalog\Actions\DeleteCollection;
use App\Modules\Catalog\Actions\RemoveProductFromCollection;
use App\Modules\Catalog\Actions\ReorderCollectionProducts;
use App\Modules\Catalog\Actions\SaveCollection;
use App\Modules\Catalog\Data\CollectionData;
use App\Modules\Catalog\Data\ListingCriteria;
use App\Modules\Catalog\Database\Seeders\PopularCollectionSeeder;
use App\Modules\Catalog\Enums\CollectionKind;
use App\Modules\Catalog\Enums\ListingSort;
use App\Modules\Catalog\Enums\StockStatus;
use App\Modules\Catalog\Exceptions\CollectionChangeRefused;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductCollection;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Queries\CollectionProducts;
use App\Modules\Catalog\Queries\ProductListing;
use App\Modules\Seo\Mcp\HutanaSeoServer;
use App\Modules\Seo\Mcp\Tools\CatalogListCollections;
use Meilisearch\Client;

beforeEach(function (): void {
    // Starting data the migrations no longer insert (owner, 2026-11-17).
    $this->seed(PopularCollectionSeeder::class);
});

/**
 * An active product with one available variant, named for the assertions.
 */
function collectionProduct(string $name, StockStatus $stock = StockStatus::Available): Product
{
    $product = Product::factory()->active()->create([Product::COLUMN_NAME_FA => $name]);
    ProductVariant::factory()->for($product)->create([ProductVariant::COLUMN_STOCK_STATUS => $stock]);

    return $product->fresh();
}

/**
 * @param  list<Product>  $products  in the collection's order
 */
function collectionWith(array $products, ?ProductCollection $collection = null): ProductCollection
{
    $collection ??= ProductCollection::factory()->create();
    app(AddProductsToCollection::class)($collection, array_map(fn (Product $product): int => $product->getId(), $products));

    return $collection;
}

function popularCollection(): ProductCollection
{
    return ProductCollection::query()->where(ProductCollection::COLUMN_SLUG, ProductCollection::POPULAR_SLUG)->sole();
}

describe('saving and deleting', function (): void {
    it('makes the slug from the English name', function (): void {
        $collection = app(SaveCollection::class)(CollectionData::fromArray([
            ProductCollection::COLUMN_NAME_FA => 'ضدآفتاب‌های تابستان',
            ProductCollection::COLUMN_NAME_EN => 'Summer Sunscreens',
        ]));

        expect($collection->getSlug())->toBe('summer-sunscreens');
    });

    it('keeps the slug of «محصولات محبوب» when the admin changes it', function (): void {
        $saved = app(SaveCollection::class)(CollectionData::fromArray([
            ProductCollection::COLUMN_NAME_FA => 'پرفروش‌ها',
            ProductCollection::COLUMN_SLUG => 'best-sellers',
        ]), popularCollection());

        expect($saved)->getSlug()->toBe('popular')->getNameFa()->toBe('پرفروش‌ها');
    });

    it('refuses to delete «محصولات محبوب»', function (): void {
        expect(fn () => app(DeleteCollection::class)(popularCollection()))->toThrow(CollectionChangeRefused::class);

        expect(popularCollection()->trashed())->toBeFalse();
    });

    it('moves a collection to the trash and takes its products out of it', function (): void {
        $collection = collectionWith([collectionProduct('کرم')]);

        app(DeleteCollection::class)($collection);

        expect($collection->fresh()->trashed())->toBeTrue()
            ->and($collection->products()->count())->toBe(0);
    });
});

describe('products of a collection', function (): void {
    it('adds products at the end, once each, and keeps the admin order', function (): void {
        [$cream, $serum, $shampoo] = [collectionProduct('کرم'), collectionProduct('سرم'), collectionProduct('شامپو')];
        $collection = collectionWith([$serum, $cream]);

        app(AddProductsToCollection::class)($collection, [$cream->getId(), $shampoo->getId(), $shampoo->getId()]);

        expect($collection->products()->get()->map->getNameFa()->all())->toBe(['سرم', 'کرم', 'شامپو']);
    });

    it('saves a new order and removes a product', function (): void {
        [$cream, $serum, $shampoo] = [collectionProduct('کرم'), collectionProduct('سرم'), collectionProduct('شامپو')];
        $collection = collectionWith([$cream, $serum, $shampoo]);

        app(ReorderCollectionProducts::class)($collection, [$shampoo->getId(), $cream->getId(), $serum->getId()]);
        app(RemoveProductFromCollection::class)($collection, $cream);

        expect($collection->products()->get()->map->getNameFa()->all())->toBe(['شامپو', 'سرم']);
    });

    it('gives at most 6 in-stock products for sale, in the admin order', function (): void {
        $products = [
            collectionProduct('ناموجود', StockStatus::OutOfStock),
            Product::factory()->withVariants()->create([Product::COLUMN_NAME_FA => 'پیش‌نویس']),
            ...array_map(fn (int $number): Product => collectionProduct("محصول {$number}"), range(1, 7)),
        ];
        collectionWith($products, popularCollection());

        expect(app(CollectionProducts::class)->popular()->map->getNameFa()->all())
            ->toBe(['محصول 1', 'محصول 2', 'محصول 3', 'محصول 4', 'محصول 5', 'محصول 6']);
    });

    it('gives no products for a hidden collection', function (): void {
        $collection = collectionWith([collectionProduct('کرم')], ProductCollection::factory()->ended()->create());

        expect(app(CollectionProducts::class)->forCollection($collection->getId()))->toBeEmpty();
    });
});

describe('storefront', function (): void {
    it('lists visible collections that have products for sale', function (): void {
        $product = collectionProduct('کرم');
        collectionWith([$product], ProductCollection::factory()->create([ProductCollection::COLUMN_NAME_FA => 'ضدآفتاب‌ها']));
        collectionWith([$product], ProductCollection::factory()->inactive()->create([ProductCollection::COLUMN_NAME_FA => 'کالکشن خاموش']));
        collectionWith([$product], ProductCollection::factory()->ended()->create([ProductCollection::COLUMN_NAME_FA => 'کالکشن تمام‌شده']));
        collectionWith([Product::factory()->withVariants()->create()], ProductCollection::factory()->create([ProductCollection::COLUMN_NAME_FA => 'فقط پیش‌نویس']));
        ProductCollection::factory()->create([ProductCollection::COLUMN_NAME_FA => 'کالکشن خالی']);

        $this->get(route('collections.index'))
            ->assertOk()
            ->assertSee('ضدآفتاب‌ها')
            ->assertDontSee('محصولات محبوب')
            ->assertDontSee('کالکشن خاموش')
            ->assertDontSee('کالکشن تمام‌شده')
            ->assertDontSee('فقط پیش‌نویس')
            ->assertDontSee('کالکشن خالی');
    });

    it('lists only the collection products, by score by default and in the admin order on request', function (): void {
        collectionProduct('بیرون از کالکشن');
        $collection = collectionWith([collectionProduct('سرم'), collectionProduct('کرم')]);
        Product::query()->where(Product::COLUMN_NAME_FA, 'کرم')->update([Product::COLUMN_SCORE => 10]);
        indexProductsForSearch();

        $this->get(route('collections.show', $collection))
            ->assertOk()
            ->assertSeeInOrder(['کرم', 'سرم'])
            ->assertDontSee('بیرون از کالکشن');
        $this->get(route('collections.show', [$collection, 'sort' => 'featured']))->assertOk()->assertSeeInOrder(['سرم', 'کرم']);
    });

    it('uses the admin SEO title and meta description, else the name and description', function (): void {
        $tuned = collectionWith([collectionProduct('کرم')], ProductCollection::factory()->create([
            ProductCollection::COLUMN_NAME_FA => 'ضدآفتاب‌ها',
            ProductCollection::COLUMN_DESCRIPTION => 'توضیح کوتاه کالکشن.',
            ProductCollection::COLUMN_SEO_TITLE => 'خرید ضدآفتاب تابستانی',
            ProductCollection::COLUMN_SEO_DESCRIPTION => 'ضدآفتاب‌های سبک و مناسب پوست چرب برای روزهای گرم تابستان.',
        ]));
        $plain = collectionWith([collectionProduct('سرم')], ProductCollection::factory()->create([
            ProductCollection::COLUMN_NAME_FA => 'سرم‌ها',
            ProductCollection::COLUMN_DESCRIPTION => 'سرم‌های منتخب برای پوست.',
        ]));

        $this->get(route('collections.show', $tuned))
            ->assertOk()
            ->assertSee('<title>خرید ضدآفتاب تابستانی', escape: false)
            ->assertSee('<meta name="description" content="ضدآفتاب‌های سبک و مناسب پوست چرب برای روزهای گرم تابستان.">', escape: false);
        $this->get(route('collections.show', $plain))
            ->assertOk()
            ->assertSee('<title>سرم‌ها', escape: false)
            ->assertSee('<meta name="description" content="سرم‌های منتخب برای پوست.">', escape: false);
    });

    it('does not show a hidden collection', function (Closure $makeCollection): void {
        $this->get(route('collections.show', $makeCollection()))->assertNotFound();
    })->with([
        'inactive' => [fn () => ProductCollection::factory()->inactive()->create()],
        'schedule ended' => [fn () => ProductCollection::factory()->ended()->create()],
        'starts tomorrow' => [fn () => ProductCollection::factory()->create([ProductCollection::COLUMN_STARTS_AT => now()->addDay()])],
    ]);

    it('orders a collection by the admin order through Meilisearch', function (): void {
        useSearchIndex();
        [$first, $second, $third] = [collectionProduct('اول'), collectionProduct('دوم'), collectionProduct('سوم')];
        $collection = collectionWith([$second, $third, $first]);
        indexProductsForSearch();

        $listed = app(ProductListing::class)->get(new ListingCriteria(collectionId: $collection->getId(), sort: ListingSort::Featured, perPage: 2));

        expect($listed->products->getCollection()->map->getNameFa()->all())->toBe(['دوم', 'سوم'])
            ->and($listed->products->total())->toBe(3);
    });

    it('keeps the admin order when Meilisearch is down', function (): void {
        useSearchIndex();
        config(['scout.meilisearch.host' => 'http://127.0.0.1:1']);
        app()->forgetInstance(Client::class);
        $collection = collectionWith([collectionProduct('دوم'), collectionProduct('اول')]);

        $listed = app(ProductListing::class)->get(new ListingCriteria(collectionId: $collection->getId(), sort: ListingSort::Featured));

        expect($listed->products->getCollection()->map->getNameFa()->all())->toBe(['دوم', 'اول']);
    });
});

describe('SEO lifecycle by kind', function (): void {
    it('keeps a seasonal collection up between seasons with an off-season note, still indexable', function (Closure $makeCollection, string $note): void {
        $collection = collectionWith([collectionProduct('کرم دست')], $makeCollection());

        $this->get(route('collections.show', $collection))
            ->assertOk()
            ->assertSee('کرم دست')
            ->assertSee($note)
            ->assertSee('<meta name="robots" content="index, follow', escape: false);
    })->with([
        'season ended' => [fn () => ProductCollection::factory()->seasonal()->ended()->create(), 'فصل این کالکشن به پایان رسیده است'],
        'season not started' => [fn () => ProductCollection::factory()->seasonal()->create([ProductCollection::COLUMN_STARTS_AT => now()->addWeek()]), 'این کالکشن فصلی است و از'],
    ]);

    it('shows no off-season note while a seasonal collection is in season', function (): void {
        $collection = collectionWith([collectionProduct('کرم دست')], ProductCollection::factory()->seasonal()->create());

        $this->get(route('collections.show', $collection))->assertOk()->assertDontSee('فصل این کالکشن');
    });

    it('does not show a seasonal collection the admin switched off', function (): void {
        $this->get(route('collections.show', ProductCollection::factory()->seasonal()->inactive()->create()))->assertNotFound();
    });

    it('redirects an ended or switched-off temporary collection permanently', function (Closure $makeCollection, string $target): void {
        $this->get(route('collections.show', $makeCollection()))->assertStatus(301)->assertRedirect($target);
    })->with([
        'ended, to its redirect path' => [fn () => ProductCollection::factory()->temporary()->ended()->create([ProductCollection::COLUMN_REDIRECT_TO => '/categories/skin-care']), '/categories/skin-care'],
        'ended, no redirect path' => [fn () => ProductCollection::factory()->temporary()->ended()->create(), '/collections'],
        'switched off' => [fn () => ProductCollection::factory()->temporary()->inactive()->create([ProductCollection::COLUMN_REDIRECT_TO => '/deals']), '/deals'],
    ]);

    it('keeps temporary and «don\'t index» collections out of search results', function (Closure $makeCollection, bool $noindex): void {
        $collection = collectionWith([collectionProduct('سرم')], $makeCollection());

        $this->get(route('collections.show', $collection))
            ->assertOk()
            ->assertSee('<meta name="robots" content="'.($noindex ? 'noindex, follow' : 'index, follow'), escape: false);
    })->with([
        'evergreen' => [fn () => ProductCollection::factory()->create(), false],
        'evergreen marked «don\'t index»' => [fn () => ProductCollection::factory()->create([ProductCollection::COLUMN_NOINDEX => true]), true],
        'temporary' => [fn () => ProductCollection::factory()->temporary()->create(), true],
    ]);

    it('lists in the sitemap only indexable collections with at least six products for sale', function (): void {
        $six = array_map(fn (int $number): Product => collectionProduct("محصول {$number}"), range(1, ProductCollection::MIN_INDEXABLE_PRODUCTS));
        $make = fn (string $slug, array $state = []): ProductCollection => ProductCollection::factory()->create([ProductCollection::COLUMN_SLUG => $slug, ...$state]);
        collectionWith($six, $make('full-evergreen'));
        collectionWith($six, $make('off-season', [ProductCollection::COLUMN_KIND => CollectionKind::Seasonal, ProductCollection::COLUMN_ENDS_AT => now()->subDay()]));
        collectionWith(array_slice($six, 1), $make('five-products'));
        collectionWith($six, $make('campaign', [ProductCollection::COLUMN_KIND => CollectionKind::Temporary]));
        collectionWith($six, $make('marked-noindex', [ProductCollection::COLUMN_NOINDEX => true]));
        collectionWith($six, $make('ended-evergreen', [ProductCollection::COLUMN_ENDS_AT => now()->subDay()]));

        $this->get('/sitemaps/collections.xml')
            ->assertOk()
            ->assertSee([route('collections.show', 'full-evergreen'), route('collections.show', 'off-season')], false)
            ->assertDontSee(['five-products', 'campaign', 'marked-noindex', 'ended-evergreen']);
    });

    it('tells the SEO agent each collection\'s kind and whether it is in the sitemap', function (): void {
        $six = array_map(fn (int $number): Product => collectionProduct("محصول {$number}"), range(1, ProductCollection::MIN_INDEXABLE_PRODUCTS));
        $seasonal = collectionWith($six, ProductCollection::factory()->seasonal()->ended()->create());
        $campaign = collectionWith($six, ProductCollection::factory()->temporary()->create([ProductCollection::COLUMN_REDIRECT_TO => '/deals']));

        HutanaSeoServer::tool(CatalogListCollections::class, ['collection_id' => $seasonal->getId()])
            ->assertSee(['"kind":"seasonal"', '"off_season":true', '"in_sitemap":true']);
        HutanaSeoServer::tool(CatalogListCollections::class, ['collection_id' => $campaign->getId()])
            ->assertSee(['"kind":"temporary"', '"kept_out_of_search":true', '"redirect_to":"/deals"', '"in_sitemap":false']);
    });
});

it('redirects the first short addresses permanently to the new ones', function (string $old, string $new): void {
    $this->get($old)->assertMovedPermanently()->assertRedirect($new);
})->with([
    'brands list, now the product list' => ['/b', '/products'],
    'brand' => ['/b/eucerin', '/brands/eucerin'],
    'category' => ['/c/skin', '/categories/skin'],
    'product' => ['/p/urea-cream', '/products/urea-cream'],
]);
