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
 * results (the layout adds « | هوتانا» to titles; SeoText cuts descriptions at 155 characters), no health claims,
 * and which records need a pharmacist's review before their SEO text goes live.
 */
final class SeoContentRules
{
    public const int TITLE_MIN = 10;

    /** About 60 with « | هوتانا». */
    public const int TITLE_MAX = 51;

    public const int DESCRIPTION_MIN = 70;

    public const int DESCRIPTION_MAX = SeoText::DESCRIPTION_LENGTH;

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
        return $field === 'seo_title'
            ? [self::TITLE_MIN, self::TITLE_MAX]
            : [self::DESCRIPTION_MIN, self::DESCRIPTION_MAX];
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
