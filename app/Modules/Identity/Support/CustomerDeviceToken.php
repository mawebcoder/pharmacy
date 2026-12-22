<?php

declare(strict_types=1);

namespace App\Modules\Identity\Support;

use App\Modules\Identity\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Cookie as ResponseCookie;

/**
 * Keeps a customer signed in on the website with no end (owner, 2026-12-22): every sign-in gets a Sanctum token for
 * that device, stored hashed in personal_access_tokens with no expiry, and its plain text goes in an encrypted,
 * http-only cookie. When the session is gone (idle past SESSION_LIFETIME, a new browser session) the token signs the
 * customer in again (SignInCustomerFromDeviceToken). Signing out deletes this device's token; blocking a customer
 * deletes all of them (SetCustomerBlocked).
 *
 * Laravel's own «remember me» cannot do this: it accepts a recaller only for users with a password hash, and
 * customers sign in with a code and have none.
 */
final readonly class CustomerDeviceToken
{
    public const string COOKIE = 'hutana_device';

    public const string TOKEN_NAME = 'web';

    /**
     * The longest life browsers keep a cookie (Chrome caps it at 400 days); it is renewed on every visit.
     */
    private const int COOKIE_MINUTES = 400 * 24 * 60;

    /**
     * last_used_at is written at most this often, so signed-in browsing does not write on every request.
     */
    private const int TOUCH_EVERY_MINUTES = 60;

    public function issue(Customer $customer): void
    {
        Cookie::queue($this->cookie($customer->createToken(self::TOKEN_NAME)->plainTextToken));
    }

    /**
     * The customer this request's device cookie belongs to, or null when it has none, it is unknown or revoked, or
     * the customer is blocked. Renews the cookie and the token's last use.
     */
    public function customerFrom(Request $request): ?Customer
    {
        $token = $this->token($request);
        $customer = $token?->tokenable;

        if (! $token instanceof PersonalAccessToken || ! $customer instanceof Customer || $customer->isBlocked()) {
            return null;
        }

        if ($token->last_used_at === null || $token->last_used_at->lt(now()->subMinutes(self::TOUCH_EVERY_MINUTES))) {
            $token->forceFill(['last_used_at' => now()])->save();
        }

        Cookie::queue($this->cookie((string) $request->cookie(self::COOKIE)));

        return $customer;
    }

    /**
     * Deletes this device's token and its cookie, on signing out.
     */
    public function revoke(Request $request): void
    {
        $this->token($request)?->delete();

        $this->forget();
    }

    public function forget(): void
    {
        Cookie::queue(Cookie::forget(self::COOKIE, config('session.path'), config('session.domain')));
    }

    private function token(Request $request): ?PersonalAccessToken
    {
        $plainToken = $request->cookie(self::COOKIE);

        if (! is_string($plainToken) || $plainToken === '') {
            return null;
        }

        $token = PersonalAccessToken::findToken($plainToken);

        return $token?->name === self::TOKEN_NAME ? $token : null;
    }

    private function cookie(string $plainToken): ResponseCookie
    {
        return Cookie::make(
            self::COOKIE,
            $plainToken,
            self::COOKIE_MINUTES,
            config('session.path'),
            config('session.domain'),
            config('session.secure'),
            httpOnly: true,
            sameSite: 'lax',
        );
    }
}
