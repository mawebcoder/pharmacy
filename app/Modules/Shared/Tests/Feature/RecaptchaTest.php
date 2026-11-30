<?php

declare(strict_types=1);

use App\Modules\Content\Enums\ContactSubject;
use App\Modules\Content\Models\ContactMessage;
use App\Modules\Identity\Database\Seeders\RolesSeeder;
use App\Modules\Identity\Livewire\LoginPage;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Notifications\Jobs\SendSmsJob;
use App\Modules\Orders\Livewire\TrackOrder;
use App\Modules\Settings\Actions\SaveStoreSettings;
use App\Modules\Settings\Filament\Pages\StoreSettingsPage;
use App\Modules\Settings\Queries\StoreSettings;
use App\Modules\Shared\Exceptions\RecaptchaRefused;
use App\Modules\Shared\Support\Recaptcha;
use Filament\Facades\Filament;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;

use function Pest\Livewire\livewire;

/*
| Google reCAPTCHA v3 on the public forms (owner, 2026-11-30): on when the admin switches it on and both keys are set;
| a low score, another form's token or another site's token is refused; Google unreachable lets the form through; a form
| without a token goes through 3 times an hour per IP and form.
*/

const RECAPTCHA_VERIFY_URL = 'https://www.google.com/recaptcha/api/siteverify';

/**
 * Turns reCAPTCHA on with test keys and makes Google answer $answer (merged over a passing answer for «login»).
 *
 * @param  array<string, mixed>  $answer
 */
function fakeRecaptcha(array $answer = []): void
{
    config(['services.recaptcha.site_key' => 'test-site-key', 'services.recaptcha.secret_key' => 'test-secret-key', 'app.url' => 'https://hutana.ir']);
    app(SaveStoreSettings::class)([StoreSettings::RECAPTCHA_ENABLED => true]);

    Http::fake([RECAPTCHA_VERIFY_URL => Http::response([
        'success' => true,
        'score' => 0.9,
        'action' => Recaptcha::ACTION_LOGIN,
        'hostname' => 'hutana.ir',
        ...$answer,
    ])]);
}

beforeEach(function (): void {
    Queue::fake();
    RateLimiter::clear('otp:mobile-day:09123456789');
    RateLimiter::clear('otp:ip:127.0.0.1');
    RateLimiter::clear('contact:ip:127.0.0.1');
    RateLimiter::clear('track-order:127.0.0.1');

    foreach ([Recaptcha::ACTION_LOGIN, Recaptcha::ACTION_CONTACT, Recaptcha::ACTION_TRACK_ORDER] as $action) {
        RateLimiter::clear('recaptcha:no-token:'.$action.':127.0.0.1');
    }
});

it('lets a person through and sends Google the secret, the token and the IP', function (): void {
    fakeRecaptcha(['hostname' => 'www.hutana.ir']);

    app(Recaptcha::class)->verify('good-token', Recaptcha::ACTION_LOGIN, '10.0.0.1');

    Http::assertSent(fn (Request $request): bool => $request->url() === RECAPTCHA_VERIFY_URL
        && $request['secret'] === 'test-secret-key'
        && $request['response'] === 'good-token'
        && $request['remoteip'] === '10.0.0.1');
});

it('refuses a low score, another form\'s token, another site\'s token and an invalid token', function (array $answer): void {
    fakeRecaptcha($answer);

    expect(fn () => app(Recaptcha::class)->verify('token', Recaptcha::ACTION_LOGIN, '10.0.0.1'))
        ->toThrow(RecaptchaRefused::class, 'درخواست شما خودکار به نظر رسید');
})->with([
    'low score' => [['score' => 0.3]],
    'wrong action' => [['action' => Recaptcha::ACTION_CONTACT]],
    'wrong hostname' => [['hostname' => 'evil.example']],
    'invalid token' => [['success' => false, 'error-codes' => ['timeout-or-duplicate']]],
]);

it('lets the form through when Google cannot be reached or answers with an error', function (Closure $answer): void {
    fakeRecaptcha();
    Http::fake([RECAPTCHA_VERIFY_URL => $answer]);

    app(Recaptcha::class)->verify('token', Recaptcha::ACTION_LOGIN, '10.0.0.1');

    expect(true)->toBeTrue();
})->with([
    'unreachable' => [fn () => fn () => throw new ConnectionException('timed out')],
    'server error' => [fn () => fn () => Http::response('', 503)],
]);

it('lets 3 forms an hour through without a token per IP and form, then refuses', function (): void {
    fakeRecaptcha();
    $recaptcha = app(Recaptcha::class);

    foreach (range(1, 3) as $_) {
        $recaptcha->verify('', Recaptcha::ACTION_LOGIN, '127.0.0.1');
    }

    expect(fn () => $recaptcha->verify(null, Recaptcha::ACTION_LOGIN, '127.0.0.1'))
        ->toThrow(RecaptchaRefused::class, 'بررسی امنیتی مرورگر شما انجام نشد');

    $recaptcha->verify('', Recaptcha::ACTION_CONTACT, '127.0.0.1');
    Http::assertNothingSent();
});

