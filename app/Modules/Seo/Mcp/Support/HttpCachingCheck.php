<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Support;

use App\Modules\Seo\Exceptions\SeoProposalRefused;

/**
 * Whether HTML pages tell crawlers when they last changed (Last-Modified or ETag) and answer a conditional request
 * with 304 Not Modified, so Googlebot can skip unchanged pages and spend its crawl budget on new ones. A report for a
 * developer only: Livewire pages carry a CSRF token in their HTML, so their ETag needs a careful design.
 */
final readonly class HttpCachingCheck
{
    public function __construct(private AppPageRenderer $renderer) {}

    /**
     * @param  list<string>  $paths
     * @return list<array<string, mixed>>
     */
    public function run(array $paths = ['/', '/products']): array
    {
        $without = [];
        $no304 = [];

        foreach ($paths as $path) {
            try {
                $first = $this->renderer->fetch($path);
            } catch (SeoProposalRefused) {
                continue;
            }

            $validator = $first['headers']['etag'] ?? $first['headers']['last-modified'];

            if ($validator === null) {
                $without[] = $path;

                continue;
            }

            $again = $this->renderer->fetch($path, $first['headers']['etag'] !== null ? ['If-None-Match' => $validator] : ['If-Modified-Since' => $validator]);

            if ($again['status'] !== 304) {
                $no304[] = $path;
            }
        }

        return array_values(array_filter([
            $without === [] ? null : SeoIssue::make('http_caching_missing', 'HTML responses send neither Last-Modified nor ETag ('.implode(', ', $without).'), so Googlebot downloads every page again on each visit. A code change; report only.', ['paths' => $without]),
            $no304 === [] ? null : SeoIssue::make('http_caching_missing', 'Pages send a validator but answer a conditional request with a full 200, not 304 ('.implode(', ', $no304).').', ['paths' => $no304]),
        ]));
    }
}
