<?php

declare(strict_types=1);

namespace App\Modules\Seo\Support;

/**
 * Plain, short text for meta descriptions from what a page has: the admin's SEO description, else a short or rich
 * description with its HTML removed, cut at a word near 155 characters (what search results show).
 */
final class SeoText
{
    public const int DESCRIPTION_LENGTH = 155;

    public static function description(?string ...$candidates): ?string
    {
        foreach ($candidates as $candidate) {
            // A space after each block (heading, paragraph, list item…), so «<h2>A</h2><p>B</p>» reads «A B», not «AB».
            $spaced = (string) preg_replace('#<br\s*/?>|</(?:p|div|h[1-6]|li|ul|ol|blockquote|tr|td|th)\s*>#iu', '$0 ', (string) $candidate);
            $text = trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($spaced), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

            if ($text !== '') {
                return self::cut($text);
            }
        }

        return null;
    }

    private static function cut(string $text): string
    {
        if (mb_strlen($text) <= self::DESCRIPTION_LENGTH) {
            return $text;
        }

        $cut = mb_substr($text, 0, self::DESCRIPTION_LENGTH);
        $space = mb_strrpos($cut, ' ');

        // Not rtrim(): it trims bytes, and «،» and «؛» share a byte with «ی», so «نگاهی» would end in a broken «�».
        return (string) preg_replace('/[\s،,.؛:]+$/u', '', $space === false ? $cut : mb_substr($cut, 0, $space)).'…';
    }
}
