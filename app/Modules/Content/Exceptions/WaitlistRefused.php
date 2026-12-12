<?php

declare(strict_types=1);

namespace App\Modules\Content\Exceptions;

use App\Modules\Shared\Support\PersianDigits;
use RuntimeException;

/**
 * A waiting-list sign-up that was not saved; the message is shown on the form.
 */
final class WaitlistRefused extends RuntimeException
{
    public static function tooMany(int $secondsLeft): self
    {
        return new self('درخواست‌های شما زیاد بود؛ '.PersianDigits::toPersian(max(1, (int) ceil($secondsLeft / 60))).' دقیقه دیگر دوباره تلاش کنید.');
    }
}
