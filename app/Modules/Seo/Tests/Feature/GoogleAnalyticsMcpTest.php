<?php

declare(strict_types=1);

use App\Modules\Seo\Mcp\HutanaSeoServer;
use App\Modules\Seo\Mcp\Tools\Ga4CreateKeyEvents;
use App\Modules\Seo\Mcp\Tools\Ga4Funnel;
use App\Modules\Seo\Mcp\Tools\Ga4ListEvents;
use App\Modules\Seo\Mcp\Tools\Ga4Realtime;
use App\Modules\Seo\Mcp\Tools\Ga4RunReport;
use App\Modules\Seo\Mcp\Tools\MarketingGetContext;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/*
| Google Analytics 4 through the SEO MCP server (owner, 2026-12-10): read-only aggregate reports, the funnel, the events
| received and realtime, signed in as Search Console's service account (or GA4_CREDENTIALS) on GA4_PROPERTY_ID, with
| plain HTTP calls and a JWT signed by openssl. Google is faked; no request leaves the test.
*/

const GA4_TOKEN = 'ya29.ga4-test-token';

const GA4_PROPERTY = '512345678';

const GA4_REPORT_URL = 'https://analyticsdata.googleapis.com/v1beta/properties/512345678:runReport';

/**
 * A service account key made for the test, set as Search Console's key, and the property id.
 */
function connectGoogleAnalytics(): void
{
    $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($key, $privateKey);

    config([
        'services.search_console.credentials' => json_encode(['type' => 'service_account', 'client_email' => 'hutana-seo@hutana-test.iam.gserviceaccount.com', 'private_key' => $privateKey]),
        'services.google_analytics.property_id' => GA4_PROPERTY,
        'services.google_analytics.credentials' => null,
    ]);
}

/**
 * A Data API answer: the dimension and metric headers, then the rows as [dimension values, metric values].
 *
 * @param  list<string>  $dimensions
 * @param  array<string, string>  $metrics  name => type
 * @param  list<array{0: list<string>, 1: list<string>}>  $rows
 * @param  list<string>  $totals
 * @return array<string, mixed>
 */
function ga4Answer(array $dimensions, array $metrics, array $rows, array $totals = []): array
{
    return [
        'dimensionHeaders' => array_map(fn (string $name): array => ['name' => $name], $dimensions),
        'metricHeaders' => array_map(fn (string $name, string $type): array => ['name' => $name, 'type' => $type], array_keys($metrics), $metrics),
        'rows' => array_map(fn (array $row): array => [
            'dimensionValues' => array_map(fn (string $value): array => ['value' => $value], $row[0]),
            'metricValues' => array_map(fn (string $value): array => ['value' => $value], $row[1]),
        ], $rows),
        'totals' => $totals === [] ? [] : [['metricValues' => array_map(fn (string $value): array => ['value' => $value], $totals)]],
        'rowCount' => count($rows),
    ];
}

beforeEach(fn () => Http::preventStrayRequests());

it('answers phase_not_enabled without a property id or a key, and says so in the marketing context', function (string $tool, array $arguments): void {
    Http::fake();
    config(['services.google_analytics.property_id' => null, 'services.google_analytics.credentials' => null, 'services.search_console.credentials' => null]);

    HutanaSeoServer::tool($tool, $arguments)->assertHasErrors(['phase_not_enabled']);
    HutanaSeoServer::tool(MarketingGetContext::class)->assertOk()->assertSee('"ga4":false');
    Http::assertNothingSent();
})->with([
    'report' => [Ga4RunReport::class, ['metrics' => ['sessions']]],
    'funnel' => [Ga4Funnel::class, []],
    'events' => [Ga4ListEvents::class, []],
    'realtime' => [Ga4Realtime::class, []],
]);

