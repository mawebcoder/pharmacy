<?php

declare(strict_types=1);

use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\FlashDeal;
use App\Modules\Content\Database\Seeders\DraftPagesSeeder;
use App\Modules\Content\Database\Seeders\MenusSeeder;
use App\Modules\Content\Enums\LinkType;
use App\Modules\Content\Enums\MenuIcon;
use App\Modules\Content\Enums\MenuLocation;
use App\Modules\Content\Filament\Resources\Menus\MenuResource;
use App\Modules\Content\Filament\Resources\Menus\Pages\EditMenu;
use App\Modules\Content\Filament\Resources\Menus\RelationManagers\MenuItemsRelationManager;
use App\Modules\Content\Models\Menu;
use App\Modules\Content\Models\MenuItem;
use App\Modules\Content\Models\Page;
use App\Modules\Content\Queries\MenuLinks;
use App\Modules\Identity\Database\Seeders\RolesSeeder;
use App\Modules\Identity\Enums\AdminRole;
use App\Modules\Identity\Models\AdminUser;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    // Starting data the migrations no longer insert (owner, 2026-11-17).
    $this->seed(DraftPagesSeeder::class);
    $this->seed(MenusSeeder::class);
});

/*
| Menus (roadmap S29; owner 2026-11-17): «دسته‌بندی کالاها» stays built from the categories; the header links beside
| it, the three footer columns and the phone and tablet menu are edited in «منوها». An item picks its target like a
| banner does and is left out while that target is gone or hidden.
*/

function menuLabels(MenuLocation $location): array
{
    return array_column(app(MenuLinks::class)->for($location)['links'], 'label');
}

function menuOf(MenuLocation $location): Menu
{
    return Menu::query()->where(Menu::COLUMN_LOCATION, $location)->sole();
}

it('starts with the links the header and footer had, leaving out pages still in draft', function (): void {
    expect(menuLabels(MenuLocation::Header))->toBe(['همه کالاها', 'برندها', 'خرید بر اساس نیاز', 'تماس با ما'])
        ->and(app(MenuLinks::class)->for(MenuLocation::Footer1)['title'])->toBe('راهنمای خرید')
        ->and(menuLabels(MenuLocation::Footer1))->toBe(['پرسش‌های متداول'])
        ->and(menuLabels(MenuLocation::Footer3))->toBe(['پیگیری سفارش'])
        ->and(menuLabels(MenuLocation::Mobile))->toBe(['همه کالاها', 'برندها', 'خرید بر اساس نیاز', 'پیگیری سفارش', 'پرسش‌های متداول', 'تماس با ما']);
});

it('renames the old «داروخانه» footer column to «فروشگاه», leaving a title the admin chose', function (): void {
    $column = menuOf(MenuLocation::Footer2);
    $column->setTitle('داروخانه')->save();

    $this->seed(MenusSeeder::class);

    expect($column->fresh()->getTitle())->toBe('فروشگاه')
        ->and(app(MenuLinks::class)->for(MenuLocation::Footer2)['title'])->toBe('فروشگاه');

    $column->setTitle('درباره هوتانا')->save();
    $this->seed(MenusSeeder::class);

    expect($column->fresh()->getTitle())->toBe('درباره هوتانا');
});

it('adds «خرید بر اساس نیاز» once after «برندها» to header and phone menus built before it, keeping one switched off', function (): void {
    FlashDeal::factory()->create();
    MenuItem::query()->where(MenuItem::COLUMN_LINK_TYPE, LinkType::NeedsList)->delete();
    MenuLinks::forget();

    $this->seed(MenusSeeder::class);
    $this->seed(MenusSeeder::class);

    expect(menuLabels(MenuLocation::Header))->toBe(['همه کالاها', 'برندها', 'خرید بر اساس نیاز', 'تماس با ما'])
        ->and(menuLabels(MenuLocation::Mobile))->toBe(['همه کالاها', 'برندها', 'خرید بر اساس نیاز', 'پیشنهادهای لحظه‌ای', 'پیگیری سفارش', 'پرسش‌های متداول', 'تماس با ما']);

    MenuItem::query()->where(MenuItem::COLUMN_LINK_TYPE, LinkType::NeedsList)->update([MenuItem::COLUMN_IS_ACTIVE => false]);
    MenuLinks::forget();
    $this->seed(MenusSeeder::class);

    expect(menuLabels(MenuLocation::Header))->not->toContain('خرید بر اساس نیاز');
});

it('shows a page link once the page is published, at its current address', function (): void {
    menuLabels(MenuLocation::Header);
    $about = Page::query()->where(Page::COLUMN_SLUG, 'about')->sole();

    $about->setIsActive(true)->setSlug('about-us')->save();

    $links = app(MenuLinks::class)->for(MenuLocation::Header)['links'];

    expect(array_column($links, 'label'))->toBe(['همه کالاها', 'برندها', 'خرید بر اساس نیاز', 'درباره ما', 'تماس با ما'])
        ->and($links[3]['href'])->toBe(route('pages.show', 'about-us'));
});

