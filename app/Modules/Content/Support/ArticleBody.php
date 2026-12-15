<?php

declare(strict_types=1);

namespace App\Modules\Content\Support;

use App\Modules\Content\Models\Page;

/**
 * Where an article's featured products go (owner, 2026-12-15): at the first [[products]] in its text (alone in a
 * paragraph or inline), else after the text. Other copies of the placeholder are removed, so it never shows as text.
 */
final class ArticleBody
{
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
     * The address of the text's first image, for the article's structured data.
     */
    public static function firstImage(string $html): ?string
    {
        return preg_match('#<img\b[^>]*\bsrc="([^"]+)"#i', $html, $match) === 1 ? html_entity_decode($match[1]) : null;
    }
}
