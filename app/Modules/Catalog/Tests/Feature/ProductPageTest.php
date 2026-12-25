<?php

declare(strict_types=1);

use App\Modules\Catalog\Livewire\RecentlyViewed;
use App\Modules\Catalog\Models\Attribute;
use App\Modules\Catalog\Models\AttributeValue;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductFaq;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Models\Subcategory;
use App\Modules\Catalog\Queries\ProductNeighbours;
use App\Modules\Media\Actions\AttachImage;
use App\Modules\Settings\Actions\SaveStoreSettings;
use App\Modules\Settings\Queries\StoreSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    $this->product = Product::factory()->active()->create([
        Product::COLUMN_NAME_FA => 'کرم اوره',
        Product::COLUMN_SLUG => 'urea-cream',
        Product::COLUMN_USAGE => 'روزی دو بار بمالید.',
        Product::COLUMN_WARNINGS => 'دور از دسترس کودکان.',
        Product::COLUMN_SIDE_EFFECTS => 'قرمزی خفیف پوست.',
        Product::COLUMN_INTERACTIONS => 'همراه رتینول مصرف نشود.',
        Product::COLUMN_INGREDIENTS => null,
    ]);
});

it('shows the buy box with the delivery box, and a tab for each section that has content', function (): void {
    ProductVariant::factory()->for($this->product)->create([ProductVariant::COLUMN_PRICE => 250_000, ProductVariant::COLUMN_OFFICIAL_PRICE => 250_000]);
    ProductFaq::factory()->for($this->product)->create([ProductFaq::COLUMN_QUESTION => 'برای پوست حساس مناسب است؟']);

    $this->get('/products/urea-cream')
        ->assertOk()
        ->assertSee('۲۵٬۰۰۰ تومان')
        ->assertSee(['ارسال و تحویل', 'هزینه ارسال بر اساس شهر و وزن سفارش، در مرحلهٔ پرداخت محاسبه می‌شود.'])
        ->assertSee(['id="tab-usage"', 'id="tab-side-effects"', 'id="tab-interactions"', 'id="tab-warnings"', 'id="tab-questions"'], false)
        ->assertSee(['قرمزی خفیف پوست.', 'همراه رتینول مصرف نشود.', 'برای پوست حساس مناسب است؟'])
        ->assertDontSee('id="tab-ingredients"', false)
        ->assertDontSee('انتخاب نوع');
});

describe('attributes', function (): void {
    beforeEach(function (): void {
        ProductVariant::factory()->for($this->product)->create();
        $names = ['شکل محصول', 'مناسب برای', 'رده سنی', 'کاربرد', 'نوع پوست', 'دفعات مصرف', 'زمان مصرف', 'حجم'];
        $this->attributes = collect($names)->map(fn (string $name, int $sort): Attribute => Attribute::factory()->create([Attribute::COLUMN_NAME_FA => $name, Attribute::COLUMN_SORT => $sort]));
        // Attached in reverse, so the page cannot rely on the order the values were linked in.
        foreach ($this->attributes->reverse() as $attribute) {
            $this->product->attributeValues()->attach(AttributeValue::factory()->for($attribute)->create([AttributeValue::COLUMN_VALUE_FA => 'مقدار '.$attribute->getNameFa()]));
        }
    });

    it('shows the first five in the top box and every one in «مشخصات», in the attributes\' order', function (): void {
        $html = $this->get('/products/urea-cream')->assertOk()->assertSee('id="tab-specs"', false)->getContent();
        [$top, $rest] = explode('id="panel-specs"', $html, 2);

        expect($top)->toContain('مقدار شکل محصول', 'مقدار نوع پوست')
            ->not->toContain('مقدار دفعات مصرف')
            ->and($rest)->toContain('مقدار دفعات مصرف', 'مقدار حجم')
            ->and(strpos($rest, 'مقدار شکل محصول'))->toBeLessThan(strpos($rest, 'مقدار زمان مصرف'))
            ->and(strpos($rest, 'مقدار زمان مصرف'))->toBeLessThan(strpos($rest, 'مقدار حجم'));
    });

    it('puts the attributes of the product\'s own order first, then the rest in the attributes\' order', function (): void {
        $this->product->setAttributeOrder([$this->attributes[7]->getId(), $this->attributes[6]->getId()])->save();

        $this->get('/products/urea-cream')
            ->assertSeeInOrder(['ویژگی‌های اصلی', 'مقدار حجم', 'مقدار زمان مصرف', 'مقدار شکل محصول', 'مقدار مناسب برای', 'مقدار رده سنی', 'id="tab-specs"'], false)
            ->assertSeeInOrder(['id="panel-specs"', 'مقدار حجم', 'مقدار زمان مصرف', 'مقدار شکل محصول', 'مقدار دفعات مصرف'], false);
    });

    it('leaves out the values of a deleted attribute', function (): void {
        $this->attributes[0]->delete();

        $this->get('/products/urea-cream')->assertDontSee('مقدار شکل محصول')->assertSee('مقدار حجم');
    });
});