it('leaves out an item that is switched off or whose brand is hidden', function (): void {
    $brand = Brand::factory()->create();
    MenuItem::factory()->create([MenuItem::COLUMN_TITLE => 'سینره', MenuItem::COLUMN_LINK_TYPE => LinkType::Brand, MenuItem::COLUMN_LINK_ID => $brand->getId()]);
    MenuItem::factory()->inactive()->create([MenuItem::COLUMN_TITLE => 'خاموش']);

    expect(menuLabels(MenuLocation::Header))->toContain('سینره')->not->toContain('خاموش');

    $brand->setIsActive(false)->save();
    MenuLinks::forget();

    expect(menuLabels(MenuLocation::Header))->not->toContain('سینره');
});

it('renders the menus on every page: header with icons, footer columns and the phone menu', function (): void {
    MenuItem::factory()->external()->create([MenuItem::COLUMN_MENU_ID => menuOf(MenuLocation::Footer2)->getId(), MenuItem::COLUMN_TITLE => 'اینستاگرام']);

    $this->get(route('faq'))
        ->assertOk()
        ->assertSeeInOrder(['همه کالاها', 'برندها', 'تماس با ما'])
        ->assertSee(['راهنمای خرید', 'فروشگاه', 'قوانین', 'aria-controls="site-menu"'], false)
        ->assertSeeInOrder(['href="https://instagram.com/hutana"', 'target="_blank" rel="noopener"', 'اینستاگرام'], false);
});

it('leaves «پیشنهادهای لحظه‌ای» out of the header and phone menus while no flash deal is live', function (): void {
    MenuItem::factory()->create([MenuItem::COLUMN_TITLE => 'پیشنهادهای لحظه‌ای', MenuItem::COLUMN_LINK_TYPE => LinkType::Deals]);
    FlashDeal::factory()->ended()->create();
    FlashDeal::factory()->upcoming()->create();

    expect(menuLabels(MenuLocation::Header))->not->toContain('پیشنهادهای لحظه‌ای')
        ->and(menuLabels(MenuLocation::Mobile))->not->toContain('پیشنهادهای لحظه‌ای');
    $this->get(route('faq'))->assertOk()->assertDontSee('پیشنهادهای لحظه‌ای');

    // Cached menus show it as soon as a deal starts.
    FlashDeal::factory()->create();

    expect(menuLabels(MenuLocation::Header))->toContain('پیشنهادهای لحظه‌ای')
        ->and(menuLabels(MenuLocation::Mobile))->toContain('پیشنهادهای لحظه‌ای');
});

it('shows the live deals\' countdown beside «پیشنهادهای لحظه‌ای» in the phone menu, only while a deal is live', function (): void {
    FlashDeal::factory()->ended()->create();

    $this->get(route('faq'))->assertOk()->assertDontSee('x-data="countdown(', false);

    $deal = FlashDeal::factory()->create([FlashDeal::COLUMN_ENDS_AT => now()->addHours(5)->startOfSecond()]);

    $this->get(route('faq'))
        ->assertOk()
        ->assertSeeInOrder(['پیشنهادهای لحظه‌ای', 'x-data="countdown(', $deal->getEndsAt()->toIso8601String()], false);
});

describe('admin', function (): void {
    beforeEach(function (): void {
        Filament::setCurrentPanel('admin');
        $this->seed(RolesSeeder::class);
        $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::ContentEditor)->create(), 'admin');
    });

    it('adds a link with an icon to the end of a menu, pointing at a picked page', function (): void {
        $menu = menuOf(MenuLocation::Header);
        $terms = Page::query()->where(Page::COLUMN_SLUG, 'terms')->sole();
        $terms->setIsActive(true)->save();

        livewire(MenuItemsRelationManager::class, ['ownerRecord' => $menu, 'pageClass' => EditMenu::class])
            ->callAction(TestAction::make(CreateAction::class)->table(), [
                MenuItem::COLUMN_TITLE => 'قوانین',
                MenuItem::COLUMN_ICON => MenuIcon::Document->value,
                MenuItem::COLUMN_LINK_TYPE => LinkType::Page->value,
                'link_page_id' => $terms->getId(),
            ])
            ->assertHasNoFormErrors();

        $links = app(MenuLinks::class)->for(MenuLocation::Header)['links'];

        expect(end($links))->toBe(['label' => 'قوانین', 'href' => $terms->url(), 'icon' => 'document-text', 'newTab' => false, 'brands' => false, 'deals' => false]);
    });

    it('reorders a menu by drag and drop', function (): void {
        $menu = menuOf(MenuLocation::Header);
        $ids = $menu->items()->pluck('id')->all();

        livewire(MenuItemsRelationManager::class, ['ownerRecord' => $menu, 'pageClass' => EditMenu::class])
            ->call('reorderTable', array_reverse($ids));

        expect(menuLabels(MenuLocation::Header))->toBe(['تماس با ما', 'خرید بر اساس نیاز', 'برندها', 'همه کالاها']);
    });

    it('renames a footer column', function (): void {
        livewire(EditMenu::class, ['record' => menuOf(MenuLocation::Footer3)->getId()])
            ->fillForm([Menu::COLUMN_TITLE => 'قوانین و مقررات'])
            ->call('save')
            ->assertHasNoFormErrors();

        expect(app(MenuLinks::class)->for(MenuLocation::Footer3)['title'])->toBe('قوانین و مقررات');
    });

    it('keeps the menus from operators', function (): void {
        $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::Operator)->create(), 'admin')
            ->get(MenuResource::getUrl('index'))
            ->assertForbidden();
    });
});
