<?php

declare(strict_types=1);

namespace App\Modules\Seo\Support;

use App\Modules\Seo\Data\SeoMeta;
use App\Modules\Shared\Support\PersianDigits;
use Illuminate\Http\Request;

/**
 * Site-wide SEO rules (roadmap S38): the default description, which pages stay out of search results, and the
 * canonical address. A list with any query parameter but `page` (filters, sort, search text) is a variant of the clean
 * list: noindex, follow, canonical to the clean address. `?page=N` lists (the crawlable pages behind the infinite
 * scroll) keep their page in the canonical and stay indexable. Tracking parameters of shared and ad links (utm_*,
 * fbclid, gclid…) change nothing: the page stays indexable, canonical to its clean address (owner, 2026-12-02).
 */
final class SeoDefaults
{
    public const string DESCRIPTION = 'هوتانا؛ خرید آنلاین محصولات آرایشی، بهداشتی، مکمل و تجهیزات پزشکی از شرکت‌های پخش معتبر، با ارسال به سراسر ایران.';

    /** Pages for one shopper, or of no use in search results. */
    public const array NOINDEX_ROUTES = ['account*', 'cart*', 'checkout*', 'login', 'orders.*', 'payments.*', 'search*', 'dev.*'];

    /** Query parameters that only track where a visitor came from. */
    public const array TRACKING_PARAMETERS = ['fbclid', 'gclid', 'gbraid', 'wbraid', 'msclkid', 'yclid', 'ttclid', 'srsltid', '_ga', 'ref'];

    public static function isNoindex(Request $request, ?SeoMeta $seo): bool
    {
        return ($seo !== null && $seo->noindex)
            || $request->routeIs(self::NOINDEX_ROUTES)
            || array_filter(array_keys($request->query()), fn (int|string $key): bool => ! self::isIgnoredParameter((string) $key)) !== [];
    }

    private static function isIgnoredParameter(string $key): bool
    {
        return $key === 'page' || str_starts_with($key, 'utm_') || in_array($key, self::TRACKING_PARAMETERS, true);
    }

    /**
     * « - صفحه N» for the title and description of a list's ?page=N (N > 1), so its pages do not repeat the first's.
     */
    public static function pageSuffix(Request $request): string
    {
        $page = (int) $request->query('page', '1');

        return $page > 1 ? ' - صفحه '.PersianDigits::toPersian($page) : '';
    }

    public static function canonical(Request $request): string
    {
        $page = (int) $request->query('page', '1');

        return $request->url().($page > 1 ? '?page='.$page : '');
    }
}
