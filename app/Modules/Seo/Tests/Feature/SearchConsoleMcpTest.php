<?php

declare(strict_types=1);

use App\Modules\Catalog\Models\Category;
use App\Modules\Seo\Mcp\HutanaSeoServer;
use App\Modules\Seo\Mcp\Tools\GscComparePeriods;
use App\Modules\Seo\Mcp\Tools\GscInspectUrl;
use App\Modules\Seo\Mcp\Tools\GscListSitemaps;
use App\Modules\Seo\Mcp\Tools\GscQueryPerformance;
use App\Modules\Seo\Mcp\Tools\SeoDetectContentDecay;
use App\Modules\Seo\Mcp\Tools\SeoDetectQueryCannibalization;
use App\Modules\Seo\Mcp\Tools\SeoFindCtrAnomalies;
use App\Modules\Seo\Mcp\Tools\SeoFindStrikingDistance;
use App\Modules\Seo\Mcp\Tools\SeoMapKeywordsToUrls;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/*
| Google Search Console through the SEO MCP server (user decision, 2026-12-07): read-only tools signed in as a service
| account (GSC_CREDENTIALS) on sc-domain:hutana.ir, with plain HTTP calls and a JWT signed by openssl. Google is
| faked; no request leaves the test.
*/

const GSC_TOKEN = 'ya29.test-access-token';

const GSC_ACCOUNT = 'hutana-seo@hutana-test.iam.gserviceaccount.com';

const GSC_QUERY_URL = 'https://www.googleapis.com/webmasters/v3/sites/sc-domain%3Ahutana.ir/searchAnalytics/query';

/**
 * A service account key made for the test, set as GSC_CREDENTIALS; returns its public key.
 */
function connectSearchConsole(): string
{
    $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($key, $privateKey);

    config([
        'services.search_console.credentials' => json_encode(['type' => 'service_account', 'client_email' => GSC_ACCOUNT, 'private_key' => $privateKey]),
        'services.search_console.property' => 'sc-domain:hutana.ir',
    ]);

    return openssl_pkey_get_details($key)['key'];
}

/**
 * Google's answers: the token, then search analytics rows chosen by the request (dimensions and start date).
 *
 * @param  callable(array<string, mixed>): list<array<string, mixed>>  $rows
 * @param  array<string, mixed>  $other  more URL patterns
 */
function fakeGoogle(callable $rows, array $other = []): void
{
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => GSC_TOKEN, 'expires_in' => 3599, 'token_type' => 'Bearer']),
        GSC_QUERY_URL => fn (Request $request) => Http::response(['rows' => $rows($request->data())]),
        ...$other,
    ]);
}

function gscRow(array $keys, int $clicks, int $impressions, float $position): array
{
    return ['keys' => $keys, 'clicks' => $clicks, 'impressions' => $impressions, 'ctr' => $impressions === 0 ? 0 : $clicks / $impressions, 'position' => $position];
}

beforeEach(fn () => Http::preventStrayRequests());

it('answers phase_not_enabled without credentials and calls nothing', function (string $tool, array $input): void {
    config(['services.search_console.credentials' => null]);
    Http::fake();

    HutanaSeoServer::tool($tool, $input)->assertHasErrors(['phase_not_enabled']);
    Http::assertNothingSent();
})->with([
    'performance' => [GscQueryPerformance::class, []],
    'compare' => [GscComparePeriods::class, []],
    'striking distance' => [SeoFindStrikingDistance::class, []],
    'decay' => [SeoDetectContentDecay::class, []],
    'ctr' => [SeoFindCtrAnomalies::class, []],
    'cannibalization' => [SeoDetectQueryCannibalization::class, []],
    'inspection' => [GscInspectUrl::class, ['urls' => ['/']]],
    'sitemaps' => [GscListSitemaps::class, []],
]);

