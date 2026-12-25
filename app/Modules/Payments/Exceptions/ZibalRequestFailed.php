<?php

declare(strict_types=1);

namespace App\Modules\Payments\Exceptions;

use App\Modules\Payments\Gateways\Zibal\ZibalResult;
use RuntimeException;
use Throwable;

/**
 * Zibal refused a call or could not be reached. zibalResult is Zibal's «result» code when it answered with one
 * (e.g. 202 not paid, 203 invalid trackId), else null. The message is Persian and has no secrets.
 */
final class ZibalRequestFailed extends RuntimeException
{
    public function __construct(public readonly ?int $zibalResult, string $message, ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }

    public static function refused(int $result): self
    {
        return new self($result, ZibalResult::messageFor($result));
    }

    public static function unreachable(?Throwable $previous = null): self
    {
        return new self(null, 'درگاه زیبال در دسترس نیست.', $previous);
    }

    public static function notConfigured(): self
    {
        return new self(null, 'کد پذیرنده زیبال تنظیم نشده است (ZIBAL_MERCHANT).');
    }

    public static function refundNotConfigured(): self
    {
        return new self(null, 'استرداد زیبال تنظیم نشده است (ZIBAL_API_TOKEN و ZIBAL_REFUND_ACCOUNT_ID).');
    }

    /**
     * Zibal refused a refund; its refund codes are not the payment API's, so zibalResult stays null.
     */
    public static function refundRefused(int $result, ?string $message): self
    {
        return new self(null, 'زیبال استرداد را نپذیرفت (کد '.$result.($message !== null && $message !== '' ? '، '.$message : '').').');
    }

    /**
     * Zibal's own test merchant («zibal») takes no real money, so production never uses it.
     */
    public static function testMerchantInProduction(): self
    {
        return new self(null, 'کد پذیرنده آزمایشی زیبال («zibal») در سرور اصلی مجاز نیست (ZIBAL_MERCHANT).');
    }
}
