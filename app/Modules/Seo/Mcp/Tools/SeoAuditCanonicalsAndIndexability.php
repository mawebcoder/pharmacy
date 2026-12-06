<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Enums\SeoEntityType;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Mcp\Support\AppPageRenderer;
use App\Modules\Seo\Mcp\Support\EntityFacts;
use App\Modules\Seo\Mcp\Support\RenderedPage;
use App\Modules\Seo\Mcp\Support\SeoIssue;
use App\Modules\Seo\Mcp\Support\SeoTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('seo_audit_canonicals_and_indexability')]
#[Description('Renders the public pages of one record type inside the app and reports their canonical and robots, whether they are indexable and why not, and checks the rules: indexable pages canonical to themselves (absolute URL), filter/sort variants noindex with a canonical to the clean page, ?page=2 canonical to itself, empty listings noindex. Reports problems; it changes nothing (canonical and noindex are set by code).')]
#[IsReadOnly]
final class SeoAuditCanonicalsAndIndexability extends SeoTool
{
    private const int MAX = 50;

    public function handle(Request $request, AppPageRenderer $renderer): Response|ResponseFactory
    {
        $input = $request->validate([
            'entity_type' => ['required', 'string', 'in:'.implode(',', array_column(SeoEntityType::cases(), 'value'))],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX],
            'include_query_variants' => ['sometimes', 'boolean'],
        ]);
        $type = SeoEntityType::from($input['entity_type']);
        $records = EntityFacts::query($type)->orderBy('id')->get()->filter(fn (Model $record): bool => EntityFacts::isPublic($record))->take((int) ($input['limit'] ?? 20));
        $pages = [];
        $issues = [];

        try {
            foreach ($records as $record) {
                $url = $type->url($record);
                $page = $renderer->render($url);
                $reason = EntityFacts::noindexReason($record);
                $pages[] = ['id' => (int) $record->getKey(), 'url' => $url, 'status' => $page->status, 'render_ms' => round($page->renderMs), 'canonical' => $page->canonical, 'robots' => $page->robots, 'noindex_reason' => $page->isNoindex() ? ($reason ?? 'route_or_query') : null];
                $issues = [...$issues, ...$this->rules($page, $url, $reason)];

                if (($input['include_query_variants'] ?? true) && in_array($type, [SeoEntityType::Category, SeoEntityType::Subcategory, SeoEntityType::Brand, SeoEntityType::Tag, SeoEntityType::Collection], true)) {
                    $issues = [...$issues, ...$this->variants($renderer, $url)];
                }
            }
        } catch (SeoProposalRefused $refused) {
            return $this->refused($refused);
        }

        $empty = count(array_filter($pages, fn (array $page): bool => $page['noindex_reason'] === 'no_product_for_sale'));

        return $this->answer(['pages' => $pages, 'empty_listings' => $empty, 'issues' => SeoIssue::sorted($issues)]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'entity_type' => $schema->string()->enum(array_column(SeoEntityType::cases(), 'value'))->required(),
            'limit' => $schema->integer()->description('Pages to render, default 20, max 50.'),
            'include_query_variants' => $schema->boolean()->description('Also render ?sort=, a filter, ?page=2 and a utm_ link of each listing (default true).'),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rules(RenderedPage $page, string $url, ?string $reason): array
    {
        $at = ['path' => $page->path];

        if ($page->status !== 200) {
            return [SeoIssue::make('page_status', "{$url} answers {$page->status}.", $at)];
        }

        if ($page->isNoindex()) {
            return $reason === null ? [] : [SeoIssue::make('noindex_empty', 'No product for sale, so noindex; it returns when products are on sale.', $at)];
        }

        if ($page->canonical === null || ! str_starts_with($page->canonical, 'http')) {
            return [SeoIssue::make('canonical_relative', 'Missing or relative canonical.', $at)];
        }

        return rawurldecode($page->canonical) === rawurldecode($url) ? [] : [SeoIssue::make('canonical_not_self', "Canonical {$page->canonical} instead of {$url}.", $at)];
    }

    /**
     * @return list<array<string, mixed>>
     *
     * @throws SeoProposalRefused
     */
    private function variants(AppPageRenderer $renderer, string $url): array
    {
        $issues = [];
        $path = (string) parse_url($url, PHP_URL_PATH);

        foreach (['?sort=price_asc', '?min=1000', '?utm_source=test', '?page=2'] as $query) {
            $page = $renderer->render($path.$query);
            $at = ['path' => $page->path];

            if ($page->status !== 200) {
                continue;
            }

            $tracking = str_starts_with($query, '?utm_');
            $paged = str_starts_with($query, '?page=');

            if (! $tracking && ! $paged && ! $page->isNoindex()) {
                $issues[] = SeoIssue::make('facet_not_noindex', "{$path}{$query} is indexable; filters and sorting must be noindex.", $at);
            }

            $expected = $paged ? $url.'?page=2' : $url;

            if (! $page->isNoindex() && rawurldecode((string) $page->canonical) !== rawurldecode($expected)) {
                $issues[] = SeoIssue::make('canonical_not_self', "{$path}{$query} has canonical {$page->canonical}, expected {$expected}.", $at);
            }

            if ($page->isNoindex() && ! $tracking && ! $paged && rawurldecode((string) $page->canonical) !== rawurldecode($url)) {
                $issues[] = SeoIssue::make('canonical_not_self', "{$path}{$query} should point its canonical to {$url}.", $at);
            }
        }

        return $issues;
    }
}