it('signs in as the service account with a signed JWT and reads performance read-only, cached', function (): void {
    $publicKey = connectSearchConsole();
    fakeGoogle(fn (array $body): array => [gscRow(['شامپو ضد ریزش', 'https://hutana.ir/categories/hair-care'], 12, 400, 6.43)]);
    $input = ['dimensions' => ['query', 'page'], 'start_date' => '2026-11-01', 'end_date' => '2026-11-28', 'filters' => [['dimension' => 'query', 'operator' => 'contains', 'expression' => 'شامپو']], 'row_limit' => 10];

    HutanaSeoServer::tool(GscQueryPerformance::class, $input)
        ->assertOk()
        ->assertSee(['شامپو ضد ریزش', '/categories/hair-care', '"position":6.4', '"ctr":0.03']);
    HutanaSeoServer::tool(GscQueryPerformance::class, $input)->assertOk();

    Http::assertSentCount(2);
    Http::assertSent(function (Request $request) use ($publicKey): bool {
        if ($request->url() !== 'https://oauth2.googleapis.com/token') {
            return false;
        }

        [$header, $claims, $signature] = explode('.', $request['assertion']);
        $decode = fn (string $part): string => base64_decode(strtr($part, '-_', '+/'));

        return $request['grant_type'] === 'urn:ietf:params:oauth:grant-type:jwt-bearer'
            && openssl_verify("{$header}.{$claims}", $decode($signature), $publicKey, OPENSSL_ALGO_SHA256) === 1
            && json_decode($decode($claims), true)['iss'] === GSC_ACCOUNT
            && json_decode($decode($claims), true)['scope'] === 'https://www.googleapis.com/auth/webmasters.readonly';
    });
    Http::assertSent(fn (Request $request): bool => $request->url() === GSC_QUERY_URL
        && $request->hasHeader('Authorization', 'Bearer '.GSC_TOKEN)
        && $request['startDate'] === '2026-11-01' && $request['endDate'] === '2026-11-28'
        && $request['dimensions'] === ['query', 'page'] && $request['rowLimit'] === 10
        && $request['dimensionFilterGroups'][0]['filters'][0] === ['dimension' => 'query', 'operator' => 'contains', 'expression' => 'شامپو']);
});

it('reports a Google error as search_console_failed without credentials in the answer', function (): void {
    connectSearchConsole();
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => GSC_TOKEN, 'expires_in' => 3599]),
        GSC_QUERY_URL => Http::response(['error' => ['code' => 403, 'message' => 'User does not have sufficient permission for site.']], 403),
    ]);

    HutanaSeoServer::tool(GscQueryPerformance::class, [])
        ->assertHasErrors(['search_console_failed', 'sufficient permission'])
        ->assertDontSee([GSC_TOKEN, 'PRIVATE KEY']);
});

it('compares the last days with the days before and with a year earlier', function (string $compareTo, string $baselineStart): void {
    connectSearchConsole();
    fakeGoogle(fn (array $body): array => $body['startDate'] === $baselineStart
        ? [gscRow(['کرم ضد آفتاب'], 50, 1000, 4.0), gscRow(['سرم ویتامین سی'], 5, 100, 9.0)]
        : [gscRow(['کرم ضد آفتاب'], 20, 900, 7.5), gscRow(['شامپو بچه'], 8, 80, 5.0)]);

    $response = HutanaSeoServer::tool(GscComparePeriods::class, ['start_date' => '2026-11-01', 'end_date' => '2026-11-28', 'compare_to' => $compareTo, 'dimensions' => ['query']]);

    $response->assertOk()->assertSee([$baselineStart, '"clicks_before":50', '"clicks_after":20', '"clicks_change":-30', '"clicks_change_percent":-60', '"position_change":3.5', 'شامپو بچه', 'سرم ویتامین سی']);
})->with([
    'previous 28 days' => ['previous', '2026-10-04'],
    'a year earlier' => ['year_over_year', '2025-11-01'],
]);

it('finds pages whose clicks fell past the threshold, not small dips or small pages', function (): void {
    connectSearchConsole();
    fakeGoogle(fn (array $body): array => $body['startDate'] === '2026-10-04'
        ? [gscRow(['https://hutana.ir/brands/decayed'], 100, 3000, 5.0), gscRow(['https://hutana.ir/brands/steady'], 100, 3000, 5.0), gscRow(['https://hutana.ir/brands/tiny'], 5, 50, 5.0)]
        : [gscRow(['https://hutana.ir/brands/decayed'], 40, 2000, 9.0), gscRow(['https://hutana.ir/brands/steady'], 90, 3000, 5.0)]);

    HutanaSeoServer::tool(SeoDetectContentDecay::class, ['start_date' => '2026-11-01', 'end_date' => '2026-11-28', 'dimensions' => ['page']])
        ->assertOk()
        ->assertSee(['/brands/decayed', '"clicks_change_percent":-60'])
        ->assertDontSee(['/brands/steady', '/brands/tiny']);
});

it('lists striking-distance queries with the page Google ranks and Hutana\'s own landing page', function (): void {
    connectSearchConsole();
    $category = Category::factory()->create([Category::COLUMN_NAME_FA => 'شامپو ضد شوره', Category::COLUMN_SLUG => 'anti-dandruff-shampoo']);
    fakeGoogle(fn (array $body): array => $body['dimensions'] === ['query']
        ? [gscRow(['شامپو ضد شوره'], 6, 300, 8.2), gscRow(['کرم مرطوب کننده'], 90, 900, 2.1), gscRow(['ژل شستشو'], 1, 20, 12.0)]
        : [gscRow(['شامپو ضد شوره', 'https://hutana.ir/products/some-shampoo'], 4, 250, 8.0), gscRow(['شامپو ضد شوره', 'https://hutana.ir/categories/anti-dandruff-shampoo'], 2, 50, 11.0)]);

    $response = HutanaSeoServer::tool(SeoFindStrikingDistance::class, ['start_date' => '2026-11-01', 'end_date' => '2026-11-28']);

    $response->assertOk()
        ->assertSee(['شامپو ضد شوره', '/products/some-shampoo', $category->url(), '"landing_matches_ranking":false'])
        ->assertDontSee(['کرم مرطوب کننده', 'ژل شستشو']);
    HutanaSeoServer::tool(SeoMapKeywordsToUrls::class, ['keywords' => ['شامپو ضد شوره']])->assertOk()->assertSee($category->url());
});

