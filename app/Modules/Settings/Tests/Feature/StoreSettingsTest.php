<?php

declare(strict_types=1);

use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Content\Models\Page;
use App\Modules\Identity\Database\Seeders\RolesSeeder;
use App\Modules\Identity\Enums\AdminRole;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Settings\Actions\SaveStoreSettings;
use App\Modules\Settings\Enums\SocialPlatform;
use App\Modules\Settings\Filament\Pages\StoreSettingsPage;
use App\Modules\Settings\Queries\StoreSettings;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
    $this->seed(RolesSeeder::class);
});

it('uses the defaults until the admin saves, then the saved values, typed in toman', function (): void {
    $settings = app(StoreSettings::class);
    $before = [$settings->maxQuantityPerOrder(), $settings->freeShippingThreshold(), $settings->shippingHandlingFee(), $settings->shippingEstimateTehranKaraj(), $settings->shippingEstimateOtherCities()];
    $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->superAdmin()->create(), 'admin');

    livewire(StoreSettingsPage::class)
        ->fillForm(['max_quantity_per_order' => 4, 'free_shipping_threshold' => '750,000', 'shipping_handling_fee' => '20,000', 'shipping_estimate_tehran_karaj' => '60,000', 'shipping_estimate_other_cities' => '90,000'])
        ->call('save')
        ->assertNotified('تنظیمات ذخیره شد.');

    expect($before)->toBe([10, 5_000_000, 0, 0, 0])
        ->and([$settings->maxQuantityPerOrder(), $settings->freeShippingThreshold(), $settings->shippingHandlingFee(), $settings->shippingEstimateTehranKaraj(), $settings->shippingEstimateOtherCities()])->toBe([4, 7_500_000, 200_000, 600_000, 900_000]);
});

it('saves the WhatsApp number normalised, refuses one that is not a mobile and builds the chat link', function (): void {
    $settings = app(StoreSettings::class);
    $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->superAdmin()->create(), 'admin');

    livewire(StoreSettingsPage::class)->fillForm(['whatsapp_number' => '021445566'])->call('save')->assertHasFormErrors(['whatsapp_number']);
    $before = $settings->whatsAppChatUrl('سلام');
    livewire(StoreSettingsPage::class)->fillForm(['whatsapp_number' => '۰۹۱۲ ۳۴۵ ۶۷۸۹'])->call('save')->assertHasNoFormErrors();

    expect($before)->toBeNull()
        ->and($settings->whatsAppNumber())->toBe('09123456789')
        ->and($settings->whatsAppChatUrl('سلام'))->toBe('https://wa.me/989123456789?text='.rawurlencode('سلام'));
});

it('saves the removal countdown between 0 and 10 seconds', function (): void {
    $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->superAdmin()->create(), 'admin');
    $before = app(StoreSettings::class)->removalDelaySeconds();

    livewire(StoreSettingsPage::class)->fillForm(['removal_delay_seconds' => 11])->call('save')->assertHasFormErrors(['removal_delay_seconds']);
    livewire(StoreSettingsPage::class)->fillForm(['removal_delay_seconds' => 0])->call('save')->assertHasNoFormErrors();

    expect($before)->toBe(3)->and(app(StoreSettings::class)->removalDelaySeconds())->toBe(0);
});

it('saves the expiry guarantee between 1 and 60 months, 6 until saved', function (): void {
    $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->superAdmin()->create(), 'admin');
    $before = app(StoreSettings::class)->expiryGuaranteeMonths();

    livewire(StoreSettingsPage::class)->fillForm(['expiry_guarantee_months' => 0])->call('save')->assertHasFormErrors(['expiry_guarantee_months']);
    livewire(StoreSettingsPage::class)->fillForm(['expiry_guarantee_months' => 8])->call('save')->assertHasNoFormErrors();

    expect($before)->toBe(6)->and(app(StoreSettings::class)->expiryGuaranteeMonths())->toBe(8);
});

it('saves the categories and brands pinned to the search panel in the order picked, at most 8', function (): void {
    $settings = app(StoreSettings::class);
    $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->superAdmin()->create(), 'admin');
    [$first, $second] = Category::factory()->count(2)->create()->all();
    $brand = Brand::factory()->create();

    livewire(StoreSettingsPage::class)
        ->fillForm(['search_category_ids' => [$second->getId(), $first->getId()], 'search_brand_ids' => [$brand->getId()]])
        ->call('save')
        ->assertHasNoFormErrors();
    livewire(StoreSettingsPage::class)
        ->fillForm(['search_brand_ids' => Brand::factory()->count(9)->create()->map->getId()->all()])
        ->call('save')
        ->assertHasFormErrors(['search_brand_ids']);

    expect($settings->searchCategoryIds())->toBe([$second->getId(), $first->getId()])
        ->and($settings->searchBrandIds())->toBe([$brand->getId()]);
});

it('saves the Telegram username from «@name» or a t.me link and refuses an invalid one', function (string $typed, ?string $saved): void {
    $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->superAdmin()->create(), 'admin');

    $page = livewire(StoreSettingsPage::class)->fillForm(['telegram_username' => $typed])->call('save');

    $saved === null ? $page->assertHasFormErrors(['telegram_username']) : $page->assertHasNoFormErrors();
    expect(app(StoreSettings::class)->telegramUsername())->toBe($saved);
})->with([
    'at sign' => ['@pharmacy_support', 'pharmacy_support'],
    'link' => ['https://t.me/pharmacy_support', 'pharmacy_support'],
    'too short' => ['abc', null],
    'persian' => ['فروشگاه', null],
]);