it('adds the brand\'s country and a single SKU\'s pack size to «مشخصات», and no tab when there is nothing to show', function (): void {
    $this->product->brand->setCountry(null)->save();
    ProductVariant::factory()->for($this->product)->create([ProductVariant::COLUMN_TITLE_FA => '۳۰ عددی', ProductVariant::COLUMN_SORT => 1]);
    $large = ProductVariant::factory()->for($this->product)->create([ProductVariant::COLUMN_TITLE_FA => '۶۰ عددی', ProductVariant::COLUMN_SORT => 2]);

    // With several SKUs the picker shows the sizes, so «اندازه بسته» is left out.
    $this->get('/products/urea-cream')->assertDontSee('id="tab-specs"', false);

    $this->product->brand->setCountry('DE')->save();
    $this->get('/products/urea-cream')->assertSeeInOrder(['id="panel-specs"', 'کشور برند', 'آلمان'], false)->assertDontSee('اندازه بسته');

    $large->delete();
    $this->get('/products/urea-cream')->assertSeeInOrder(['id="panel-specs"', 'اندازه بسته', '۳۰ عددی', 'کشور برند', 'آلمان'], false);
});

it('switches the buy box to the picked SKU and ignores SKUs of other products', function (): void {
    $small = ProductVariant::factory()->for($this->product)->create([ProductVariant::COLUMN_TITLE_FA => '۵۰ گرمی', ProductVariant::COLUMN_PRICE => 200_000, ProductVariant::COLUMN_OFFICIAL_PRICE => 200_000]);
    $large = ProductVariant::factory()->for($this->product)->create([ProductVariant::COLUMN_TITLE_FA => '۱۰۰ گرمی', ProductVariant::COLUMN_PRICE => 350_000, ProductVariant::COLUMN_OFFICIAL_PRICE => 350_000]);
    $other = ProductVariant::factory()->create();

    livewire('catalog::product-page', ['slug' => 'urea-cream'])
        ->assertSet('variantId', $small->getId())
        ->assertSee('انتخاب نوع')
        ->set('variantId', $large->getId())
        ->assertSee('۳۵٬۰۰۰ تومان')
        // No exact expiry date is promised (owner, 2026-11-16).
        ->assertDontSee('تاریخ انقضا: <span', false)
        ->set('variantId', $other->getId())
        ->assertSet('variantId', $small->getId());
});

it('promises the product\'s months to expiry, else the store\'s (6 by default), and not on a product set to 0 or a near-expiry SKU', function (): void {
    $variant = ProductVariant::factory()->for($this->product)->create();

    livewire('catalog::product-page', ['slug' => 'urea-cream'])->assertSee(['ضمانت تاریخ انقضا', 'این کالا با دست‌کم', '۶ ماه', 'تا ۷ روز پس از تحویل', 'کالا را پس می‌گیریم و به انتخاب شما', 'پس فرستادن کالا هم برای شما رایگان است', 'کالاهای «زودمصرف» شامل این ضمانت نیستند']);

    app(SaveStoreSettings::class)([StoreSettings::EXPIRY_GUARANTEE_MONTHS => 9]);

    livewire('catalog::product-page', ['slug' => 'urea-cream'])->assertSee('۹ ماه</strong> تا تاریخ انقضا ارسال می‌شود', false);

    $this->product->setMinShelfLifeMonths(12)->save();

    livewire('catalog::product-page', ['slug' => 'urea-cream'])->assertSee('۱۲ ماه</strong> تا تاریخ انقضا ارسال می‌شود', false);

    $this->product->setMinShelfLifeMonths(3)->save();

    livewire('catalog::product-page', ['slug' => 'urea-cream'])
        ->assertSee('۳ ماه</strong> تا تاریخ انقضا ارسال می‌شود', false)
        ->assertDontSee(['۹ ماه', 'تضمین اعتبار']);

    $this->product->setMinShelfLifeMonths(0)->save();

    livewire('catalog::product-page', ['slug' => 'urea-cream'])->assertDontSee('ضمانت تاریخ انقضا');

    $this->product->setMinShelfLifeMonths(null)->save();

    $variant->setNearExpiry(true, CarbonImmutable::parse('2027-02-10'))->save();

    livewire('catalog::product-page', ['slug' => 'urea-cream'])->assertDontSee('ضمانت تاریخ انقضا');
});

