<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Support;

/**
 * Tells whether the release this MCP server process was started from is still the live one (hutana-seo-mcp-setup).
 * Production deploys to `{root}/releases/{sha}` and points `{root}/current` at the live release; the server runs over
 * SSH as a long-lived process, so after a deploy it would keep the old code and look for compiled views the new release
 * has replaced. Outside that layout (local Docker) a release is never superseded.
 */
final class ServedRelease
{
    /**
     * The live release that replaced the one at `$basePath`, or null while `$basePath` is still live.
     */
    public static function supersededBy(string $basePath): ?string
    {
        $servedRelease = realpath($basePath);

        if ($servedRelease === false || basename(dirname($servedRelease)) !== 'releases') {
            return null;
        }

        $liveRelease = realpath(dirname($servedRelease, 2).'/current');

        if ($liveRelease === false || $liveRelease === $servedRelease) {
            return null;
        }

        return $liveRelease;
    }
}
