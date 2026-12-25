<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Exceptions;

use RuntimeException;

/**
 * A product comment or vote that cannot be saved (owner, 2026-12-24); the message is shown as is.
 */
final class ProductReviewRefused extends RuntimeException
{
    public static function productUnavailable(): self
    {
        return new self('این کالا دیگر در فروشگاه نیست.');
    }

    public static function alreadyPending(): self
    {
        return new self('نظر قبلی شما دربارهٔ این کالا در انتظار تأیید است؛ پس از بررسی آن می‌توانید نظر دیگری بنویسید.');
    }

    public static function notVotable(): self
    {
        return new self('این نظر دیگر نمایش داده نمی‌شود.');
    }

    public static function ownReview(): self
    {
        return new self('نمی‌توانید نظر خودتان را مفید بدانید.');
    }
}
