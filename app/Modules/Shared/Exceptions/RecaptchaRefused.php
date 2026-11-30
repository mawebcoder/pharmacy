<?php

declare(strict_types=1);

namespace App\Modules\Shared\Exceptions;

use Symfony\Component\HttpFoundation\Response;

/**
 * A public form refused by reCAPTCHA (config/recaptcha.php); the message is shown to the customer as is.
 */
final class RecaptchaRefused extends BaseException
{
    public static function suspicious(): self
    {
        return new self('درخواست شما خودکار به نظر رسید؛ کمی بعد دوباره امتحان کنید یا با پشتیبانی تماس بگیرید.', 'recaptcha_suspicious', Response::HTTP_FORBIDDEN);
    }

    public static function tooManyWithoutCheck(): self
    {
        return new self('بررسی امنیتی مرورگر شما انجام نشد؛ صفحه را دوباره باز کنید و امتحان کنید.', 'recaptcha_missing_token', Response::HTTP_TOO_MANY_REQUESTS);
    }
}