it('offers the IRC code as a copy button, and no button when the product has none', function (): void {
    ProductVariant::factory()->for($this->product)->create();

    livewire('catalog::product-page', ['slug' => 'urea-cream'])->assertDontSee('کپی کد IRC');

    $this->product->setIrcCode('1228104625417290')->save();

    livewire('catalog::product-page', ['slug' => 'urea-cream'])
        ->assertSee('aria-label="کپی کد IRC 1228104625417290"', false)
        ->assertSee('$copy(\'1228104625417290\')', false);
});

it('replaces add to cart with the coming-soon note on prescription products', function (): void {
    $rx = Product::factory()->active()->rx()->create([Product::COLUMN_SLUG => 'rx-drug']);
    ProductVariant::factory()->for($rx)->create();

    $this->get('/products/rx-drug')->assertOk()->assertSee('فروش آنلاین این دارو به‌زودی')->assertDontSee('به سبد خرید"', false);
});

describe('related and same-brand rails', function (): void {
    it('comes with the page\'s first HTML, so search engines follow the links to the related products', function (): void {
        ProductVariant::factory()->for($this->product)->create();
        $related = Product::factory()->active()->withVariants()->create([Product::COLUMN_PRIMARY_SUBCATEGORY_ID => $this->product->getPrimarySubcategoryId()]);

        $this->get('/products/urea-cream')->assertOk()
            ->assertSee('محصولات مرتبط')
            ->assertSee('href="'.route('products.show', $related).'"', false);
    });

    it('leaves «مشاهده بیشتر» off the brand rail when the brand is inactive, as its page would be not found', function (): void {
        ProductVariant::factory()->for($this->product)->create();
        $this->product->getBrand()->setIsActive(false)->save();

        expect(livewire('catalog::product-neighbours', ['productId' => $this->product->getId()])->instance()->moreLinks['brand'])->toBeNull();
    });

    it('shows 6 buyable products of the same subcategory, then 6 of the brand without repeating them', function (): void {
        ProductVariant::factory()->for($this->product)->create();
        $sameSubcategory = [Product::COLUMN_PRIMARY_SUBCATEGORY_ID => $this->product->getPrimarySubcategoryId()];
        $sameBrand = [Product::COLUMN_BRAND_ID => $this->product->getBrandId()];

        $related = Product::factory()->active()->withVariants()->count(7)->create($sameSubcategory + [Product::COLUMN_NAME_FA => 'هم‌زیردسته']);
        $relatedAndBrand = Product::factory()->active()->withVariants()->create($sameSubcategory + $sameBrand + [Product::COLUMN_NAME_FA => 'هم‌زیردسته و هم‌برند']);
        $brandOnly = Product::factory()->active()->withVariants()->create($sameBrand + [Product::COLUMN_NAME_FA => 'فقط هم‌برند']);
        $draft = Product::factory()->withVariants()->create($sameSubcategory + [Product::COLUMN_NAME_FA => 'محصول پیش‌نویس']);

        $rails = livewire('catalog::product-neighbours', ['productId' => $this->product->getId()])->get('rails');

        expect($rails['related'])->toHaveCount(6)
            ->and($rails['related']->modelKeys())->toContain($relatedAndBrand->getId())->not->toContain($this->product->getId(), $draft->getId())
            ->and($rails['brand']->modelKeys())->toBe([$brandOnly->getId()]);

        livewire('catalog::product-neighbours', ['productId' => $this->product->getId()])
            ->assertSeeHtmlInOrder([
                'محصولات مرتبط', e($this->product->getPrimarySubcategory()->url()), 'مشاهده بیشتر',
                'از همین برند', e(route('brands.show', $this->product->getBrand()->getSlug())), 'مشاهده بیشتر',
                'فقط هم‌برند',
            ]);
    });

    it('fills «محصولات مرتبط» from the parent category when the subcategory has too few', function (): void {
        ProductVariant::factory()->for($this->product)->create();
        $otherSubcategory = Subcategory::factory()->of($this->product->getPrimaryCategory())->create();
        $sameCategory = Product::factory()->active()->withVariants()->create([Product::COLUMN_PRIMARY_SUBCATEGORY_ID => $otherSubcategory->getId(), Product::COLUMN_PRIMARY_CATEGORY_ID => $this->product->getPrimaryCategoryId()]);
        Product::factory()->active()->withVariants()->create();

        $rails = app(ProductNeighbours::class)->for($this->product);

        expect($rails['related']->modelKeys())->toBe([$sameCategory->getId()]);
    });

    it('picks the rails through Meilisearch, in the same priority and without repeats', function (): void {
        useSearchIndex();
        ProductVariant::factory()->for($this->product)->create();
        $related = Product::factory()->active()->withVariants()->create([Product::COLUMN_PRIMARY_SUBCATEGORY_ID => $this->product->getPrimarySubcategoryId(), Product::COLUMN_PRIMARY_CATEGORY_ID => $this->product->getPrimaryCategoryId(), Product::COLUMN_BRAND_ID => $this->product->getBrandId()]);
        $brand = Product::factory()->active()->withVariants()->create([Product::COLUMN_BRAND_ID => $this->product->getBrandId()]);
        $viewed = Product::factory()->active()->withVariants()->create();
        $draft = Product::factory()->withVariants()->create([Product::COLUMN_PRIMARY_SUBCATEGORY_ID => $this->product->getPrimarySubcategoryId()]);
        indexProductsForSearch();

        $rails = app(ProductNeighbours::class)->for($this->product, [$this->product->getId(), $brand->getId(), $draft->getId(), $viewed->getId()]);

        expect($rails['related']->modelKeys())->toBe([$related->getId()])
            ->and($rails['brand']->modelKeys())->toBe([$brand->getId()])
            ->and($rails['recent']->modelKeys())->toBe([$viewed->getId()]);
    });
});

