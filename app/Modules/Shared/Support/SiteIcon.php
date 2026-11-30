<?php

declare(strict_types=1);

namespace App\Modules\Shared\Support;

/**
 * Address of a site icon in public/ with a short hash of its contents ("/favicon.ico?v=3f2a9c1d"). ArvanCloud keeps
 * /favicon.ico for days, so after the logo changed (2026-11-29) browsers still got the old one; a new file now means
 * a new address. Hashes are kept for the request with once(), which Octane clears after each one.
 */
final class SiteIcon
{
    public static function url(string $file): string
    {
        return once(fn (): string => '/'.$file.(is_file(public_path($file)) ? '?v='.substr((string) hash_file('xxh3', public_path($file)), 0, 8) : ''));
    }
}
