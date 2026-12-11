<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Support;

use App\Modules\Content\Models\Banner;
use App\Modules\Content\Models\MenuItem;
use App\Modules\Media\Models\Media;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Models\SeoRedirect;
use App\Modules\Settings\Queries\StoreSettings;

/**
 * Checks of what admins manage outside the SEO fields (hutana-seo-mcp, whole-site scan), read from the database:
 * redirects, menu and banner links, image alt text, and the store details that feed the structured data.
 */
final class AdminDataChecks
{
    private const int MAX_MEDIA_IDS = 30;

    /**
     * @return list<array<string, mixed>>
     */
    public static function run(AppPageRenderer $renderer): array
    {
        return [...self::redirects($renderer), ...self::links($renderer), ...self::media(), ...self::settings()];
    }

    /**
     * Redirects that point at another redirect (a chain), back to themselves (a loop), or at a page that is gone.
     *
     * @return list<array<string, mixed>>
     */
    private static function redirects(AppPageRenderer $renderer): array
    {
        $map = SeoRedirect::query()->pluck(SeoRedirect::COLUMN_TO_PATH, SeoRedirect::COLUMN_FROM_PATH)->all();
        $issues = [];

        foreach ($map as $from => $to) {
            $at = ['redirect' => $from.' → '.$to];
            $seen = [$from];
            $next = $to;

            while (isset($map[$next])) {
                if (in_array($next, $seen, true)) {
                    $issues[] = SeoIssue::make('redirect_loop', 'Redirect loop: '.implode(' → ', [...$seen, $next]).'. Fix it in «ریدایرکت‌ها».', $at);

                    continue 2;
                }

                $seen[] = $next;
                $next = $map[$next];
            }

            if (count($seen) > 1) {
                $issues[] = SeoIssue::make('redirect_hops', 'Chained redirects: '.implode(' → ', [...$seen, $next]).'; point it straight at the last address.', $at);
            }

            if (str_starts_with($next, '/')) {
                try {
                    $status = $renderer->fetch($next)['status'];
                } catch (SeoProposalRefused) {
                    continue;
                }

                if ($status >= 400) {
                    $issues[] = SeoIssue::make('redirect_target_broken', "The target {$next} answers {$status}.", $at);
                }
            }
        }

        return $issues;
    }

    /**
     * Active menu items and visible banners whose target is gone, broken or kept out of search results.
     *
     * @return list<array<string, mixed>>
     */
    private static function links(AppPageRenderer $renderer): array
    {
        $issues = [];
        $checked = [];
        $sources = [
            ...MenuItem::query()->active()->get()->map(fn (MenuItem $item): array => ['منو: '.$item->getTitle(), $item->linkUrl(), $item->getExternalUrl()])->all(),
            ...Banner::query()->visible()->get()->map(fn (Banner $banner): array => ['بنر: '.$banner->getTitle(), $banner->linkUrl(), $banner->getExternalUrl()])->all(),
        ];

        foreach ($sources as [$label, $url, $external]) {
            if ($url === null) {
                $issues[] = SeoIssue::make('link_broken', "{$label} leads nowhere: its target was deleted or hidden.", ['source' => $label]);

                continue;
            }

            if ($external !== null && $url === $external) {
                continue;
            }

            $path = (string) parse_url($url, PHP_URL_PATH).(parse_url($url, PHP_URL_QUERY) ? '?'.parse_url($url, PHP_URL_QUERY) : '');

            try {
                $page = $checked[$path] ??= $renderer->render($path ?: '/');
            } catch (SeoProposalRefused) {
                continue;
            }

            if ($page->status >= 400) {
                $issues[] = SeoIssue::make('link_broken', "{$label} leads to {$path}, which answers {$page->status}.", ['source' => $label, 'path' => $path]);
            } elseif ($page->isNoindex() && preg_match('#^/(categories|brands|t|collections)/#', $path) === 1) {
                $issues[] = SeoIssue::make('link_to_noindex', "{$label} leads to {$path}, which is noindex (nothing for sale).", ['source' => $label, 'path' => $path]);
            }
        }

        return $issues;
    }

    /**
     * Images of products, brands, categories and banners without Persian alt text, counted per kind.
     *
     * @return list<array<string, mixed>>
     */
    private static function media(): array
    {
        $missing = [];

        foreach (Media::query()->cursor() as $media) {
            /** @var Media $media */
            if (blank($media->getAltFa())) {
                $missing[class_basename((string) $media->getAttribute('model_type'))][] = $media->getKey();
            }
        }

        $issues = [];

        foreach ($missing as $owner => $ids) {
            $issues[] = SeoIssue::make('media_alt_missing', count($ids)." {$owner} images have no Persian alt text (alt_fa); propose image_alt for these media ids (seo_stage_metadata_update, entity_type media).", ['media_ids' => array_slice($ids, 0, self::MAX_MEDIA_IDS)]);
        }

        return $issues;
    }

    /**
     * Store details the OnlineStore and ContactPage structured data are built from.
     *
     * @return list<array<string, mixed>>
     */
    private static function settings(): array
    {
        $settings = app(StoreSettings::class);
        $missing = array_keys(array_filter([
            'phone' => blank($settings->phone()),
            'email' => blank($settings->email()),
            'address' => blank($settings->address()),
            'social links' => $settings->socialLinks() === [],
        ]));

        return $missing === [] ? [] : [SeoIssue::make('settings_missing', 'Store settings lack '.implode(', ', $missing).'; the store structured data and contact page are thinner without them.', [])];
    }
}
