<?php

declare(strict_types=1);

use App\Modules\Catalog\Enums\ProductType;
use App\Modules\Catalog\Models\Attribute;
use App\Modules\Catalog\Models\AttributeValue;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Queries\ProductListing;
use App\Modules\Catalog\Support\ProductCardData;

/*
| «کاربرد» on product cards (owner, 2026-12-25), and the rating in the brand row (owner, 2026-12-26): the product's benefits as badges on one fixed-height row, «…» and a tooltip
| when they do not fit, only on cosmetics and personal care, without the benefits the list is filtered by.
*/

beforeEach(function (): void {
    $benefit = Attribute::factory()->multiple()->create([Attribute::COLUMN_CODE => ProductCardData::BENEFIT_ATTRIBUTE]);
    $this->moisturizing = AttributeValue::factory()->for($benefit)->create([AttributeValue::COLUMN_VALUE_FA => 'آبرسان', AttributeValue::COLUMN_SORT => 1]);
    $this->spotless = AttributeValue::factory()->for($benefit)->create([AttributeValue::COLUMN_VALUE_FA => 'ضد لک', AttributeValue::COLUMN_SORT => 2]);
    $skinType = AttributeValue::factory()->for(Attribute::factory()->multiple())->create([AttributeValue::COLUMN_VALUE_FA => 'پوست خشک']);

    $this->product = Product::factory()->active()->create();
    ProductVariant::factory()->for($this->product)->create([ProductVariant::COLUMN_OFFICIAL_PRICE => null]);
    $this->product->attributeValues()->attach([$this->spotless->getId(), $this->moisturizing->getId(), $skinType->getId()]);
});

it('shows a cosmetic\'s benefits in their order as badges, with the tooltip for when they do not fit', function (): void {
    expect(ProductCardData::for($this->product->load(ProductListing::CARD_RELATIONS))->benefits)->toBe(['آبرسان', 'ضد لک']);

    $this->blade('<x-catalog::product-card :product="$product" />', ['product' => $this->product->fresh()->load(ProductListing::CARD_RELATIONS)])
        ->assertSeeInOrder(['data-benefit', 'آبرسان', 'data-benefit', 'ضد لک'], false)
        ->assertSee('role="tooltip"', false)
        ->assertDontSee('پوست خشک');
});

it('leaves out the benefits the list is filtered by', function (): void {
    expect(ProductCardData::for($this->product->load(ProductListing::CARD_RELATIONS), [$this->moisturizing->getId()])->benefits)->toBe(['ضد لک']);
});

it('shows no benefits on supplements, medicines and devices', function (ProductType $type): void {
    $this->product->setProductType($type)->save();

    expect(ProductCardData::for($this->product->fresh()->load(ProductListing::CARD_RELATIONS))->benefits)->toBe([]);
})->with([ProductType::Supplement, ProductType::Otc, ProductType::MedicalDevice]);

it('shows the product\'s rating at the end of the brand row without how many rated, and none before anyone rates it', function (): void {
    $render = fn (): string => (string) $this->blade('<x-catalog::product-card :product="$product" />', ['product' => $this->product->fresh()->load(ProductListing::CARD_RELATIONS)]);

    expect($render())->not->toContain('امتیاز');

    $this->product->setRating(4.25, 12)->save();

    expect($render())->toContain('امتیاز ۴٫۳ از ۵')->not->toContain('۱۲');
});
