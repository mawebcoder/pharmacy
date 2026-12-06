<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Support;

use App\Modules\Shared\Support\PersianDigits;

/**
 * Text heuristics from Google's title and snippet guidance (references/google-guidance.md): repeated words, wrong
 * script, outdated years, keyword lists, and generic anchors.
 */
final class SeoTextChecks
{
    /** Anchors that say nothing about the linked page on their own. */
    public const array GENERIC_ANCHORS = ['اینجا', 'کلیک کنید', 'اینجا کلیک کنید', 'بیشتر', 'ادامه', 'ادامه مطلب', 'مشاهده', 'لینک', 'click here', 'read more', 'more', 'here'];

    public static function repeatedWord(?string $text): ?string
    {
        $counts = array_count_values(array_filter(self::words($text), fn (string $word): bool => mb_strlen($word) >= 3));
        arsort($counts);
        $top = array_key_first($counts);

        return $top !== null && $counts[$top] >= 3 ? (string) $top : null;
    }

    /**
     * A title with letters but none in Persian script, on a Persian site.
     */
    public static function isLatinOnly(?string $text): bool
    {
        return $text !== null && preg_match('/\p{L}/u', $text) === 1 && preg_match('/\p{Arabic}/u', $text) !== 1;
    }

    /**
     * A year in the text that is neither this Gregorian nor this Jalali year (or the next one).
     */
    public static function outdatedYear(?string $text): ?string
    {
        if ($text === null || preg_match_all('/(?<!\d)(1[34]\d{2}|20\d{2})(?!\d)/u', PersianDigits::toLatin($text), $matches) === 0) {
            return null;
        }

        $gregorian = (int) now()->format('Y');
        $jalali = $gregorian - ((int) now()->format('md') >= 321 ? 621 : 622);

        foreach ($matches[1] as $year) {
            if (! in_array((int) $year, [$gregorian, $gregorian + 1, $jalali, $jalali + 1], true)) {
                return $year;
            }
        }

        return null;
    }

    /**
     * Four or more short fragments separated by commas: a keyword list, not a description.
     */
    public static function isKeywordList(?string $text): bool
    {
        $fragments = array_filter(array_map('trim', preg_split('/[،,]/u', (string) $text) ?: []));

        return count($fragments) >= 4 && array_filter($fragments, fn (string $fragment): bool => count(self::words($fragment)) > 2) === [];
    }

    public static function isGenericAnchor(string $text): bool
    {
        return in_array(mb_strtolower(trim($text)), self::GENERIC_ANCHORS, true);
    }

    /**
     * Words of a Persian or English text, lower-cased, without punctuation or ZWNJ splits.
     *
     * @return list<string>
     */
    public static function words(?string $text): array
    {
        $text = mb_strtolower(str_replace("\u{200C}", '', (string) $text));

        return array_values(array_filter(preg_split('/[^\p{L}\p{N}]+/u', $text) ?: [], fn (string $word): bool => $word !== ''));
    }

    /**
     * Whether two texts share a meaningful word (three letters or more).
     */
    public static function shareWord(?string $a, ?string $b): bool
    {
        $long = fn (string $word): bool => mb_strlen($word) >= 3;

        return array_intersect(array_filter(self::words($a), $long), array_filter(self::words($b), $long)) !== [];
    }
}
