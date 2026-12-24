<?php

declare(strict_types=1);

namespace App\Modules\Content\Support;

use App\Modules\Content\Models\Page;

/**
 * Where an article's featured products go (owner, 2026-12-15): at the first [[products]] in its text (alone in a
 * paragraph or inline), else after the text. Other copies of the placeholder are removed, so it never shows as text.
 * It also estimates the text's reading time when the admin set none (owner, 2026-12-24).
 */
final class ArticleBody
{
    /** Silent reading speed for Persian prose. */
    public const int WORDS_PER_MINUTE = 200;

    private const string PATTERN = '#<p[^>]*>\s*\[\[products\]\]\s*</p>|\[\[products\]\]#u';

    /**
     * The text before the products and, when the text names their place, the text after them (else null).
     *
     * @return array{0: string, 1: ?string}
     */
    public static function split(string $html): array
    {
        if (! str_contains($html, Page::PRODUCTS_PLACEHOLDER)) {
            return [$html, null];
        }

        [$before, $after] = preg_split(self::PATTERN, $html, 2) ?: [$html, ''];

        return [$before, self::strip($after)];
    }

    /**
     * The text with every [[products]] removed.
     */
    public static function strip(string $html): string
    {
        return (string) preg_replace(self::PATTERN, '', $html);
    }

    /**
     * The minutes an average reader needs for the text, at least one: its words at WORDS_PER_MINUTE.
     */
    public static function readingMinutes(string $html): int
    {
        $text = html_entity_decode(strip_tags(str_replace('<', ' <', self::strip($html))), ENT_QUOTES | ENT_HTML5);
        $words = preg_match_all('/[\p{L}\p{N}]+(?:[\x{200C}\'’][\p{L}\p{N}]+)*/u', $text);

        return max(1, (int) ceil(((int) $words) / self::WORDS_PER_MINUTE));
    }

    /**
     * The address of the text's first image, for the article's structured data.
     */
    public static function firstImage(string $html): ?string
    {
        return preg_match('#<img\b[^>]*\bsrc="([^"]+)"#i', $html, $match) === 1 ? html_entity_decode($match[1]) : null;
    }
}
