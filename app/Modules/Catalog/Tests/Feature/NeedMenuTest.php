<?php

declare(strict_types=1);

use App\Modules\Catalog\Actions\SaveTag;
use App\Modules\Catalog\Data\TagData;
use App\Modules\Catalog\Database\Seeders\TagMenuGroupsSeeder;
use App\Modules\Catalog\Enums\TagMenuGroup;
use App\Modules\Catalog\Enums\TagType;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Models\Tag;
use App\Modules\Content\Database\Seeders\DraftPagesSeeder;
use App\Modules\Content\Database\Seeders\MenusSeeder;
use App\Modules\Content\Enums\MenuLocation;
use App\Modules\Content\Queries\MenuLinks;

/**
 * A need tag in the given menu group with that many products for sale.
 */
function needTag(string $name, string $slug, ?TagMenuGroup $group, int $productsForSale = 3, int $sort = 0): Tag
{
    $tag = Tag::factory()->create([
        Tag::COLUMN_NAME_FA => $name,
        Tag::COLUMN_SLUG => $slug,
        Tag::COLUMN_TYPE => TagType::Need,
        Tag::COLUMN_MENU_GROUP => $group,
        Tag::COLUMN_SORT => $sort,
    ]);

    for ($i = 0; $i < $productsForSale; $i++) {
        $product = Product::factory()->active()->create();
        ProductVariant::factory()->for($product)->create();
        $product->tags()->attach($tag);
    }

    return $tag;
}

it('links «خرید بر اساس نیاز» once to /needs in the header and mobile menus, never to each tag', function (): void {
    $this->seed(DraftPagesSeeder::class);
    $this->seed(MenusSeeder::class);
    needTag('آکنه و جوش', 'acne', TagMenuGroup::SkinConcern);

    $header = (string) $this->blade('<x-catalog::category-nav :links="$links" />', ['links' => app(MenuLinks::class)->for(MenuLocation::Header)['links']]);
    $mobile = view('components.layout.mobile-menu')->render();

    foreach ([$header, $mobile] as $html) {
        expect($html)->toContain('خرید بر اساس نیاز', 'href="'.route('needs.index').'"')
            ->not->toContain('آکنه و جوش');
    }
});

it('lists the need tags by group on /needs with how many products each has, leaving out thin, ungrouped and other tags', function (): void {
    needTag('ریزش مو', 'hair-loss', TagMenuGroup::Hair, productsForSale: 4);
    needTag('پوست چرب', 'oily-skin', TagMenuGroup::SkinType, sort: 2);
    needTag('پوست خشک', 'dry-skin', TagMenuGroup::SkinType, sort: 1);
    needTag('منافذ باز', 'large-pores', TagMenuGroup::SkinConcern, productsForSale: 2);
    needTag('شوره سر', 'dandruff', null);
    needTag('برچسب حذف‌شده', 'deleted', TagMenuGroup::Hair)->delete();
    Tag::factory()->create([Tag::COLUMN_NAME_FA => 'کافئین', Tag::COLUMN_TYPE => TagType::Nutrient, Tag::COLUMN_MENU_GROUP => TagMenuGroup::Hair]);

    $this->get('/needs')
        ->assertOk()
        ->assertSee('<title>خرید بر اساس نیاز', escape: false)
        ->assertSee('<meta name="robots" content="index, follow', escape: false)
        ->assertSeeInOrder(['نوع پوست', 'پوست خشک', '۳ محصول', 'پوست چرب', 'مو', 'ریزش مو', '۴ محصول'])
        ->assertSee('href="'.route('tags.show', 'hair-loss').'"', escape: false)
        ->assertDontSee('مشکلات پوست')
        ->assertDontSee('منافذ باز')
        ->assertDontSee('شوره سر')
        ->assertDontSee('برچسب حذف‌شده')
        ->assertDontSee('کافئین');
});

it('keeps /needs out of search results while it has no tag', function (): void {
    $this->get('/needs')
        ->assertOk()
        ->assertSee('<meta name="robots" content="noindex, follow', escape: false);
});

it('leads a need tag\'s breadcrumb through /needs, not a nutrient tag\'s', function (): void {
    needTag('ریزش مو', 'hair-loss', TagMenuGroup::Hair);
    Tag::factory()->create([Tag::COLUMN_SLUG => 'iron', Tag::COLUMN_TYPE => TagType::Nutrient]);

    $this->get('/t/hair-loss')->assertSeeInOrder(['خانه', 'خرید بر اساس نیاز', 'ریزش مو']);
    $this->get('/t/iron')->assertDontSee(route('needs.index'));
});

it('keeps a menu group only on need tags', function (): void {
    $saveTag = app(SaveTag::class);

    $need = $saveTag(TagData::fromArray([Tag::COLUMN_NAME_FA => 'ریزش مو', Tag::COLUMN_TYPE => 'need', Tag::COLUMN_MENU_GROUP => 'hair']));
    $nutrient = $saveTag(TagData::fromArray([Tag::COLUMN_NAME_FA => 'کافئین', Tag::COLUMN_TYPE => 'nutrient', Tag::COLUMN_MENU_GROUP => 'hair']));

    expect($need->refresh()->getMenuGroup())->toBe(TagMenuGroup::Hair)
        ->and($nutrient->refresh()->getMenuGroup())->toBeNull();
});

it('puts the first need tags under their groups and keeps the admin\'s choice', function (): void {
    $acne = needTag('آکنه و جوش', 'acne', null, productsForSale: 0);
    $oily = needTag('پوست چرب', 'oily-skin', TagMenuGroup::SkinConcern, productsForSale: 0);
    $other = needTag('شوره سر', 'dandruff', null, productsForSale: 0);

    $this->seed(TagMenuGroupsSeeder::class);

    expect($acne->refresh()->getMenuGroup())->toBe(TagMenuGroup::SkinConcern)
        ->and($oily->refresh()->getMenuGroup())->toBe(TagMenuGroup::SkinConcern)
        ->and($other->refresh()->getMenuGroup())->toBeNull();
});
