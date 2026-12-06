<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Support;

use App\Modules\Seo\Exceptions\SeoProposalRefused;
use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

/**
 * Renders a page of the site inside the app and reads its SEO tags (hutana-seo-mcp phase 1): an internal GET with
 * no session or cookies, never a request over the network, so the SEO tools see what a crawler gets without reaching
 * any other host. Redirects on the site are followed up to five hops.
 */
final class AppPageRenderer
{
    private const int MAX_REDIRECTS = 5;

    /**
     * An app path: «/categories/supplements», or a full address on the site's own host.
     *
     * @throws SeoProposalRefused
     */
    public static function path(string $address): string
    {
        $address = trim($address);
        $ownHost = parse_url((string) config('app.url'), PHP_URL_HOST);

        if (preg_match('#^https?://#i', $address) === 1 && parse_url($address, PHP_URL_HOST) === $ownHost) {
            $query = parse_url($address, PHP_URL_QUERY);
            $address = (parse_url($address, PHP_URL_PATH) ?: '/').($query ? '?'.$query : '');
        }

        if (! str_starts_with($address, '/') || str_starts_with($address, '//') || str_contains($address, '..') || str_contains($address, '\\')) {
            throw new SeoProposalRefused('invalid_path', "«{$address}» is not a path on this site; use one like /categories/supplements.");
        }

        return $address;
    }

    /**
     * @throws SeoProposalRefused
     */
    public function render(string $address): RenderedPage
    {
        $response = $this->fetch($address);
        $page = $this->read($response['path'], $response['status'], $response['redirects'], $response['content']);

        return new RenderedPage(...[...get_object_vars($page), 'renderMs' => $response['ms'], 'lastModified' => $response['headers']['last-modified'], 'etag' => $response['headers']['etag']]);
    }

    /**
     * The raw response of an app path, after following its redirects on the site.
     *
     * @param  array<string, string>  $headers  request headers, e.g. If-Modified-Since
     * @return array{path: string, status: int, redirects: list<string>, content: string, ms: float, headers: array{last-modified: string|null, etag: string|null, cache-control: string|null}}
     *
     * @throws SeoProposalRefused
     */
    public function fetch(string $address, array $headers = []): array
    {
        $started = hrtime(true);
        $path = self::path($address);
        $redirects = [];
        $previous = app('request');

        try {
            for ($hop = 0; ; $hop++) {
                $server = ['HTTP_ACCEPT' => 'text/html'];
                foreach ($headers as $name => $value) {
                    $server['HTTP_'.strtoupper(str_replace('-', '_', $name))] = $value;
                }
                $response = app(Kernel::class)->handle(Request::create(url($path), 'GET', server: $server));
                $location = $response->headers->get('Location');

                if (! $response->isRedirection() || $location === null || $hop >= self::MAX_REDIRECTS) {
                    break;
                }

                $redirects[] = $path;

                try {
                    $path = self::path($location);
                } catch (SeoProposalRefused) {
                    break;
                }

                if (in_array($path, $redirects, true)) {
                    break;
                }
            }
        } finally {
            app()->instance('request', $previous);
        }

        return [
            'path' => $path,
            'status' => $response->getStatusCode(),
            'redirects' => $redirects,
            'content' => (string) $response->getContent(),
            'ms' => (hrtime(true) - $started) / 1e6,
            'headers' => [
                'last-modified' => $response->headers->get('Last-Modified'),
                'etag' => $response->headers->get('ETag'),
                'cache-control' => $response->headers->get('Cache-Control'),
            ],
        ];
    }

    /**
     * @param  list<string>  $redirects
     */
    private function read(string $path, int $status, array $redirects, string $html): RenderedPage
    {
        if (! str_contains($html, '<html')) {
            return new RenderedPage($path, $status, $redirects, null, null, null, null, [], [], [], [], [], [], [], mb_strlen($html));
        }

        $document = HTMLDocument::createFromString($html, LIBXML_NOERROR);
        $text = fn (?Element $element): ?string => $element === null ? null : trim((string) preg_replace('/\s+/u', ' ', $element->textContent ?? ''));
        $all = fn (string $selector): array => array_values(array_filter(array_map($text, iterator_to_array($document->querySelectorAll($selector))), fn (?string $value): bool => $value !== null && $value !== ''));

        $jsonLd = [];
        foreach ($document->querySelectorAll('script[type="application/ld+json"]') as $script) {
            $decoded = json_decode((string) $script->textContent, true);
            if (is_array($decoded)) {
                array_push($jsonLd, ...(array_is_list($decoded) ? $decoded : [$decoded]));
            }
        }

        $ownHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $links = [];
        foreach ($document->querySelectorAll('a[href]') as $anchor) {
            $href = (string) $anchor->getAttribute('href');
            $host = parse_url($href, PHP_URL_HOST);
            $linkPath = parse_url($href, PHP_URL_PATH);
            $query = parse_url($href, PHP_URL_QUERY);

            if (($host === null || $host === $ownHost) && is_string($linkPath) && str_starts_with($linkPath, '/')) {
                $full = $linkPath.($query ? '?'.$query : '');
                $links[$full.'|'.$text($anchor)] = ['path' => $full, 'text' => (string) $text($anchor)];
            }
        }

        $images = [];
        foreach ($document->querySelectorAll('img') as $image) {
            $images[] = [
                'src' => (string) $image->getAttribute('src'),
                'alt' => $image->getAttribute('alt'),
                'width' => $image->getAttribute('width'),
                'height' => $image->getAttribute('height'),
                'loading' => $image->getAttribute('loading'),
            ];
        }

        return new RenderedPage(
            path: $path,
            status: $status,
            redirects: $redirects,
            title: $text($document->querySelector('title')),
            description: $document->querySelector('meta[name="description"]')?->getAttribute('content'),
            canonical: $document->querySelector('link[rel="canonical"]')?->getAttribute('href'),
            robots: $document->querySelector('meta[name="robots"]')?->getAttribute('content'),
            h1: $all('h1'),
            h2: $all('h2'),
            h3: $all('h3'),
            jsonLdTypes: array_values(array_unique(array_map(fn (array $block): string => (string) ($block['@type'] ?? '?'), $jsonLd))),
            jsonLd: $jsonLd,
            links: array_values($links),
            images: $images,
            textLength: mb_strlen((string) $text($document->body)),
            bodyText: (string) $text($document->body),
        );
    }
}
