<?php

declare(strict_types=1);

namespace App\Modules\Payments\Gateways\Zibal;

/**
 * A Zibal payment's «status» in inquiry and verify (help.zibal.ir/ipg): waiting, paid and verified, paid and waiting
 * for our verify, or one of the reasons it failed.
 */
enum ZibalStatus: int
{
    case Waiting = -1;
    case InternalError = -2;
    case Verified = 1;
    case PaidNotVerified = 2;
    case CancelledByPayer = 3;
    case InvalidCard = 4;
    case InsufficientBalance = 5;
    case WrongPassword = 6;
    case TooManyRequests = 7;
    case DailyCountExceeded = 8;
    case DailyAmountExceeded = 9;
    case InvalidIssuer = 10;
    case SwitchError = 11;
    case CardUnavailable = 12;
    case Refunded = 15;
    case Refunding = 16;
    case Reversed = 18;
    case InvalidMerchant = 21;

    /**
     * Why a payment with this status is not paid, in Persian, or a general one for statuses not listed here.
     */
    public static function messageFor(?int $status): string
    {
        return self::tryFrom((int) $status)?->message() ?? 'پرداخت ناموفق بود (وضعیت '.($status ?? 'نامشخص').').';
    }

    public function message(): string
    {
        return match ($this) {
            self::Waiting => 'در انتظار پرداخت.',
            self::InternalError => 'خطای داخلی درگاه.',
            self::Verified => 'پرداخت‌شده و تأییدشده.',
            self::PaidNotVerified => 'پرداخت‌شده و در انتظار تأیید.',
            self::CancelledByPayer => 'پرداخت لغو شد یا ناموفق بود.',
            self::InvalidCard => 'شماره کارت نامعتبر است.',
            self::InsufficientBalance => 'موجودی حساب کافی نیست.',
            self::WrongPassword => 'رمز واردشده اشتباه است.',
            self::TooManyRequests => 'تعداد درخواست‌ها بیش از حد مجاز است.',
            self::DailyCountExceeded => 'تعداد پرداخت اینترنتی روزانه بیش از حد مجاز است.',
            self::DailyAmountExceeded => 'مبلغ پرداخت اینترنتی روزانه بیش از حد مجاز است.',
            self::InvalidIssuer => 'صادرکننده کارت نامعتبر است.',
            self::SwitchError => 'خطای سوییچ بانکی.',
            self::CardUnavailable => 'کارت در دسترس نیست.',
            self::Refunded => 'تراکنش بازگشت داده شده است.',
            self::Refunding => 'تراکنش در حال بازگشت است.',
            self::Reversed => 'تراکنش برگشت خورده است.',
            self::InvalidMerchant => 'پذیرنده نامعتبر است.',
        };
    }
}
