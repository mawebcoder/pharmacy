<?php

declare(strict_types=1);

namespace App\Modules\Content\Support;

/**
 * The storefront's service worker (installable app, owner, 2026-12-02): resources/js/service-worker.js with the
 * offline page and the build files (CSS, JS, fonts) to keep, and a version made from both. The page registers
 * /sw.js?v=<version>, so each deploy with new files installs a new worker past the CDN and browser caches. Built
 * once per request with once(), which Octane clears after each one.
 */
final class ServiceWorker
{
    public static function url(): string
    {
        return route('service-worker', ['v' => self::version()], false);
    }

    public static function version(): string
    {
        return once(fn (): string => substr(hash('xxh3', self::source().implode("\n", self::precacheUrls())), 0, 8));
    }

    public static function script(): string
    {
        return once(fn (): string => sprintf(
            "const VERSION = %s;\nconst OFFLINE_URL = %s;\nconst PRECACHE_URLS = %s;\n\n%s",
            json_encode(self::version()),
            json_encode(route('offline', absolute: false), JSON_UNESCAPED_SLASHES),
            json_encode(self::precacheUrls(), JSON_UNESCAPED_SLASHES),
            self::source(),
        ));
    }

    /**
     * Every CSS, JS and font file of the current build (about 460 KB before gzip), so the offline page and a return
     * visit have them without the network.
     *
     * @return list<string>
     */
    public static function precacheUrls(): array
    {
        return once(fn (): array => array_values(array_map(
            fn (string $path): string => '/build/assets/'.basename($path),
            glob(public_path('build/assets/*.{css,js,woff2}'), GLOB_BRACE) ?: [],
        )));
    }

    private static function source(): string
    {
        return once(fn (): string => (string) file_get_contents(resource_path('js/service-worker.js')));
    }
}