it('offers the WhatsApp question button only once the admin has set a number', function (): void {
    ProductVariant::factory()->for($this->product)->create();

    $this->get('/products/urea-cream')->assertDontSee('https://wa.me/', false);

    app(SaveStoreSettings::class)([StoreSettings::WHATSAPP_NUMBER => '09123456789']);

    $this->get('/products/urea-cream')
        ->assertSee(['سؤال خود را اینجا بپرسید', 'ادامه در واتساپ؟', 'مشاوره'])
        ->assertSee('https://wa.me/989123456789?text='.rawurlencode('سلام، درباره «کرم اوره» سؤال دارم: '.route('products.show', 'urea-cream')), false)
        ->assertDontSee('https://t.me/', false);
});

it('drafts the admin\'s message with the picked SKU and offers Telegram too', function (): void {
    $small = ProductVariant::factory()->for($this->product)->create([ProductVariant::COLUMN_TITLE_FA => '۵۰ گرمی']);
    $large = ProductVariant::factory()->for($this->product)->create([ProductVariant::COLUMN_TITLE_FA => '۱۰۰ گرمی']);
    app(SaveStoreSettings::class)([
        StoreSettings::WHATSAPP_NUMBER => '09123456789',
        StoreSettings::TELEGRAM_USERNAME => 'pharmacy_support',
        StoreSettings::CHAT_MESSAGE_PRODUCT => 'موجودی {product} {variant} را می‌خواهم',
    ]);

    livewire('catalog::product-page', ['slug' => 'urea-cream'])
        ->set('variantId', $large->getId())
        ->assertSee('https://t.me/pharmacy_support?text='.rawurlencode('موجودی کرم اوره (۱۰۰ گرمی) را می‌خواهم'), false)
        ->assertSee('https://wa.me/989123456789?text='.rawurlencode('موجودی کرم اوره (۱۰۰ گرمی) را می‌خواهم'), false)
        ->assertSee('گفت‌وگو در کدام پیام‌رسان باز شود؟');

    expect($small->getId())->not->toBe($large->getId());
});

