<?php

declare(strict_types=1);

use App\Modules\Content\Enums\WaitlistSource;
use App\Modules\Content\Filament\Resources\WaitlistEntries\Pages\ListWaitlistEntries;
use App\Modules\Content\Filament\Resources\WaitlistEntries\WaitlistEntryResource;
use App\Modules\Content\Models\WaitlistEntry;
use App\Modules\Identity\Database\Seeders\RolesSeeder;
use App\Modules\Identity\Enums\AdminRole;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Identity\Models\Customer;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\RateLimiter;

use function Pest\Livewire\livewire;

/*
| The waiting list before launch (owner, 2026-12-12): name and mobile, one row per mobile, from the cart or /waitlist;
| 3 sign-ups every 10 minutes per IP; listed read-only for staff in «لیست انتظار».
*/

beforeEach(function (): void {
    RateLimiter::clear('waitlist:ip:127.0.0.1');
    config(['payments.checkout_enabled' => false]);
});

it('saves the name and the normalised mobile, with where they joined', function (): void {
    livewire('content::waitlist-form', ['source' => 'cart'])
        ->set('form.name', '<b>مریم</b> احمدی')
        ->set('form.mobile', '۰۹۱۲ ۱۱۱ ۲۲۳۳')
        ->call('join')
        ->assertHasNoErrors()
        ->assertSet('joined', true)
        ->assertSee('در لیست انتظار ثبت شدید');

    expect(WaitlistEntry::query()->sole())
        ->getName()->toBe('مریم احمدی')
        ->getMobile()->toBe('09121112233')
        ->getSource()->toBe(WaitlistSource::Cart)
        ->getCustomerId()->toBeNull()
        ->getNotifiedAt()->toBeNull();
});

it('keeps one row per mobile, updating the name and keeping where they first joined', function (): void {
    WaitlistEntry::factory()->create([WaitlistEntry::COLUMN_MOBILE => '09121112233', WaitlistEntry::COLUMN_NAME => 'مریم']);

    livewire('content::waitlist-form', ['source' => 'page'])
        ->set('form.name', 'مریم احمدی')
        ->set('form.mobile', '09121112233')
        ->call('join')
        ->assertHasNoErrors();

    expect(WaitlistEntry::query()->sole())
        ->getName()->toBe('مریم احمدی')
        ->getSource()->toBe(WaitlistSource::Cart);
});

it('fills in a signed-in customer\'s name and mobile and links the entry to them', function (): void {
    $customer = Customer::factory()->create([Customer::COLUMN_FIRST_NAME => 'علی', Customer::COLUMN_LAST_NAME => 'رضایی', Customer::COLUMN_MOBILE => '09351234567']);
    $this->actingAs($customer, 'customer');

    livewire('content::waitlist-form')
        ->assertSet('form.name', 'علی رضایی')
        ->assertSet('form.mobile', '09351234567')
        ->call('join')
        ->assertHasNoErrors();

    expect(WaitlistEntry::query()->sole())
        ->getCustomerId()->toBe($customer->getId())
        ->getSource()->toBe(WaitlistSource::Page);
});

it('asks for a name and a valid Iranian mobile', function (): void {
    livewire('content::waitlist-form')
        ->set('form.name', '')
        ->set('form.mobile', '12345')
        ->call('join')
        ->assertHasErrors(['form.name' => 'required', 'form.mobile']);

    expect(WaitlistEntry::query()->count())->toBe(0);
});

it('refuses a fourth sign-up from one IP within 10 minutes', function (): void {
    foreach (['09121110001', '09121110002', '09121110003'] as $mobile) {
        livewire('content::waitlist-form')->set('form.name', 'مهمان')->set('form.mobile', $mobile)->call('join')->assertHasNoErrors();
    }

    livewire('content::waitlist-form')
        ->set('form.name', 'مهمان')
        ->set('form.mobile', '09121110004')
        ->call('join')
        ->assertHasErrors('form.mobile');

    expect(WaitlistEntry::query()->count())->toBe(3);
});

it('shows /waitlist and the banner leading to it while checkout is closed, and neither once it opens', function (): void {
    $this->get(route('waitlist'))
        ->assertOk()
        ->assertSee('لیست انتظار')
        ->assertSee('noindex', false);
    $this->get(route('contact'))->assertSee('عضو لیست انتظار شوید');

    config(['payments.checkout_enabled' => true]);

    livewire('content::waitlist-page')->assertRedirect(route('home'));
    $this->get(route('contact'))->assertDontSee('عضو لیست انتظار شوید');
});

describe('admin', function (): void {
    beforeEach(function (): void {
        Filament::setCurrentPanel('admin');
        $this->seed(RolesSeeder::class);
    });

    it('lists the waiting list for operators, with the total on the menu', function (): void {
        $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::Operator)->create(), 'admin');
        $entries = WaitlistEntry::factory()->count(2)->create();

        expect(WaitlistEntryResource::getNavigationBadge())->toBe('۲');

        livewire(ListWaitlistEntries::class)->assertCanSeeTableRecords($entries);
    });

    it('keeps the waiting list from an admin without a role', function (): void {
        $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->create(), 'admin')
            ->get(WaitlistEntryResource::getUrl('index'))
            ->assertForbidden();
    });
});
