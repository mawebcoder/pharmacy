<?php

declare(strict_types=1);

use App\Modules\Identity\Actions\SendOtp;
use App\Modules\Identity\Actions\VerifyOtp;
use App\Modules\Identity\Models\Customer;
use App\Modules\Identity\Support\CustomerDeviceToken;
use App\Modules\Notifications\Jobs\SendSmsJob;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\PersonalAccessToken;

/*
| Customers stay signed in on the website with no end (owner, 2026-12-22): a Sanctum token per device, stored in the
| database with no expiry, signs them in again once the session is gone.
*/

it('gives the device a database token with no expiry and an encrypted, http-only cookie on sign-in', function (): void {
    Queue::fake();
    RateLimiter::clear('otp:mobile-day:09123456789');
    $sent = app(SendOtp::class)('09123456789', '10.0.0.1');
    $code = Queue::pushed(SendSmsJob::class, fn (SendSmsJob $job): bool => $job->message->mobile === $sent)->last()->message->args[0];

    $customer = app(VerifyOtp::class)('09123456789', $code);

    $token = PersonalAccessToken::query()->sole();
    $cookie = Cookie::queued(CustomerDeviceToken::COOKIE);
    expect($token->tokenable_id)->toBe($customer->getId())
        ->and($token->name)->toBe(CustomerDeviceToken::TOKEN_NAME)
        ->and($token->expires_at)->toBeNull()
        ->and(PersonalAccessToken::findToken((string) $cookie?->getValue())?->is($token))->toBeTrue()
        ->and($cookie?->isHttpOnly())->toBeTrue()
        ->and($cookie?->getExpiresTime())->toBeGreaterThan(now()->addDays(399)->getTimestamp());
});

it('signs the customer in again from the device token when the session is gone', function (): void {
    $customer = Customer::factory()->create();
    $plainToken = $customer->createToken(CustomerDeviceToken::TOKEN_NAME)->plainTextToken;

    $this->get(route('account.orders'))->assertRedirect(route('login'));

    $this->withCookie(CustomerDeviceToken::COOKIE, $plainToken)
        ->get(route('account.orders'))
        ->assertOk()
        ->assertCookie(CustomerDeviceToken::COOKIE, $plainToken);
    $this->assertAuthenticatedAs($customer, 'customer');
    expect(PersonalAccessToken::query()->sole()->last_used_at)->not->toBeNull();
});

it('deletes this device\'s token on signing out and keeps the customer\'s other devices', function (): void {
    $customer = Customer::factory()->create();
    $plainToken = $customer->createToken(CustomerDeviceToken::TOKEN_NAME)->plainTextToken;
    $customer->createToken(CustomerDeviceToken::TOKEN_NAME);

    $this->actingAs($customer, 'customer')
        ->withCookie(CustomerDeviceToken::COOKIE, $plainToken)
        ->post(route('logout'))
        ->assertRedirect(route('home'))
        ->assertCookieExpired(CustomerDeviceToken::COOKIE);

    expect(PersonalAccessToken::findToken($plainToken))->toBeNull()
        ->and($customer->tokens()->count())->toBe(1);
});

it('signs no one in from an unknown token or a blocked customer\'s, and removes the cookie', function (string $case): void {
    $customer = Customer::factory()->create();
    $plainToken = $case === 'unknown' ? '999|not-a-real-token' : $customer->createToken(CustomerDeviceToken::TOKEN_NAME)->plainTextToken;

    if ($case === 'blocked') {
        $customer->setIsBlocked(true)->save();
    }

    $this->withCookie(CustomerDeviceToken::COOKIE, $plainToken)
        ->get(route('account.orders'))
        ->assertRedirect(route('login'))
        ->assertCookieExpired(CustomerDeviceToken::COOKIE);
    $this->assertGuest('customer');
})->with(['unknown', 'blocked']);