it('signs in with the Search Console account for analytics.readonly and reports sessions and revenue by channel, numbers as numbers', function (): void {
    connectGoogleAnalytics();
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => GA4_TOKEN, 'expires_in' => 3599]),
        GA4_REPORT_URL => Http::response(ga4Answer(
            ['sessionDefaultChannelGroup'],
            ['sessions' => 'TYPE_INTEGER', 'engagementRate' => 'TYPE_FLOAT', 'purchaseRevenue' => 'TYPE_CURRENCY'],
            [[['Organic Search'], ['120', '0.61234', '4500000']], [['Direct'], ['80', '0.5', '0']]],
            ['200', '0.57', '4500000'],
        )),
    ]);

    HutanaSeoServer::tool(Ga4RunReport::class, ['dimensions' => ['sessionDefaultChannelGroup'], 'metrics' => ['sessions', 'engagementRate', 'purchaseRevenue'], 'days' => 7])->assertOk()
        ->assertSee(['"sessionDefaultChannelGroup":"Organic Search"', '"sessions":120', '"engagementRate":0.6123', '"purchaseRevenue":4500000', '"totals":{"sessions":200', 'toman sent labelled USD'])
        ->assertDontSee('private_key');

    Http::assertSent(function (Request $request): bool {
        if ($request->url() !== 'https://oauth2.googleapis.com/token') {
            return false;
        }

        $claims = explode('.', (string) $request['assertion'])[1];

        return json_decode(base64_decode(strtr($claims, '-_', '+/')), true)['scope'] === 'https://www.googleapis.com/auth/analytics.readonly';
    });
    Http::assertSent(fn (Request $request): bool => $request->url() === GA4_REPORT_URL
        && $request->hasHeader('Authorization', 'Bearer '.GA4_TOKEN)
        && $request['dateRanges'][0]['endDate'] === now()->subDay()->toDateString()
        && $request['orderBys'][0]['metric']['metricName'] === 'sessions');
});

it('puts the period before beside each row when asked to compare', function (): void {
    connectGoogleAnalytics();
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => GA4_TOKEN, 'expires_in' => 3599]),
        GA4_REPORT_URL => fn (Request $request) => Http::response(ga4Answer(['landingPage'], ['sessions' => 'TYPE_INTEGER'],
            $request['dateRanges'][0]['endDate'] === now()->subDay()->toDateString() ? [[['/cart'], ['30']]] : [[['/cart'], ['20']]])),
    ]);

    HutanaSeoServer::tool(Ga4RunReport::class, ['dimensions' => ['landingPage'], 'metrics' => ['sessions'], 'compare' => 'previous'])->assertOk()
        ->assertSee(['"landingPage":"/cart"', '"sessions":30', '"sessions_before":20', '"sessions_change_percent":50', '"baseline_period"']);
});

it('refuses dimensions and metrics that are not on the lists, such as visitor ids', function (array $arguments): void {
    connectGoogleAnalytics();
    Http::fake();

    HutanaSeoServer::tool(Ga4RunReport::class, $arguments)->assertHasErrors();
    Http::assertNothingSent();
})->with([
    'client id' => [['dimensions' => ['clientId'], 'metrics' => ['sessions']]],
    'unknown metric' => [['metrics' => ['userLifetimeValue']]],
    'no metric' => [['dimensions' => ['date']]],
    'order by a metric not asked for' => [['metrics' => ['sessions'], 'order_by' => 'totalUsers']],
]);

it('builds the shopping funnel and lists the steps the site does not send yet', function (): void {
    connectGoogleAnalytics();
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => GA4_TOKEN, 'expires_in' => 3599]),
        GA4_REPORT_URL => Http::response(ga4Answer(['eventName'], ['totalUsers' => 'TYPE_INTEGER', 'eventCount' => 'TYPE_INTEGER'], [
            [['view_item'], ['400', '900']],
            [['add_to_cart'], ['100', '160']],
            [['purchase'], ['20', '22']],
        ])),
    ]);

    HutanaSeoServer::tool(Ga4Funnel::class)->assertOk()
        ->assertSee(['"step":"view_item","users":400', '"step":"add_to_cart","users":100,"events":160,"of_previous":0.25,"of_first":0.25', '"step":"purchase","users":20'])
        ->assertSee('"missing_steps":["begin_checkout","add_shipping_info","add_payment_info"]');
});

it('lists the events received with the key events from the Admin API', function (): void {
    connectGoogleAnalytics();
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => GA4_TOKEN, 'expires_in' => 3599]),
        GA4_REPORT_URL => Http::response(ga4Answer(['eventName'], ['eventCount' => 'TYPE_INTEGER', 'totalUsers' => 'TYPE_INTEGER'], [[['page_view'], ['5000', '900']]])),
        'analyticsadmin.googleapis.com/v1beta/properties/512345678/keyEvents*' => Http::response(['keyEvents' => [['eventName' => 'purchase']]]),
    ]);

    HutanaSeoServer::tool(Ga4ListEvents::class)->assertOk()
        ->assertSee(['"event_name":"page_view","events":5000,"users":900,"is_key_event":false', '"key_events_not_received":["purchase"]']);
});

