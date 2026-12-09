<?php

declare(strict_types=1);

namespace App\Modules\Seo\Support;

use App\Modules\Seo\Exceptions\MarketingRecordRefused;
use App\Modules\Shared\Support\PersianDigits;

/**
 * Keeps customer data out of saved marketing analyses and suggestions: any text that holds an email address or an
 * Iranian mobile number is refused. Reports carry counts and aggregates only.
 */
final class MarketingPersonalData
{
    private const string EMAIL = '/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/';

    private const string MOBILE = '/(?:\+98|0098|\b0)9\d{9}\b/';

    /**
     * @param  array<array-key, mixed>  $values
     *
     * @throws MarketingRecordRefused
     */
    public static function refuse(array $values, string $path = ''): void
    {
        foreach ($values as $key => $value) {
            $field = $path === '' ? (string) $key : "{$path}.{$key}";

            if (is_array($value)) {
                self::refuse($value, $field);
            } elseif (is_string($value) && self::holdsPersonalData($value)) {
                throw MarketingRecordRefused::personalData($field);
            }
        }
    }

    private static function holdsPersonalData(string $value): bool
    {
        $latin = PersianDigits::toLatin($value);

        return preg_match(self::EMAIL, $latin) === 1 || preg_match(self::MOBILE, preg_replace('/[\s-]/', '', $latin) ?? $latin) === 1;
    }
}
