<?php

declare(strict_types=1);

namespace App\Modules\Shared\Livewire\Concerns;

use App\Modules\Shared\Exceptions\RecaptchaRefused;
use App\Modules\Shared\Support\Recaptcha;

/**
 * reCAPTCHA v3 for a public Livewire form (owner, 2026-11-30): the browser sets $recaptchaToken right before it calls
 * the action (`$recaptcha('login')` in resources/js/components/recaptcha.js); the action asks passesRecaptcha() first.
 * A token is used once, so it is cleared after each check.
 */
trait ChecksRecaptcha
{
    public string $recaptchaToken = '';

    /**
     * Checks the token for $action; on refusal shows the message on $errorField and returns false.
     */
    protected function passesRecaptcha(string $action, string $errorField): bool
    {
        $token = $this->recaptchaToken;
        $this->recaptchaToken = '';

        try {
            app(Recaptcha::class)->verify($token, $action, request()->ip());
        } catch (RecaptchaRefused $refused) {
            $this->addError($errorField, $refused->getMessage());

            return false;
        }

        return true;
    }
}
