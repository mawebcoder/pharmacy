<?php

declare(strict_types=1);

namespace App\Modules\Payments\Gateways\Zibal;

/**
 * Zibal's «result» codes for request, verify and inquiry (help.zibal.ir/ipg, owner 2026-12-18) and what the customer
 * or admin is told. 100 is success; 201 on verify means it was verified before.
 */
enum ZibalResult: int
{
    case Busy = -1;
    case Success = 100;
    case MerchantNotFound = 102;
    case MerchantInactive = 103;
    case MerchantInvalid = 104;
    case AmountTooLow = 105;
    case CallbackUrlInvalid = 106;
    case AmountTooHigh = 113;
    case NationalCodeInvalid = 114;
    case IpNotRegistered = 115;
    case CallbackUrlMissing = 140;
    case AlreadyVerified = 201;
    case NotPaid = 202;
    case TrackIdInvalid = 203;

    /**
     * A Persian message for a code, or a general one for codes not listed here.
     */
    public static function messageFor(?int $code): string
    {
        return self::tryFrom((int) $code)?->message() ?? 'پرداخت در درگاه زیبال انجام نشد (کد '.($code ?? 'نامشخص').').';
    }

    /**
     * Codes that say our side is misconfigured or busy, not that the payment failed: the payment stays pending, so it
     * is asked about again before Zibal's 20 minutes run out.
     */
    public static function isOurs(?int $code): bool
    {
        return in_array(self::tryFrom((int) $code), [self::Busy, self::MerchantNotFound, self::MerchantInactive, self::MerchantInvalid, self::IpNotRegistered], true);
    }

    public function message(): string
    {
        return match ($this) {
            self::Busy => 'درخواست دیگری برای این تراکنش در حال پردازش است.',
            self::Success => 'موفق',
            self::MerchantNotFound, self::MerchantInvalid => 'کد پذیرنده زیبال معتبر نیست.',
            self::MerchantInactive => 'درگاه پرداخت زیبال فعال نیست.',
            self::AmountTooLow => 'مبلغ باید دست‌کم ۱۰۰ تومان باشد.',
            self::CallbackUrlInvalid, self::CallbackUrlMissing => 'آدرس بازگشت با دامنه ثبت‌شده در زیبال یکی نیست.',
            self::AmountTooHigh => 'مبلغ بیش از سقف مجاز درگاه است.',
            self::NationalCodeInvalid => 'کد ملی معتبر نیست.',
            self::IpNotRegistered => 'آی‌پی سرور در پنل زیبال ثبت نشده است.',
            self::AlreadyVerified => 'پرداخت قبلاً تأیید شده است.',
            self::NotPaid => 'پرداخت انجام نشد یا ناموفق بود.',
            self::TrackIdInvalid => 'شناسه پرداخت معتبر نیست.',
        };
    }
}
