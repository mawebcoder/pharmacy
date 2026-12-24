<?php

declare(strict_types=1);

namespace App\Modules\Settings\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Cleans a trust badge's embed code (roadmap D16, S30), on save and again when shown. Only what e-Namad and
 * Samandehi hand out survives: a link and an image, both https on their own hosts, with referrerpolicy (e-Namad
 * checks the referring site, so links get rel="noopener", never noreferrer). Scripts, handlers, styles and any other
 * host are dropped; a code left without an image from those hosts is null. The image gets the footer tile's size and
 * loads lazily, so the seal no longer shifts the footer while it loads (owner, 2026-12-24).
 */
final class TrustBadgeEmbed
{
    /**
     * Hosts a seal may link to or load its image from.
     */
    public const array HOSTS = ['enamad.ir', 'trustseal.enamad.ir', 'samandehi.ir', 'logo.samandehi.ir'];

    /**
     * Width and height of the seal image in pixels: the footer tile (size-24) less its padding.
     */
    public const int IMAGE_SIZE = 88;

    public static function clean(?string $code): ?string
    {
        if ($code === null || trim($code) === '') {
            return null;
        }

        $code = (string) preg_replace('#<(script|style|iframe|object|embed|noscript|template|svg)\b[^>]*>.*?</\1\s*>#is', '', $code);
        $html = trim(self::sanitizer()->sanitize(strip_tags($code, ['a', 'img'])));

        if (preg_match('/<img\b[^>]*\ssrc="https:/i', $html) !== 1) {
            return null;
        }

        return (string) preg_replace('/<img\b/i', '<img width="'.self::IMAGE_SIZE.'" height="'.self::IMAGE_SIZE.'" loading="lazy" decoding="async"', $html);
    }

    private static function sanitizer(): HtmlSanitizer
    {
        return new HtmlSanitizer(
            (new HtmlSanitizerConfig)
                ->allowElement('a', ['href', 'target', 'referrerpolicy'])
                ->allowElement('img', ['src', 'alt', 'referrerpolicy', 'id', 'code'])
                ->allowLinkSchemes(['https'])
                ->allowMediaSchemes(['https'])
                ->allowLinkHosts(self::HOSTS)
                ->allowMediaHosts(self::HOSTS)
                ->forceAttribute('a', 'rel', 'noopener')
                ->withMaxInputLength(5_000),
        );
    }
}