it('stays off, without calling Google, until the admin switches it on and both keys are set', function (bool $switchedOn, ?string $secret): void {
    config(['services.recaptcha.site_key' => 'test-site-key', 'services.recaptcha.secret_key' => $secret]);
    app(SaveStoreSettings::class)([StoreSettings::RECAPTCHA_ENABLED => $switchedOn]);
    Http::fake();

    $recaptcha = app(Recaptcha::class);
    $recaptcha->verify('', Recaptcha::ACTION_LOGIN, '127.0.0.1');
    $recaptcha->verify('token', Recaptcha::ACTION_LOGIN, '127.0.0.1');

    expect($recaptcha->isEnabled())->toBeFalse()->and($recaptcha->siteKey())->toBeNull();
    Http::assertNothingSent();
    $this->get(route('login'))->assertOk()->assertDontSee('recaptcha-site-key');
})->with([
    'switched off' => [false, 'test-secret-key'],
    'no secret key' => [true, null],
]);

it('lets the admin switch reCAPTCHA on in the store settings', function (): void {
    Filament::setCurrentPanel('admin');
    $this->seed(RolesSeeder::class);
    $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->superAdmin()->create(), 'admin');

    livewire(StoreSettingsPage::class)
        ->assertFormSet(['recaptcha_enabled' => false])
        ->fillForm(['recaptcha_enabled' => true])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(StoreSettings::class)->recaptchaEnabled())->toBeTrue();
});

it('puts the site key on the page once on, for the browser', function (): void {
    fakeRecaptcha();

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('<meta name="recaptcha-site-key" content="test-site-key">', false)
        ->assertSee('https://www.recaptcha.net/recaptcha/api.js')
        ->assertSee('این فرم با reCAPTCHA گوگل محافظت می‌شود');
});

it('sends no sign-in SMS, first or again, when the score is low', function (): void {
    fakeRecaptcha(['score' => 0.1]);

    livewire(LoginPage::class)
        ->set('mobile', '09123456789')
        ->set('recaptchaToken', 'bot-token')
        ->call('sendCode')
        ->assertHasErrors(['mobile'])
        ->assertSet('step', LoginPage::STEP_MOBILE)
        ->assertSet('recaptchaToken', '');

    Queue::assertNotPushed(SendSmsJob::class);
});

it('sends the sign-in SMS to a person', function (): void {
    fakeRecaptcha();

    livewire(LoginPage::class)
        ->set('mobile', '09123456789')
        ->set('recaptchaToken', 'good-token')
        ->call('sendCode')
        ->assertHasNoErrors()
        ->assertSet('step', LoginPage::STEP_CODE);

    Queue::assertPushed(SendSmsJob::class, 1);
});

it('refuses a resend with a low score', function (): void {
    config(['services.recaptcha.site_key' => 'test-site-key', 'services.recaptcha.secret_key' => 'test-secret-key', 'app.url' => 'https://hutana.ir']);
    app(SaveStoreSettings::class)([StoreSettings::RECAPTCHA_ENABLED => true]);
    $answer = ['success' => true, 'action' => Recaptcha::ACTION_LOGIN, 'hostname' => 'hutana.ir'];
    Http::fake([RECAPTCHA_VERIFY_URL => Http::sequence()->push([...$answer, 'score' => 0.9])->push([...$answer, 'score' => 0.1])]);

    $page = livewire(LoginPage::class)
        ->set('mobile', '09123456789')
        ->set('recaptchaToken', 'good-token')
        ->call('sendCode')
        ->assertSet('step', LoginPage::STEP_CODE);

    $this->travel(3)->minutes();

    $page->set('recaptchaToken', 'bot-token')->call('resend')->assertHasErrors(['code']);

    Queue::assertPushed(SendSmsJob::class, 1);
});

it('saves no contact message and finds no order when the score is low', function (): void {
    fakeRecaptcha(['score' => 0.1, 'action' => Recaptcha::ACTION_CONTACT]);

    livewire('content::contact-page')
        ->set('form', [
            ContactMessage::COLUMN_NAME => 'سارا محمدی',
            ContactMessage::COLUMN_MOBILE => '09123456789',
            ContactMessage::COLUMN_EMAIL => '',
            ContactMessage::COLUMN_SUBJECT => ContactSubject::Order->value,
            ContactMessage::COLUMN_BODY => 'سفارش من هنوز ارسال نشده است.',
        ])
        ->set('recaptchaToken', 'bot-token')
        ->call('send')
        ->assertHasErrors(['form.'.ContactMessage::COLUMN_BODY])
        ->assertSet('sent', false);

    expect(ContactMessage::query()->count())->toBe(0);

    fakeRecaptcha(['score' => 0.1, 'action' => Recaptcha::ACTION_TRACK_ORDER]);

    livewire(TrackOrder::class)
        ->set('number', 'PH-140508-000123')
        ->set('mobile', '09123456789')
        ->set('recaptchaToken', 'bot-token')
        ->call('track')
        ->assertHasErrors(['number'])
        ->assertSee('درخواست شما خودکار به نظر رسید');
});
