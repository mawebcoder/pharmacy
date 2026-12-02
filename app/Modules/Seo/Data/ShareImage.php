<?php

declare(strict_types=1);

namespace App\Modules\Seo\Data;

use App\Modules\Media\Contracts\StoredImage;
use App\Modules\Shared\Support\SiteIcon;

/**
 * The image of a shared link's preview (og:image) with what the big platforms want to know before they fetch it: size,
 * type and alt text. Always an absolute address in JPEG or PNG: WhatsApp shows no AVIF or WebP previews. Pages without an
 * image of their own get the branded 1200×630 card in public/brand/.
 */
final readonly class ShareImage
{
    public const string DEFAULT_FILE = 'brand/hutana-share.png';

    public function __construct(
        public string $url,
        public int $width,
        public int $height,
        public string $type,
        public string $alt,
    ) {}

    /**
     * The branded card: the Hutana logo and what the store sells, on the theme's colours.
     */
    public static function default(): self
    {
        return new self(url(SiteIcon::url(self::DEFAULT_FILE)), 1200, 630, 'image/png', (string) config('app.display_name').'؛ خرید آنلاین مکمل، آرایشی و بهداشتی');
    }

    /**
     * An uploaded image: its 1200×630 link-preview JPEG once generated, else its JPEG of the given width (when its
     * preset makes one), else null so the page falls back to the branded card.
     */
    public static function of(?StoredImage $image, string $alt, int $fallbackWidth = 1200): ?self
    {
        if ($image === null || ! $image->isReady()) {
            return null;
        }

        $alt = $image->getAltFa() ?? $alt;
        $shareUrl = $image->shareUrl();

        if ($shareUrl !== null) {
            return new self(url($shareUrl), 1200, 630, 'image/jpeg', $alt);
        }

        $height = $image->heightFor($fallbackWidth);
        $url = $image->hasFile($fallbackWidth, 'jpg') ? $image->url($fallbackWidth, 'jpg') : null;

        return $url === null || $height === null ? null : new self(url($url), $fallbackWidth, $height, 'image/jpeg', $alt);
    }
}