it('flags top-10 queries with a CTR far below their position and shows the page\'s current title', function (): void {
    connectSearchConsole();
    $category = Category::factory()->create([Category::COLUMN_NAME_FA => 'مراقبت مو', Category::COLUMN_SEO_TITLE => 'محصولات مراقبت مو']);
    $page = 'https://hutana.ir'.parse_url($category->url(), PHP_URL_PATH);
    fakeGoogle(fn (array $body): array => [
        gscRow(['مراقبت مو', $page], 2, 1000, 2.0),
        gscRow(['خرید شامپو', 'https://hutana.ir/brands/good'], 160, 1000, 2.0),
        gscRow(['ماسک مو', 'https://hutana.ir/brands/deep'], 1, 1000, 15.0),
    ]);

    HutanaSeoServer::tool(SeoFindCtrAnomalies::class, ['start_date' => '2026-11-01', 'end_date' => '2026-11-28'])
        ->assertOk()
        ->assertSee(['مراقبت مو', '"expected_ctr":0.16', '"expected_from":"benchmark"', '"missed_clicks":158', 'محصولات مراقبت مو | هوتانا'])
        ->assertDontSee(['خرید شامپو', 'ماسک مو']);
});

it('finds queries where two or more Hutana pages share the impressions', function (): void {
    connectSearchConsole();
    fakeGoogle(fn (array $body): array => [
        gscRow(['سرم هیالورونیک', 'https://hutana.ir/categories/serum'], 10, 300, 6.0),
        gscRow(['سرم هیالورونیک', 'https://hutana.ir/products/hyaluronic-serum'], 15, 200, 7.0),
        gscRow(['سرم هیالورونیک', 'https://hutana.ir/tags/rare'], 0, 3, 40.0),
        gscRow(['کرم دور چشم', 'https://hutana.ir/categories/eye'], 5, 400, 5.0),
    ]);

    HutanaSeoServer::tool(SeoDetectQueryCannibalization::class, ['start_date' => '2026-11-01', 'end_date' => '2026-11-28'])
        ->assertOk()
        ->assertSee(['سرم هیالورونیک', '"main_page":"https://hutana.ir/products/hyaluronic-serum"', '"impression_share":0.6'])
        ->assertDontSee(['کرم دور چشم', '/tags/rare']);
});

it('inspects site paths only, with coverage, last crawl and a canonical mismatch', function (): void {
    connectSearchConsole();
    fakeGoogle(fn (array $body): array => [], [
        'searchconsole.googleapis.com/v1/urlInspection/index:inspect' => Http::response(['inspectionResult' => ['indexStatusResult' => [
            'verdict' => 'NEUTRAL',
            'coverageState' => 'Crawled - currently not indexed',
            'googleCanonical' => 'https://hutana.ir/products/a',
            'userCanonical' => 'https://hutana.ir/products/a?color=red',
            'lastCrawlTime' => '2026-11-20T08:00:00Z',
        ]]]),
    ]);

    HutanaSeoServer::tool(GscInspectUrl::class, ['urls' => ['https://evil.example/x']])->assertHasErrors(['invalid_path']);
    HutanaSeoServer::tool(GscInspectUrl::class, ['urls' => ['/products/a?color=red']])
        ->assertOk()
        ->assertSee(['Crawled - currently not indexed', '"canonical_mismatch":true', '2026-11-20T08:00:00Z']);

    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'urlInspection')
        && $request['inspectionUrl'] === 'https://hutana.ir/products/a?color=red' && $request['siteUrl'] === 'sc-domain:hutana.ir');
});

it('lists the submitted sitemaps and their status', function (): void {
    connectSearchConsole();
    fakeGoogle(fn (array $body): array => [], [
        'www.googleapis.com/webmasters/v3/sites/sc-domain%3Ahutana.ir/sitemaps' => Http::response(['sitemap' => [[
            'path' => 'https://hutana.ir/sitemap.xml', 'lastDownloaded' => '2026-12-05T10:00:00Z', 'isSitemapsIndex' => true,
            'isPending' => false, 'errors' => '0', 'warnings' => '2', 'contents' => [['type' => 'web', 'submitted' => '106', 'indexed' => '0']],
        ]]]),
    ]);

    HutanaSeoServer::tool(GscListSitemaps::class)
        ->assertOk()
        ->assertSee(['https://hutana.ir/sitemap.xml', '"warnings":2', '"submitted":106', '"is_sitemaps_index":true']);
});
