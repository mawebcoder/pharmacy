<?php

declare(strict_types=1);

namespace App\Modules\Content\Database\Seeders;

use App\Modules\Content\Enums\LinkType;
use App\Modules\Content\Enums\MenuIcon;
use App\Modules\Content\Enums\MenuLocation;
use App\Modules\Content\Models\Menu;
use App\Modules\Content\Models\MenuItem;
use App\Modules\Content\Models\Page;
use Illuminate\Database\Seeder;

/**
 * The site menus with their starting links (roadmap S29, S30; owner 2026-11-17): the header links beside «دسته‌بندی
 * کالاها», the three footer columns and the phone and tablet menu. Page links point at DraftPagesSeeder's pages (run
 * it first); pages still in draft stay hidden until published. A menu that already exists is left as the admin made
 * it, so running it again changes nothing, except that a header or phone menu without «خرید بر اساس نیاز» gets it once,
 * and the first footer column without «مجلهٔ سلامت» gets it once (owner, 2026-12-15).
 */
final class MenusSeeder extends Seeder
{
    private const string GUIDES_TITLE = 'مجلهٔ سلامت';

    public function run(): void
    {
        $pages = Page::query()->pluck(Page::COLUMN_ID, Page::COLUMN_SLUG);
        $page = fn (string $title, string $slug, ?MenuIcon $icon = null): array => [$title, $icon, LinkType::Page, $pages[$slug] ?? null];
        $site = fn (string $title, LinkType $type, ?MenuIcon $icon = null): array => [$title, $icon, $type, null];

        $menus = [
            [MenuLocation::Header, null, [
                $site('همه کالاها', LinkType::AllProducts, MenuIcon::Grid),
                $site('برندها', LinkType::BrandsList, MenuIcon::Tag),
                $site('خرید بر اساس نیاز', LinkType::NeedsList, MenuIcon::Sparkles),
                $page('درباره ما', 'about', MenuIcon::Info),
                $site('تماس با ما', LinkType::Contact, MenuIcon::Phone),
            ]],
            [MenuLocation::Footer1, 'راهنمای خرید', [
                $page('شیوه‌های ارسال', 'shipping'),
                $page('روش‌های پرداخت', 'payment-methods'),
                $page('بازگشت کالا', 'returns'),
                $site('پرسش‌های متداول', LinkType::Faq),
                $site(self::GUIDES_TITLE, LinkType::Guides),
            ]],
            [MenuLocation::Footer2, 'فروشگاه', [
                $page('درباره ما', 'about'),
                $page('مجوزها', 'licenses'),
                $site('داروساز مسئول', LinkType::Pharmacist),
                $site('تماس با ما', LinkType::Contact),
            ]],
            [MenuLocation::Footer3, 'قوانین', [
                $page('شرایط استفاده', 'terms'),
                $page('حریم خصوصی', 'privacy'),
                $site('پیگیری سفارش', LinkType::TrackOrder),
            ]],
            [MenuLocation::Mobile, null, [
                $site('همه کالاها', LinkType::AllProducts, MenuIcon::Grid),
                $site('برندها', LinkType::BrandsList, MenuIcon::Tag),
                $site('خرید بر اساس نیاز', LinkType::NeedsList, MenuIcon::Sparkles),
                $site('پیشنهادهای لحظه‌ای', LinkType::Deals, MenuIcon::Bolt),
                $site('پیگیری سفارش', LinkType::TrackOrder, MenuIcon::Truck),
                $site('پرسش‌های متداول', LinkType::Faq, MenuIcon::Question),
                $page('درباره ما', 'about', MenuIcon::Info),
                $site('تماس با ما', LinkType::Contact, MenuIcon::Phone),
            ]],
        ];

        // The second footer column was «داروخانه» until the shop stopped calling itself one (owner, 2026-11-30); a title
        // the admin changed since is left alone.
        Menu::query()->where(Menu::COLUMN_LOCATION, MenuLocation::Footer2)->where(Menu::COLUMN_TITLE, 'داروخانه')->first()?->setTitle('فروشگاه')->save();

        foreach ([MenuLocation::Header, MenuLocation::Mobile] as $location) {
            $this->addNeedsLink($location);
        }

        $this->addGuidesLink();

        foreach ($menus as [$location, $title, $items]) {
            if (Menu::query()->where(Menu::COLUMN_LOCATION, $location)->exists()) {
                continue;
            }

            $menu = (new Menu)->setLocation($location)->setTitle($title);
            $menu->save();
            $sort = 0;

            foreach ($items as [$itemTitle, $icon, $type, $linkId]) {
                if ($type === LinkType::Page && $linkId === null) {
                    continue;
                }

                (new MenuItem)
                    ->setMenuId($menu->getId())
                    ->setTitle($itemTitle)
                    ->setIcon($icon)
                    ->setLinkType($type)
                    ->setLinkId($linkId === null ? null : (int) $linkId)
                    ->setSort(++$sort)
                    ->setIsActive(true)
                    ->save();
            }
        }
    }

    /**
     * «مجلهٔ سلامت» joins the first footer column built before it (owner, 2026-12-15), at its end. A column that already
     * has the item, even switched off, keeps it as the admin left it, except that the old title «راهنماها» becomes
     * «مجلهٔ سلامت» (owner, 2026-12-23).
     */
    private function addGuidesLink(): void
    {
        $menu = Menu::query()->where(Menu::COLUMN_LOCATION, MenuLocation::Footer1)->first();

        if (! $menu instanceof Menu) {
            return;
        }

        $item = $menu->items()->where(MenuItem::COLUMN_LINK_TYPE, LinkType::Guides)->first();

        if ($item instanceof MenuItem) {
            if ($item->getTitle() === 'راهنماها') {
                $item->setTitle(self::GUIDES_TITLE)->save();
            }

            return;
        }

        (new MenuItem)
            ->setMenuId($menu->getId())
            ->setTitle(self::GUIDES_TITLE)
            ->setLinkType(LinkType::Guides)
            ->setSort((int) $menu->items()->max(MenuItem::COLUMN_SORT) + 1)
            ->setIsActive(true)
            ->save();
    }

    /**
     * «خرید بر اساس نیاز» joins a header or phone menu built before it (owner, 2026-12-14), right after «برندها» (else
     * last). A menu that already has the item, even switched off, keeps it as the admin left it.
     */
    private function addNeedsLink(MenuLocation $location): void
    {
        $menu = Menu::query()->where(Menu::COLUMN_LOCATION, $location)->first();

        if (! $menu instanceof Menu || $menu->items()->where(MenuItem::COLUMN_LINK_TYPE, LinkType::NeedsList)->exists()) {
            return;
        }

        $brands = $menu->items()->where(MenuItem::COLUMN_LINK_TYPE, LinkType::BrandsList)->first();
        $sort = $brands instanceof MenuItem ? $brands->getSort() + 1 : (int) $menu->items()->max(MenuItem::COLUMN_SORT) + 1;

        foreach ($menu->items()->where(MenuItem::COLUMN_SORT, '>=', $sort)->get() as $later) {
            $later->setSort($later->getSort() + 1)->save();
        }

        (new MenuItem)
            ->setMenuId($menu->getId())
            ->setTitle('خرید بر اساس نیاز')
            ->setIcon(MenuIcon::Sparkles)
            ->setLinkType(LinkType::NeedsList)
            ->setSort($sort)
            ->setIsActive(true)
            ->save();
    }
}
