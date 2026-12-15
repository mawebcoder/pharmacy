<?php

declare(strict_types=1);

namespace App\Modules\Seo\Support;

use Illuminate\Support\HtmlString;

/**
 * Persian text with English runs in it (GTM menus, event names, regexes, IDs) as escaped HTML where each English run
 * is its own left-to-right <bdi>. Without it the browser joins «Variables ← Built-In Variables ← Configure» into one
 * left-to-right run, so the steps read backwards, and moves the edge «^», «$» and parentheses of a regex to the wrong
 * side. Isolated, the runs follow the page's right-to-left order and the arrows point to the next step.
 */
final class BidiText
{
    private const string RUN = '/[^\s\x{0600}-\x{06FF}\x{200C}\x{2190}]+(?:[ \t]+[^\s\x{0600}-\x{06FF}\x{200C}\x{2190}]+)*/u';

    private const array PUNCTUATION = ['.', ',', ':', ';', '!', '?'];

    public static function isolateLatin(?string $text): HtmlString
    {
        // Outside the runs there is only whitespace, Persian letters and arrows: nothing to escape.
        $html = preg_replace_callback(self::RUN, fn (array $match): string => self::isolate($match[0]), (string) $text);

        return new HtmlString((string) $html);
    }

    /**
     * An unpaired bracket belongs to a Persian aside around the run («matching (Workspace پیش‌فرض)»), so the run is split
     * there and the bracket stays right-to-left. Sentence punctuation and spaces at the edges, also one that ends the
     * Persian word before the run («داخلی: Variables»), stay outside the <bdi> too.
     */
    private static function isolate(string $run): string
    {
        if (preg_match('/[A-Za-z0-9]/', $run) !== 1) {
            return e($run);
        }

        $unpaired = self::firstUnpairedBracket($run);

        if ($unpaired !== null) {
            return self::isolate(substr($run, 0, $unpaired)).e($run[$unpaired]).self::isolate(substr($run, $unpaired + 1));
        }

        $edges = '['.preg_quote(implode('', self::PUNCTUATION), '/').'\s]*';
        preg_match('/^('.$edges.')(.*?)('.$edges.')$/s', $run, $parts);

        return e($parts[1]).'<bdi dir="ltr">'.e($parts[2]).'</bdi>'.e($parts[3]);
    }

    private static function firstUnpairedBracket(string $run): ?int
    {
        $open = [];

        foreach (str_split($run) as $position => $character) {
            if ($character === '(') {
                $open[] = $position;
            } elseif ($character === ')') {
                if ($open === []) {
                    return $position;
                }

                array_pop($open);
            }
        }

        return $open[0] ?? null;
    }
}
