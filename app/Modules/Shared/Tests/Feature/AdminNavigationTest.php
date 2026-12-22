<?php

declare(strict_types=1);

use App\Modules\Identity\Database\Seeders\RolesSeeder;
use App\Modules\Identity\Enums\AdminRole;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Orders\Models\Order;
use App\Modules\Shared\Support\AdminNavigation;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Illuminate\Contracts\Support\Htmlable;

/*
| The admin sidebar's sub-groups (owner, 2026-12-10): inside each group, pages sit under headers (AdminNavigation) that
| have no page of their own; a header shows only while the admin can open one of its pages, and opens and closes its
| pages, collapsed unless it holds the page being viewed (owner, 2026-12-12).
*/

/**
 * Each header of the sidebar the signed-in admin sees, with the labels of its pages.
 *
 * @return array<string, list<string>>
 */
function sidebarHeaders(): array
{
    $headers = [];

    foreach (Filament::getPanel('admin')->getNavigation() as $group) {
        foreach ($group->getItems() as $item) {
            $children = collect($item->getChildItems());

            if ($children->isNotEmpty()) {
                $headers[(string) $item->getLabel()] = $children->map(fn (NavigationItem $child): string => (string) $child->getLabel())->values()->all();
            }
        }
    }

    return $headers;
}

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
    $this->seed(RolesSeeder::class);
});

it('shows a super admin every page under its header, marketing grouped by Google tool', function (): void {
    $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::SuperAdmin)->create(), 'admin');

    $headers = sidebarHeaders();

    expect($headers)->toHaveKeys(array_map(fn (NavigationItem $header): string => (string) $header->getLabel(), AdminNavigation::headers()))
        ->and($headers[AdminNavigation::MARKETING_SEARCH_CONSOLE])->toBe(['نمای کلی', 'کلمات کلیدی', 'صفحات و فرصت‌ها', 'ایندکس و نقشهٔ سایت', 'بخش‌بندی'])
        ->and($headers[AdminNavigation::MARKETING_ANALYTICS])->toBe(['نمای کلی آنالیتیکس', 'منابع ورودی', 'صفحه‌ها و ورودها', 'محصولات و فروش', 'قیف خرید', 'رویدادهای دریافتی', 'مخاطبان و دستگاه‌ها', 'فیلتر، جستجو و گفت‌وگو', 'آنالیتیکس و نرخ تبدیل', 'رویدادهای آنالیتیکس', 'پیشنهاد رویدادها'])
        ->and($headers[AdminNavigation::MARKETING_TRENDS])->toBe(['روندهای گوگل'])
        ->and($headers[AdminNavigation::MARKETING_AI])->toBe(['دیده‌شدن در هوش مصنوعی'])
        ->and($headers[AdminNavigation::MARKETING_INTERNAL_LINKS])->toBe(['لینک‌سازی داخلی'])
        ->and($headers[AdminNavigation::MARKETING_CONTENT])->toBe(['راهنماهای آموزشی', 'پیشنهاد راهنماها'])
        ->and($headers[AdminNavigation::MARKETING_TAG_MANAGER])->toBe(['کانتینر زنده', 'کانتینر تگ منیجر', 'تغییرات تگ منیجر'])
        ->and($headers[AdminNavigation::CATALOG_TAXONOMY])->toBe(['دسته‌بندی‌ها', 'زیردسته‌ها', 'برندها'])
        ->and($headers[AdminNavigation::SYSTEM_ACCESS])->toContain('مدیران', 'نقش‌ها');
});

it('hides a header when the admin can open none of its pages', function (): void {
    $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::ContentEditor)->create(), 'admin');

    $headers = sidebarHeaders();

    expect($headers)->toHaveKeys([AdminNavigation::CATALOG_PRODUCTS, AdminNavigation::CONTENT_HOME])
        ->not->toHaveKeys([AdminNavigation::MARKETING_SEARCH_CONSOLE, AdminNavigation::MARKETING_ANALYTICS, AdminNavigation::SYSTEM_ACCESS, AdminNavigation::SYSTEM_LOGS]);
});

it('draws every header collapsed except the one holding the page being viewed', function (): void {
    $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::SuperAdmin)->create(), 'admin');

    $html = $this->get('/admin/marketing/suggestions')->assertOk()->getContent();

    expect(substr_count($html, 'x-data="{ isOpen: true }"'))->toBe(1)
        ->and(substr_count($html, 'x-data="{ isOpen: false }"'))->toBe(count(AdminNavigation::headers()) - 1)
        ->and($html)->toContain('x-on:click.prevent="isOpen = ! isOpen"');
});

it('shows a red count of paid orders on the «فروش» group', function (): void {
    $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::SuperAdmin)->create(), 'admin');
    Order::factory()->paid()->count(2)->create();
    Order::factory()->create();

    $sales = collect(Filament::getPanel('admin')->getNavigation())
        ->first(fn (NavigationGroup $group): bool => str_starts_with(strip_tags((string) ($group->getLabel() instanceof Htmlable ? $group->getLabel()->toHtml() : $group->getLabel())), 'فروش'));

    expect($sales->getLabel())->toBeInstanceOf(Htmlable::class)
        ->and($sales->getLabel()->toHtml())->toContain('fi-color-danger')->toContain('۲');
});

it('shows the «فروش» group without a count when no order is waiting', function (): void {
    $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::SuperAdmin)->create(), 'admin');
    Order::factory()->create();

    $labels = collect(Filament::getPanel('admin')->getNavigation())->map(fn (NavigationGroup $group): mixed => $group->getLabel());

    expect($labels)->toContain('فروش');
});
