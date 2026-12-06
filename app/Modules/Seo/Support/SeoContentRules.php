<?php

declare(strict_types=1);

namespace App\Modules\Seo\Support;

use App\Modules\Catalog\Enums\ProductType;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\Subcategory;
use Illuminate\Database\Eloquent\Model;

/**
 * The editorial rules SEO proposals must meet (hutana-seo-mcp, references/seo-rules.md): lengths that fit search
 * results (the layout adds « | هوتانا» to titles; SeoText cuts descriptions at 155 characters), names and slugs
 * that read well (a slug is lowercase Latin words joined by hyphens), no health claims, and which records need a
 * pharmacist's review before their SEO text goes live.
 */
final class SeoContentRules
{
    public const int TITLE_MIN = 10;

    /** About 60 with « | هوتانا». */
    public const int TITLE_MAX = 51;

    public const int DESCRIPTION_MIN = 70;

    public const int DESCRIPTION_MAX = SeoText::DESCRIPTION_LENGTH;

    public const int NAME_MIN = 3;

    /** The H1 and the fallback title; longer names wrap on phones and get cut in search results. */
    public const int NAME_MAX = 90;

    public const int SLUG_MIN = 3;

    public const int SLUG_MAX = 80;

    /** Lowercase Latin words and digits joined by single hyphens, like the rest of the site's addresses. */
    public const string SLUG_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    /** Words that promise treatment or results; refused in proposals and flagged in record text. */
    public const array HEALTH_CLAIM_WORDS = ['درمان', 'علاج', 'معجزه', 'تضمین', 'قطعی', 'صددرصد', 'صد درصد', '۱۰۰٪', '100%', 'بدون عارضه', 'شفا'];

    /** Words that start with a claim word but make no claim: «شفاف» (clear) is not «شفا» (cure). */
    public const array CLAIM_WORD_LOOKALIKES = ['شفاف'];

    /** Names of categories whose pages are health content (YMYL). */
    public const array YMYL_TOPICS = ['مکمل', 'ویتامین', 'دارو', 'پزشکی', 'شیر خشک', 'بارداری', 'لاغری', 'فشارسنج', 'قند خون'];

    public const array YMYL_PRODUCT_TYPES = [ProductType::Supplement, ProductType::Otc, ProductType::Rx, ProductType::MedicalDevice];

    /**
     * @return array{0: int, 1: int}
     */
    public static function lengthRange(string $field): array
    {
        return match ($field) {
            SeoFieldAllowlist::FIELD_TITLE => [self::TITLE_MIN, self::TITLE_MAX],
            SeoFieldAllowlist::FIELD_NAME, SeoFieldAllowlist::FIELD_NAME_EN, SeoFieldAllowlist::FIELD_PAGE_TITLE => [self::NAME_MIN, self::NAME_MAX],
            SeoFieldAllowlist::FIELD_SLUG => [self::SLUG_MIN, self::SLUG_MAX],
            default => [self::DESCRIPTION_MIN, self::DESCRIPTION_MAX],
        };
    }

    /**
     * Why a name or slug reads wrong, or null when it is fine: a slug outside the pattern, Persian or Arabic letters
     * in an English name, Latin-only text in a Persian name.
     */
    public static function identityProblem(string $field, string $value): ?string
    {
        return match (true) {
            $field === SeoFieldAllowlist::FIELD_SLUG && preg_match(self::SLUG_PATTERN, $value) !== 1 => 'use lowercase Latin words and digits joined by single hyphens, like «sunscreen-spf50-oily-skin».',
            $field === SeoFieldAllowlist::FIELD_NAME_EN && preg_match('/\p{Arabic}/u', $value) === 1 => 'the English name must be in Latin letters.',
            in_array($field, [SeoFieldAllowlist::FIELD_NAME, SeoFieldAllowlist::FIELD_PAGE_TITLE], true) && preg_match('/\p{Arabic}/u', $value) !== 1 => 'the Persian name needs Persian words; put the Latin form in name_en.',
            default => null,
        };
    }

    public static function claimWordIn(?string $text): ?string
    {
        $text = $text === null ? null : str_replace(self::CLAIM_WORD_LOOKALIKES, '', $text);

        foreach (self::HEALTH_CLAIM_WORDS as $word) {
            if ($text !== null && mb_stripos($text, $word) !== false) {
                return $word;
            }
        }

        return null;
    }

    public static function needsYmylReview(Model $record): bool
    {
        if ($record instanceof Product) {
            return in_array($record->getProductType(), self::YMYL_PRODUCT_TYPES, true)
                || self::isYmylTopic($record->getPrimaryCategory()?->getNameFa())
                || self::isYmylTopic($record->getPrimarySubcategory()?->getNameFa())
                || self::claimWordIn($record->getShortDescription().' '.$record->getDescription()) !== null;
        }

        if ($record instanceof Subcategory) {
            return self::isYmylTopic($record->getNameFa()) || self::isYmylTopic($record->getCategory()?->getNameFa());
        }

        if ($record instanceof Category) {
            return self::isYmylTopic($record->getNameFa());
        }

        return false;
    }

    private static function isYmylTopic(?string $name): bool
    {
        foreach (self::YMYL_TOPICS as $topic) {
            if ($name !== null && mb_stripos($name, $topic) !== false) {
                return true;
            }
        }

        return false;
    }
}
