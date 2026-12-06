<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Mcp\Support\AppPageRenderer;
use App\Modules\Seo\Mcp\Support\SeoIssue;
use App\Modules\Seo\Mcp\Support\SeoPageChecks;
use App\Modules\Seo\Mcp\Support\SeoTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('seo_audit_core_web_vitals_and_images')]
#[Description('Image checks from the rendered HTML of up to 20 pages: images without alt or with stuffed alt, without width/height (layout shift, CLS), a lazy-loaded first image (slows LCP), formats in use. Core Web Vitals measurements (LCP ≤ 2.5 s, INP ≤ 200 ms, CLS ≤ 0.1) need field data and arrive in phase 3: cwv is null until then.')]
#[IsReadOnly]
final class SeoAuditCoreWebVitalsAndImages extends SeoTool
{
    public function handle(Request $request, AppPageRenderer $renderer): Response|ResponseFactory
    {
        $input = $request->validate([
            'urls' => ['required', 'array', 'min:1', 'max:20'],
            'urls.*' => ['string', 'max:2048'],
            'page_type' => ['sometimes', 'string', 'in:pdp,plp,home,static'],
        ]);
        $pages = [];

        try {
            foreach ($input['urls'] as $address) {
                $page = $renderer->render($address);
                $formats = array_count_values(array_map(fn (array $image): string => strtolower(pathinfo((string) parse_url($image['src'], PHP_URL_PATH), PATHINFO_EXTENSION)) ?: 'unknown', $page->images));
                $pages[] = [
                    'path' => $page->path,
                    'images' => count($page->images),
                    'formats' => $formats,
                    'issues' => SeoIssue::sorted(SeoPageChecks::images($page, ['path' => $page->path])),
                ];
            }
        } catch (SeoProposalRefused $refused) {
            return $this->refused($refused);
        }

        return $this->answer(['pages' => $pages, 'cwv' => null, 'cwv_hint' => 'phase 3: CrUX and PageSpeed Insights']);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'urls' => $schema->array()->max(20)->items($schema->string())->description('Site paths.')->required(),
            'page_type' => $schema->string()->enum(['pdp', 'plp', 'home', 'static']),
        ];
    }
}
