<?php

declare(strict_types=1);

use App\Modules\Seo\Mcp\HutanaSeoServer;
use App\Modules\Seo\Mcp\Tools\MarketingGetContext;
use App\Modules\Seo\Mcp\Tools\SpeedFieldData;
use App\Modules\Seo\Mcp\Tools\SpeedFieldHistory;
use App\Modules\Seo\Mcp\Tools\SpeedLabTest;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/*
| Page speed through the SEO MCP server (owner, 2026-12-11): real Chrome users' Core Web Vitals (CrUX), their weekly
| history and Lighthouse lab tests (PageSpeed Insights), read-only, for hutana.ir's own pages only. Google is faked.
*/

beforeEach(function (): void {
    Http::preventStrayRequests();
    config(['app.url' => 'https://hutana.ir', 'services.pagespeed.api_key' => 'test-key']);
});

/**
 * @return array<string, mixed>
 */
function cruxMetric(int|float|string $p75, float $good, float $poor): array
{
    return ['percentiles' => ['p75' => $p75], 'histogram' => [['start' => 0, 'density' => $good], ['start' => 1, 'density' => 1 - $good - $poor], ['start' => 2, 'density' => $poor]]];
}

it('answers phase_not_enabled without a key and refuses other sites', function (): void {
    Http::fake();

    HutanaSeoServer::tool(SpeedLabTest::class, ['path' => 'https://example.com/'])->assertHasErrors();
    HutanaSeoServer::tool(SpeedLabTest::class, ['path' => '//example.com/x'])->assertHasErrors(['invalid_path']);

    config(['services.pagespeed.api_key' => null]);
    HutanaSeoServer::tool(SpeedFieldData::class)->assertHasErrors(['phase_not_enabled']);
    HutanaSeoServer::tool(MarketingGetContext::class)->assertOk()->assertSee('"pagespeed":false');
    Http::assertNothingSent();
});

it('rates the site\'s real phone visits and says when a page has too few', function (): void {
    Http::fake(fn (Request $request) => isset($request['url'])
        ? Http::response(['error' => ['message' => 'chrome ux report data not found']], 404)
        : Http::response(['record' => ['metrics' => [
            'largest_contentful_paint' => cruxMetric(3200, 0.6, 0.15),
            'interaction_to_next_paint' => cruxMetric(180, 0.8, 0.05),
            'cumulative_layout_shift' => cruxMetric('0.05', 0.9, 0.02),
        ], 'collectionPeriod' => ['firstDate' => ['year' => 2026, 'month' => 11, 'day' => 13], 'lastDate' => ['year' => 2026, 'month' => 12, 'day' => 10]]]]));

    HutanaSeoServer::tool(SpeedFieldData::class)->assertOk()
        ->assertSee(['"address":"https://hutana.ir"', '"form_factor":"PHONE"', '"has_data":true', '"label":"LCP","p75":3200,"rating":"needs_improvement"', '"label":"INP","p75":180,"rating":"good"', '"p75":0.05,"rating":"good"', '"last":"2026-12-10"'])
        ->assertDontSee('test-key');
    HutanaSeoServer::tool(SpeedFieldData::class, ['path' => '/products/urea-cream'])->assertOk()->assertSee(['"has_data":false', 'too few Chrome visits']);

    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'records:queryRecord') && ($request['origin'] ?? null) === 'https://hutana.ir' && $request['formFactor'] === 'PHONE');
});

it('gives the weekly trend and a Lighthouse test with its biggest opportunities', function (): void {
    Http::fake([
        'chromeuxreport.googleapis.com/*' => Http::response(['record' => [
            'metrics' => ['largest_contentful_paint' => ['percentilesTimeseries' => ['p75s' => [3400, 2900]]]],
            'collectionPeriods' => [
                ['firstDate' => ['year' => 2026, 'month' => 10, 'day' => 20], 'lastDate' => ['year' => 2026, 'month' => 11, 'day' => 16]],
                ['firstDate' => ['year' => 2026, 'month' => 10, 'day' => 27], 'lastDate' => ['year' => 2026, 'month' => 11, 'day' => 23]],
            ],
        ]]),
        'www.googleapis.com/pagespeedonline/*' => Http::response(['lighthouseResult' => [
            'categories' => ['performance' => ['score' => 0.48]],
            'audits' => [
                'largest-contentful-paint' => ['numericValue' => 5300.4, 'score' => 0.1],
                'unused-javascript' => ['title' => 'Reduce unused JavaScript', 'score' => 0.3, 'details' => ['overallSavingsMs' => 1200, 'overallSavingsBytes' => 210000], 'displayValue' => 'Potential savings of 205 KiB'],
                'uses-optimized-images' => ['title' => 'Efficiently encode images', 'score' => 0.95, 'details' => ['overallSavingsMs' => 50]],
            ],
        ], 'loadingExperience' => ['overall_category' => 'AVERAGE']]),
    ]);

    HutanaSeoServer::tool(SpeedFieldHistory::class)->assertOk()->assertSee(['"week_ending":"2026-11-16","LCP":3400', '"week_ending":"2026-11-23","LCP":2900']);
    HutanaSeoServer::tool(SpeedLabTest::class, ['path' => '/'])->assertOk()
        ->assertSee(['"performance_score":48', '"LCP_ms":5300.4', '"audit":"unused-javascript"', '"savings_ms":1200', '"field_category":"AVERAGE"'])
        ->assertDontSee('uses-optimized-images');

    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'runPagespeed') && str_contains($request->url(), 'strategy=mobile') && str_contains($request->url(), urlencode('https://hutana.ir/')));
});
