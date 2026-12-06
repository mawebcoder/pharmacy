<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Support;

/**
 * What a page of the site shows search engines, read from its HTML by AppPageRenderer.
 */
final readonly class RenderedPage
{
    /**
     * @param  list<string>  $redirects  the paths followed before the final response
     * @param  list<string>  $h1
     * @param  list<string>  $h2
     * @param  list<string>  $h3
     * @param  list<string>  $jsonLdTypes
     * @param  list<array<string, mixed>>  $jsonLd
     * @param  list<array{path: string, text: string}>  $links  internal links (path with its query string)
     * @param  list<array{src: string, alt: string|null, width: string|null, height: string|null, loading: string|null}>  $images
     */
    public function __construct(
        public string $path,
        public int $status,
        public array $redirects,
        public ?string $title,
        public ?string $description,
        public ?string $canonical,
        public ?string $robots,
        public array $h1,
        public array $h2,
        public array $h3,
        public array $jsonLdTypes,
        public array $jsonLd,
        public array $links,
        public array $images,
        public int $textLength,
        public float $renderMs = 0.0,
        public ?string $lastModified = null,
        public ?string $etag = null,
        public string $bodyText = '',
    ) {}

    public function isNoindex(): bool
    {
        return $this->robots !== null && str_contains($this->robots, 'noindex');
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        return [
            'path' => $this->path,
            'status' => $this->status,
            'redirects' => $this->redirects,
            'title' => $this->title,
            'title_length' => $this->title === null ? 0 : mb_strlen($this->title),
            'description' => $this->description,
            'description_length' => $this->description === null ? 0 : mb_strlen($this->description),
            'canonical' => $this->canonical,
            'robots' => $this->robots,
            'h1' => $this->h1,
            'json_ld_types' => $this->jsonLdTypes,
            'render_ms' => round($this->renderMs),
        ];
    }
}
