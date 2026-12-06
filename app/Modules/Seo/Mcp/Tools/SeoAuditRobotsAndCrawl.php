<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Http\Controllers\RobotsController;
use App\Modules\Seo\Mcp\Support\AppPageRenderer;
use App\Modules\Seo\Mcp\Support\HttpCachingCheck;
use App\Modules\Seo\Mcp\Support\SeoIssue;
use App\Modules\Seo\Mcp\Support\SeoTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('seo_audit_robots_and_crawl')]
#[Description('For up to 50 site paths, rendered inside the app: final status, server render time, Last-Modified/ETag and whether a conditional request gets 304, redirect hops (more than one is a chain), whether production robots.txt blocks the path, and noindex pages that robots.txt also blocks (Google cannot see a noindex it may not crawl). Also checks that robots.txt does not block CSS, JS or images. Uses the production robots rules even when run elsewhere.')]
#[IsReadOnly]
final class SeoAuditRobotsAndCrawl extends SeoTool
{
    private const int MAX = 50;

    public function handle(Request $request, AppPageRenderer $renderer, HttpCachingCheck $caching): Response|ResponseFactory
    {
        $input = $request->validate([
            'urls_or_paths' => ['required', 'array', 'min:1', 'max:'.self::MAX],
            'urls_or_paths.*' => ['string', 'max:2048'],
        ]);
        $results = [];
        $issues = [];

        try {
            foreach ($input['urls_or_paths'] as $address) {
                $path = AppPageRenderer::path($address);
                $blocked = self::blockedBy($path);
                $page = $renderer->render($path);
                $at = ['path' => $path];
                $results[] = ['path' => $path, 'status' => $page->status, 'final_path' => $page->path, 'redirects' => $page->redirects, 'robots_disallow' => $blocked, 'robots_meta' => $page->robots, 'render_ms' => round($page->renderMs), 'last_modified' => $page->lastModified, 'etag' => $page->etag];

                if (count($page->redirects) > 1) {
                    $issues[] = SeoIssue::make('redirect_chain', count($page->redirects).' redirect hops: '.implode(' → ', [...$page->redirects, $page->path]), $at);
                }

                if ($blocked !== null && $page->isNoindex()) {
                    $issues[] = SeoIssue::make('noindex_blocked_by_robots', "noindex, but robots.txt disallows {$blocked}, so Google cannot read the noindex; linked URLs may still be indexed without content.", $at);
                }
            }
        } catch (SeoProposalRefused $refused) {
            return $this->refused($refused);
        }

        $issues = [...$issues, ...$caching->run(array_slice(array_column($results, 'final_path'), 0, 5) ?: ['/'])];

        foreach (['/build/', '/css/', '/js/', '/storage/', '/media/'] as $asset) {
            if (($rule = self::blockedBy($asset)) !== null) {
                $issues[] = SeoIssue::make('robots_blocks_assets', "robots.txt rule {$rule} blocks {$asset}; Google needs CSS, JS and images to render pages.", []);
            }
        }

        return $this->answer([
            'robots_disallow' => RobotsController::CLOSED,
            'environment' => app()->environment(),
            'note' => app()->isProduction() ? null : 'Outside production robots.txt disallows everything; these results use the production rules.',
            'paths' => $results,
            'issues' => SeoIssue::sorted($issues),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return ['urls_or_paths' => $schema->array()->max(self::MAX)->items($schema->string())->description('Site paths such as /track or /products/x.')->required()];
    }

    private static function blockedBy(string $path): ?string
    {
        foreach (RobotsController::CLOSED as $rule) {
            if (str_starts_with($path, $rule)) {
                return $rule;
            }
        }

        return null;
    }
}
