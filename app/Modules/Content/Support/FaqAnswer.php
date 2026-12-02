<?php

declare(strict_types=1);

namespace App\Modules\Content\Support;

use Illuminate\Support\HtmlString;

/**
 * A question's answer is plain text with internal links written as «[متن](/pages/returns)» (owner, 2026-12-03: answers
 * point to the pages that explain more). Only addresses on this site are links: a path starting with one «/», never
 * «//» (another host), so no outside address, javascript: or data: URL can become a link; anything else stays text.
 */
final class FaqAnswer
{
    /**
     * «[text](/path)», where the path has no spaces, quotes, brackets or angle brackets.
     */
    private const string LINK = '~\[([^\[\]\n]+)\]\((/(?!/)[^\s()<>"\'\[\]]*)\)~u';

    /**
     * The answer as HTML: escaped text, its internal links as <a>, new lines kept by the page's whitespace-pre-line.
     */
    public static function html(string $answer): HtmlString
    {
        preg_match_all(self::LINK, $answer, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        $html = '';
        $offset = 0;

        foreach ($matches as $match) {
            [$whole, $start] = $match[0];
            $html .= e(substr($answer, $offset, $start - $offset))
                .'<a href="'.e(url($match[2][0])).'" wire:navigate class="font-medium text-primary-700 underline underline-offset-4 hover:text-primary-800">'.e($match[1][0]).'</a>';
            $offset = $start + strlen($whole);
        }

        return new HtmlString($html.e(substr($answer, $offset)));
    }

    /**
     * The answer as plain text, each link reduced to its words, for the FAQPage structured data.
     */
    public static function text(string $answer): string
    {
        return (string) preg_replace(self::LINK, '$1', $answer);
    }
}
