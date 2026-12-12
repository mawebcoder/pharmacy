<?php

declare(strict_types=1);

namespace App\Modules\Shared\Support;

use App\Modules\Settings\Queries\StoreSettings;
use App\Modules\Shared\Exceptions\RecaptchaRefused;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Google reCAPTCHA v3 on the public forms (config services.recaptcha; owner, 2026-11-30). On when the admin switched it on
 * in «تنظیمات فروشگاه» (StoreSettings::RECAPTCHA_ENABLED) and both keys are in .env.
 * A token is checked with Google: it must be valid, made for this form's action on one of our hostnames, and score at
 * least the threshold, else RecaptchaRefused::suspicious. When Google cannot be reached or answers with an error the
 * form goes through and a warning is logged (fail open). A form without a token (the browser could not load the script)
 * goes through at most «no_token_hourly» times an hour per IP and action. Reads config and settings on each call (Octane-safe).
 */
final class Recaptcha
{
    public const string ACTION_LOGIN = 'login';

    public const string ACTION_CONTACT = 'contact';

    public const string ACTION_TRACK_ORDER = 'track_order';

    public const string ACTION_WAITLIST = 'waitlist';

    public function __construct(private StoreSettings $settings) {}

    /**
     * On when the admin turned it on in «تنظیمات فروشگاه» and both keys are in .env.
     */
    public function isEnabled(): bool
    {
        return $this->hasKeys() && $this->settings->recaptchaEnabled();
    }

    public function hasKeys(): bool
    {
        return filled(config('services.recaptcha.site_key')) && filled(config('services.recaptcha.secret_key'));
    }

    public function siteKey(): ?string
    {
        return $this->isEnabled() ? (string) config('services.recaptcha.site_key') : null;
    }

    /**
     * @throws RecaptchaRefused
     */
    public function verify(?string $token, string $action, ?string $ip): void
    {
        if (! $this->isEnabled()) {
            return;
        }

        if (blank($token)) {
            $this->allowWithoutToken($action, $ip);

            return;
        }

        try {
            $response = Http::asForm()
                ->connectTimeout((int) config('services.recaptcha.connect_timeout_seconds'))
                ->timeout((int) config('services.recaptcha.timeout_seconds'))
                ->post((string) config('services.recaptcha.verify_url'), array_filter([
                    'secret' => config('services.recaptcha.secret_key'),
                    'response' => $token,
                    'remoteip' => $ip,
                ]));
        } catch (ConnectionException $exception) {
            Log::warning('reCAPTCHA: Google could not be reached; the form was let through.', ['action' => $action, 'ip' => $ip, 'error' => $exception->getMessage()]);

            return;
        }

        if (! $response->successful()) {
            Log::warning('reCAPTCHA: Google answered with an error; the form was let through.', ['action' => $action, 'ip' => $ip, 'status' => $response->status()]);

            return;
        }

        /** @var array{success?: bool, score?: float|int, action?: string, hostname?: string, 'error-codes'?: list<string>} $result */
        $result = (array) $response->json();
        $score = (float) ($result['score'] ?? 0.0);
        $reason = match (true) {
            ($result['success'] ?? false) !== true => 'invalid token: '.implode(', ', $result['error-codes'] ?? []),
            ($result['action'] ?? null) !== $action => 'wrong action: '.($result['action'] ?? '-'),
            ! in_array($result['hostname'] ?? null, $this->hostnames(), true) => 'wrong hostname: '.($result['hostname'] ?? '-'),
            $score < (float) config('services.recaptcha.threshold') => 'low score',
            default => null,
        };

        if ($reason !== null) {
            Log::notice('reCAPTCHA: form refused ('.$reason.').', ['action' => $action, 'ip' => $ip, 'score' => $score]);

            throw RecaptchaRefused::suspicious();
        }
    }

    /**
     * @throws RecaptchaRefused
     */
    private function allowWithoutToken(string $action, ?string $ip): void
    {
        $key = 'recaptcha:no-token:'.$action.':'.($ip ?? 'unknown');

        if (RateLimiter::tooManyAttempts($key, (int) config('services.recaptcha.no_token_hourly'))) {
            Log::notice('reCAPTCHA: form without a token refused (hourly limit).', ['action' => $action, 'ip' => $ip]);

            throw RecaptchaRefused::tooManyWithoutCheck();
        }

        RateLimiter::hit($key, 3_600);
        Log::warning('reCAPTCHA: form arrived without a token; let through under the hourly limit.', ['action' => $action, 'ip' => $ip]);
    }

    /**
     * @return list<string>
     */
    private function hostnames(): array
    {
        /** @var list<string> $configured */
        $configured = config('services.recaptcha.hostnames', []);

        if ($configured !== []) {
            return $configured;
        }

        $host = (string) parse_url((string) config('app.url'), PHP_URL_HOST);
        $bare = preg_replace('/^www\./', '', $host) ?? $host;

        return [$bare, 'www.'.$bare];
    }
}
