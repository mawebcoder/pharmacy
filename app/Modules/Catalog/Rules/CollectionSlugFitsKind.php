<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Rules;

use App\Modules\Catalog\Enums\CollectionKind;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A collection's slug follows its kind (collection SEO strategy, owner 2026-12-08). A temporary collection's slug
 * starts with «promo-» (promo-nowruz-1406), so it never takes an address a lasting collection may want. An evergreen
 * or seasonal one keeps its address every year, so it has no year in it (nowruz-gifts, not nowruz-1406) and does not
 * start with «promo-».
 */
final readonly class CollectionSlugFitsKind implements ValidationRule
{
    public const string TEMPORARY_PREFIX = 'promo-';

    /**
     * A Jalali or Gregorian year as one word of the slug: 1406, 2027.
     */
    private const string YEAR_PATTERN = '/(^|-)(13|14|19|20)\d{2}(-|$)/';

    public function __construct(private CollectionKind $kind) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            return;
        }

        $isPromo = str_starts_with($value, self::TEMPORARY_PREFIX);

        if ($this->kind === CollectionKind::Temporary) {
            if (! $isPromo) {
                $fail('نامک کالکشن موقت باید با promo- شروع شود، مثل promo-nowruz-1406.');
            }

            return;
        }

        if ($isPromo) {
            $fail('پیشوند promo- فقط برای کالکشن موقت است.');

            return;
        }

        if (preg_match(self::YEAR_PATTERN, $value) === 1) {
            $fail('نامک کالکشن دائمی یا فصلی سال ندارد تا آدرس آن هر سال ثابت بماند، مثل nowruz-gifts.');
        }
    }
}