it('asks Google again for realtime every time', function (): void {
    connectGoogleAnalytics();
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => GA4_TOKEN, 'expires_in' => 3599]),
        'analyticsdata.googleapis.com/v1beta/properties/512345678:runRealtimeReport' => fn (Request $request) => Http::response($request['dimensions'] === []
            ? ga4Answer([], ['activeUsers' => 'TYPE_INTEGER'], [[[], ['5']]], ['5'])
            : ga4Answer(['eventName'], ['eventCount' => 'TYPE_INTEGER'], [[['add_to_cart'], ['3']]])),
    ]);

    HutanaSeoServer::tool(Ga4Realtime::class, ['minutes' => 10])->assertOk()->assertSee(['"active_users":5', '"eventName":"add_to_cart"', '"eventCount":3']);
    HutanaSeoServer::tool(Ga4Realtime::class, ['minutes' => 10])->assertOk();
    HutanaSeoServer::tool(MarketingGetContext::class)->assertOk()->assertSee('"ga4":true');

    // The token once, then per call the events by name and the active users without a dimension (never cached).
    Http::assertSentCount(5);
    Http::assertNotSent(fn (Request $request): bool => str_ends_with($request->url(), ':runRealtimeReport')
        && $request['dimensions'] !== [] && in_array(['name' => 'activeUsers'], $request['metrics'], true));
});

it('says what to fix when Google refuses the account', function (): void {
    connectGoogleAnalytics();
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => GA4_TOKEN, 'expires_in' => 3599]),
        GA4_REPORT_URL => Http::response(['error' => ['message' => 'User does not have sufficient permissions for this property.']], 403),
    ]);

    HutanaSeoServer::tool(Ga4RunReport::class, ['metrics' => ['sessions']])->assertHasErrors(['google_analytics_failed', 'must be a Viewer of property 512345678']);
});

it('marks key events only after the user\'s yes, with the edit scope, and says which already were', function (): void {
    connectGoogleAnalytics();
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => GA4_TOKEN, 'expires_in' => 3599]),
        'analyticsadmin.googleapis.com/v1beta/properties/512345678/keyEvents' => fn (Request $request) => $request->method() === 'POST'
            ? ($request['eventName'] === 'purchase' ? Http::response(['error' => ['message' => 'Already exists.']], 409) : Http::response(['eventName' => $request['eventName']]))
            : Http::response(['keyEvents' => [['eventName' => 'purchase'], ['eventName' => 'sign_up']]]),
        'analyticsadmin.googleapis.com/v1beta/properties/512345678/keyEvents*' => Http::response(['keyEvents' => [['eventName' => 'purchase'], ['eventName' => 'sign_up']]]),
    ]);

    HutanaSeoServer::tool(Ga4CreateKeyEvents::class, ['event_names' => ['sign_up']])->assertHasErrors(['user confirmed']);
    Http::assertNothingSent();

    HutanaSeoServer::tool(Ga4CreateKeyEvents::class, ['event_names' => ['sign_up', 'purchase'], 'user_confirmed' => true])->assertOk()
        ->assertSee(['"event_name":"sign_up","status":"created"', '"event_name":"purchase","status":"already"', '"key_events":["purchase","sign_up"]']);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST' && str_contains($request->url(), '/keyEvents') && $request['countingMethod'] === 'ONCE_PER_EVENT');
    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'oauth2.googleapis.com/token')
        && str_contains((string) base64_decode(strtr(explode('.', (string) $request['assertion'])[1], '-_', '+/')), 'analytics.edit'));
});

it('tells the user to grant Editor when Google refuses to mark a key event', function (): void {
    connectGoogleAnalytics();
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => GA4_TOKEN, 'expires_in' => 3599]),
        'analyticsadmin.googleapis.com/*' => Http::response(['error' => ['message' => 'The caller does not have permission']], 403),
    ]);

    HutanaSeoServer::tool(Ga4CreateKeyEvents::class, ['event_names' => ['purchase'], 'user_confirmed' => true])->assertHasErrors(['google_analytics_failed', 'an Editor to mark key events']);
});