it('shows the free-shipping amount in the announcement bar, and nothing when it is 0', function (): void {
    $this->get('/')->assertSee('ارسال رایگان برای سفارش‌های بالای ۵۰۰٬۰۰۰ تومان');

    app(SaveStoreSettings::class)([StoreSettings::FREE_SHIPPING_THRESHOLD => 0]);

    $this->get('/')->assertDontSee('ارسال رایگان برای سفارش‌های بالای');
});

it('keeps content editors off the settings page', function (): void {
    $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::ContentEditor)->create(), 'admin')
        ->get(StoreSettingsPage::getUrl())
        ->assertForbidden();
});

it('shows the saved contact details and social links in the footer and on the contact page', function (): void {
    $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->superAdmin()->create(), 'admin');
    $this->get(route('faq'))->assertDontSee('ارتباط با ما');

    livewire(StoreSettingsPage::class)
        ->fillForm([
            'phone' => '۰۲۱-۸۸۷۷۶۶۵۵',
            'email' => 'Info@Hutana.ir',
            'working_hours' => 'شنبه تا پنجشنبه، ۹ تا ۱۷',
            'address' => 'تهران، خیابان ولیعصر',
            'social_links' => [
                ['platform' => SocialPlatform::Telegram->value, 'url' => 'https://t.me/hutana'],
                ['platform' => SocialPlatform::Instagram->value, 'url' => 'https://instagram.com/hutana'],
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $settings = app(StoreSettings::class);

    expect($settings->phoneUrl())->toBe('tel:02188776655')
        ->and($settings->email())->toBe('info@hutana.ir')
        ->and(array_column($settings->socialLinks(), 'url'))->toBe(['https://t.me/hutana', 'https://instagram.com/hutana']);

    $this->get(route('faq'))
        ->assertOk()
        ->assertSeeInOrder(['ارتباط با ما', 'href="tel:02188776655"', 'mailto:info@hutana.ir', 'شنبه تا پنجشنبه، ۹ تا ۱۷', 'تهران، خیابان ولیعصر', 'aria-label="تلگرام"', 'aria-label="اینستاگرام"'], false);
    $this->get(route('contact'))->assertSee(['۰۲۱-۸۸۷۷۶۶۵۵', 'info@hutana.ir', 'شنبه تا پنجشنبه، ۹ تا ۱۷']);
});

it('takes social links only as https addresses', function (): void {
    $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->superAdmin()->create(), 'admin');

    livewire(StoreSettingsPage::class)
        ->fillForm(['social_links' => [['platform' => SocialPlatform::Instagram->value, 'url' => 'javascript:alert(1)']]])
        ->call('save')
        ->assertHasFormErrors();

    expect(app(StoreSettings::class)->socialLinks())->toBe([]);
});

it('links the sign-in page to the pages picked for the rules and privacy, else to «terms» and «privacy»', function (): void {
    $slugPage = fn (string $slug): Page => Page::query()->where(Page::COLUMN_SLUG, $slug)->first() ?? Page::factory()->create([Page::COLUMN_SLUG => $slug]);
    $terms = $slugPage('terms')->setIsActive(true);
    $terms->save();
    $slugPage('privacy')->setIsActive(false)->save();

    // Nothing picked: the «terms» page, and plain text for «privacy» while it is unpublished.
    $this->get(route('login'))->assertOk()
        ->assertSee('<a href="'.$terms->url().'"', false)
        ->assertSee('حریم خصوصی')
        ->assertDontSee(route('pages.show', 'privacy'), false);

    $rules = Page::factory()->create([Page::COLUMN_TITLE => 'قوانین فروش', Page::COLUMN_SLUG => 'sales-rules']);
    $privacy = Page::factory()->create([Page::COLUMN_TITLE => 'حریم شخصی', Page::COLUMN_SLUG => 'personal-data']);
    $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->superAdmin()->create(), 'admin');

    livewire(StoreSettingsPage::class)
        ->fillForm(['terms_page_id' => $rules->getId(), 'privacy_page_id' => $privacy->getId()])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(StoreSettings::class)->pageId(StoreSettings::TERMS_PAGE_ID))->toBe($rules->getId());
    livewire(StoreSettingsPage::class)->assertSchemaStateSet(['terms_page_id' => $rules->getId(), 'privacy_page_id' => $privacy->getId()]);

    $this->get(route('login'))->assertOk()
        ->assertSee('<a href="'.$rules->url().'"', false)
        ->assertSee('<a href="'.$privacy->url().'"', false)
        ->assertDontSee('<a href="'.$terms->url().'"', false);
});

it('saves the comma-separated «اعلان سفارش» mobiles normalised and refuses one that is not a mobile', function (): void {
    $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->superAdmin()->create(), 'admin');

    livewire(StoreSettingsPage::class)->fillForm(['order_notify_mobiles' => '09121110000, 021445566'])->call('save')->assertHasFormErrors(['order_notify_mobiles']);
    livewire(StoreSettingsPage::class)->fillForm(['order_notify_mobiles' => '۰۹۱۲ ۱۱۱ ۰۰۰۰، 09352220000, 09121110000'])->call('save')->assertHasNoFormErrors();

    expect(app(StoreSettings::class)->orderNotifyMobiles())->toBe(['09121110000', '09352220000']);
    livewire(StoreSettingsPage::class)->assertFormSet(['order_notify_mobiles' => '09121110000, 09352220000']);
});
