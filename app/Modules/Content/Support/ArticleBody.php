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
     * The text with an id on every H2 and H3, and its table of contents («فهرست مطالب», owner, 2026-12-28): one entry
     * per heading, in order. Ids come from the heading's words («نکات-مهم»), numbered when two headings read the same.
     * It runs on the cleaned text (PageHtml strips ids), so the ids it adds are the only ones.
     *
     * @return array{0: string, 1: list<array{id: string, text: string, level: int}>}
     */
    public static function withContents(string $html): array
    {
        $contents = [];
        $used = [];

        $html = (string) preg_replace_callback('#<h([23])\b([^>]*)>(.*?)</h\1>#is', static function (array $match) use (&$contents, &$used): string {
            $text = trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($match[3]), ENT_QUOTES | ENT_HTML5)));

            if ($text === '') {
                return $match[0];
            }

            $base = trim(mb_substr((string) preg_replace('/[^\p{L}\p{N}\x{200C}]+/u', '-', $text), 0, 60), '-') ?: 'section';
            $id = $base;

            for ($number = 2; isset($used[$id]); $number++) {
                $id = $base.'-'.$number;
            }

            $used[$id] = true;
            $contents[] = ['id' => $id, 'text' => $text, 'level' => (int) $match[1]];

            return '<h'.$match[1].$match[2].' id="'.e($id).'">'.$match[3].'</h'.$match[1].'>';
        }, $html);

        return [$html, $contents];
    }

    /**
     * The address of the text's first image, for the article's structured data.
     */
    public static function firstImage(string $html): ?string
    {
        return preg_match('#<img\b[^>]*\bsrc="([^"]+)"#i', $html, $match) === 1 ? html_entity_decode($match[1]) : null;
    }
}
