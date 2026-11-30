<?php

declare(strict_types=1);

namespace App\Modules\Shared\Livewire\Concerns;

use App\Modules\Shared\Support\PersianDigits;
use App\Modules\Shared\Support\TokenBucket;

/**
 * 10 submits a minute per storefront form and visitor (the «forms» token bucket in config/rate-limits.php; owner,
 * 2026-11-30). The form's action asks passesFormThrottle() first.
 */
trait ThrottlesForms
{
    public const string FORM_THROTTLED_MESSAGE = 'درخواست‌های شما زیاد بود؛ :seconds ثانیه دیگر دوباره امتحان کنید.';

    /**
     * Takes a token from the visitor's bucket for $form; when it is empty shows the wait on $errorField (or, without
     * one, as a warning toast — the component then uses TallStackUI's Interactions) and returns false.
     */
    protected function passesFormThrottle(string $form, ?string $errorField = null): bool
    {
        $retryAfter = app(TokenBucket::class)->hit('forms', request(), $form);

        if ($retryAfter === null) {
            return true;
        }

        $message = str_replace(':seconds', PersianDigits::toPersian($retryAfter), self::FORM_THROTTLED_MESSAGE);

        if ($errorField === null && method_exists($this, 'toast')) {
            $this->toast()->warning($message)->send();
        } else {
            $this->addError($errorField ?? 'form', $message);
        }

        return false;
    }
}