it('shows the description with its rich-editor formatting and without scripts', function (): void {
    $this->product->forceFill([Product::COLUMN_DESCRIPTION => '<p><strong>آبرسان قوی</strong></p><ul><li>بدون عطر</li></ul><script>alert(1)</script>'])->save();

    $this->get('/products/urea-cream')
        ->assertOk()
        ->assertSee(['<strong>آبرسان قوی</strong>', '<li>بدون عطر</li>'], false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

it('puts the picked SKU\'s own photo first in the gallery, and the product photos alone for a SKU without one', function (): void {
    Storage::fake(originalsDisk());
    Storage::fake(variantsDisk());
    $plain = ProductVariant::factory()->for($this->product)->create([ProductVariant::COLUMN_TITLE_FA => '۵۰ گرمی']);
    $large = ProductVariant::factory()->for($this->product)->create([ProductVariant::COLUMN_TITLE_FA => '۱۰۰ گرمی']);
    $productPhoto = app(AttachImage::class)($this->product, Product::IMAGE_GALLERY, testImage(1200, 1200))->fresh();
    $skuPhoto = app(AttachImage::class)($large, ProductVariant::IMAGE_PHOTO, testImage(1200, 1200))->fresh();

    livewire('catalog::product-page', ['slug' => 'urea-cream'])
        ->assertSet('variantId', $plain->getId())
        ->assertSee($productPhoto->url(400, 'webp'), false)
        ->assertDontSee($skuPhoto->url(400, 'webp'), false)
        ->set('variantId', $large->getId())
        ->assertSeeHtmlInOrder([$skuPhoto->url(400, 'webp'), $productPhoto->url(400, 'webp')]);
});

describe('recently viewed', function (): void {
    it('records the product page in the browser and shows nothing before other products were viewed', function (): void {
        ProductVariant::factory()->for($this->product)->create();

        $this->get('/products/urea-cream')->assertOk()->assertSee('$store.recentlyViewed.add('.$this->product->getId().')', false);

        livewire(RecentlyViewed::class, ['productId' => $this->product->getId()])->assertDontSee('بازدیدهای اخیر');
    });

    it('lists the active products the browser sent, newest first, without the one being viewed', function (): void {
        $older = Product::factory()->active()->withVariants()->create([Product::COLUMN_NAME_FA => 'شامپو قدیمی‌تر']);
        $newer = Product::factory()->active()->withVariants()->create([Product::COLUMN_NAME_FA => 'ضدآفتاب تازه']);
        $draft = Product::factory()->withVariants()->create([Product::COLUMN_NAME_FA => 'محصول پیش‌نویس']);

        livewire(RecentlyViewed::class, ['productId' => $this->product->getId()])
            ->call('show', [$this->product->getId(), $newer->getId(), 'x', $draft->getId(), $older->getId(), 999_999])
            ->assertSeeHtmlInOrder(['بازدیدهای اخیر', 'ضدآفتاب تازه', 'شامپو قدیمی‌تر'])
            ->assertDontSee(['کرم اوره', 'محصول پیش‌نویس']);
    });

    it('shows the 6 latest, leaving out what the related and brand rails above it show', function (): void {
        $inRelatedRail = Product::factory()->active()->withVariants()->create([Product::COLUMN_PRIMARY_SUBCATEGORY_ID => $this->product->getPrimarySubcategoryId(), Product::COLUMN_NAME_FA => 'در ریل مرتبط']);
        $viewed = Product::factory()->active()->withVariants()->count(7)->create();

        $shown = livewire(RecentlyViewed::class, ['productId' => $this->product->getId()])
            ->call('show', [$inRelatedRail->getId(), ...$viewed->modelKeys()])
            ->assertDontSee('در ریل مرتبط')
            ->viewData('products');

        expect($shown->modelKeys())->toBe(array_slice($viewed->modelKeys(), 0, 6));
    });
});
