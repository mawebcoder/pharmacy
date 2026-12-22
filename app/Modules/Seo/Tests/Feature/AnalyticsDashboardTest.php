<?php

declare(strict_types=1);

use App\Modules\Identity\Database\Seeders\RolesSeeder;
use App\Modules\Identity\Enums\AdminRole;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Actions\RequestAnalyticsRefresh;
use App\Modules\Seo\Actions\RequestTagManagerRefresh;
use App\Modules\Seo\Enums\SearchConsoleSnapshotStatus;
use App\Modules\Seo\Filament\Pages\AnalyticsAcquisition;
use App\Modules\Seo\Filament\Pages\AnalyticsAudience;
use App\Modules\Seo\Filament\Pages\AnalyticsBehavior;
use App\Modules\Seo\Filament\Pages\AnalyticsEvents;
use App\Modules\Seo\Filament\Pages\AnalyticsFunnel;
use App\Modules\Seo\Filament\Pages\AnalyticsOverview;
use App\Modules\Seo\Filament\Pages\AnalyticsPages;
use App\Modules\Seo\Filament\Pages\AnalyticsProducts;
use App\Modules\Seo\Filament\Pages\TagManagerContainer;
use App\Modules\Seo\Jobs\BuildAnalyticsSnapshot;
use App\Modules\Seo\Jobs\BuildTagManagerSnapshot;
use App\Modules\Seo\Jobs\RefreshAnalyticsSnapshots;
use App\Modules\Seo\Mcp\HutanaSeoServer;
use App\Modules\Seo\Mcp\Support\GoogleAnalytics;
use App\Modules\Seo\Mcp\Support\SearchConsolePeriod;
use App\Modules\Seo\Mcp\Tools\MarketingRefreshGoogleReports;
use App\Modules\Seo\Models\AnalyticsSnapshot;
use App\Modules\Seo\Models\TagManagerSnapshot;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Console\Scheduling\Event as ScheduledEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

use function Pest\Livewire\livewire;

/*
| The GA4 and Tag Manager pages of the marketing panel (owner, 2026-12-19): eight pages over a saved GA4 snapshot and
| «کانتینر زنده» over a saved read of the GTM container. «به‌روزرسانی از گوگل», the nightly refresh and the MCP tool every
| skill calls queue jobs that ask Google again. Google is faked; no request leaves the test.
*/

const DASHBOARD_GA4_REPORT_URL = 'https://analyticsdata.googleapis.com/v1beta/properties/569066769:runReport';

const DASHBOARD_GTM_CONTAINER = 'https://tagmanager.googleapis.com/tagmanager/v2/accounts/6437039625/containers/327282608';

/**
 * A service account key made for the test, used for GA4 (property 569066769) and Tag Manager.
 */
function connectDashboardGoogle(): void
{
    $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($key, $privateKey);

    config([
        'services.search_console.credentials' => json_encode(['type' => 'service_account', 'client_email' => 'panel@hutana-test.iam.gserviceaccount.com', 'private_key' => $privateKey]),
        'services.google_analytics.property_id' => '569066769',
        'services.google_analytics.credentials' => null,
        'services.google_tag_manager.account_id' => '6437039625',
        'services.google_tag_manager.api_container_id' => '327282608',
        'services.google_tag_manager.workspace_id' => '2',
        'services.google_tag_manager.container_id' => 'GTM-MSTTDHZP',
    ]);
}

/**
 * A runReport answer for whatever was asked: one row per request whose dimensions are named after themselves
 * (eventName "add_to_cart"), every metric 3, and the totals; custom dimensions are refused as GA4 does before they are
 * registered.
 */
function dashboardGa4Answer(Request $request, int $sessions): Response|PromiseInterface
{
    $dimensions = array_column((array) $request['dimensions'], 'name');
    $metrics = array_column((array) $request['metrics'], 'name');

    if (array_filter($dimensions, fn (string $name): bool => str_starts_with($name, 'customEvent:')) !== []) {
        return Http::response(['error' => ['code' => 400, 'message' => 'Field customEvent:filter_type is not a valid dimension.']], 400);
    }

    $value = fn (string $metric): string => $metric === 'sessions' ? (string) $sessions : '3';
    $dimensionValue = fn (string $name): string => match ($name) {
        'date' => str_replace('-', '', (string) $request['dateRanges'][0]['startDate']),
        'eventName' => 'add_to_cart',
        'sessionDefaultChannelGroup' => 'Organic Search',
        default => $name,
    };

    return Http::response([
        'dimensionHeaders' => array_map(fn (string $name): array => ['name' => $name], $dimensions),
        'metricHeaders' => array_map(fn (string $name): array => ['name' => $name, 'type' => in_array($name, ['engagementRate', 'sessionKeyEventRate', 'bounceRate', 'purchaseRevenue', 'averageSessionDuration', 'averagePurchaseRevenue', 'eventCountPerUser'], true) ? 'TYPE_FLOAT' : 'TYPE_INTEGER'], $metrics),
        'rows' => $dimensions === [] ? [] : [[
            'dimensionValues' => array_map(fn (string $name): array => ['value' => $dimensionValue($name)], $dimensions),
            'metricValues' => array_map(fn (string $metric): array => ['value' => $value($metric)], $metrics),
        ]],
        'totals' => [['metricValues' => array_map(fn (string $metric): array => ['value' => $value($metric)], $metrics)]],
        'rowCount' => $dimensions === [] ? 0 : 1,
    ]);
}

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
    Http::preventStrayRequests();
    $this->seed(RolesSeeder::class);
    $this->admin = AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::SuperAdmin)->create();
    $this->actingAs($this->admin, 'admin');
});

describe('refresh', function (): void {
    beforeEach(fn () => Queue::fake());

    it('queues one GA4 fetch for the chosen period ending yesterday, and a second click waits for it', function (): void {
        livewire(AnalyticsFunnel::class, ['days' => 90, 'compare' => AnalyticsSnapshot::COMPARE_YEAR])->callAction('refresh');
        livewire(AnalyticsOverview::class, ['days' => 90, 'compare' => AnalyticsSnapshot::COMPARE_YEAR])->callAction('refresh');

        $snapshot = AnalyticsSnapshot::query()->sole();
        $period = SearchConsolePeriod::lastDays(90, CarbonImmutable::yesterday()->toDateString());
        expect($snapshot->getStatus())->toBe(SearchConsoleSnapshotStatus::Pending)
            ->and($snapshot->getRequestedBy())->toBe($this->admin->getKey())
            ->and($snapshot->getPeriod()->end->toDateString())->toBe(CarbonImmutable::yesterday()->toDateString())
            ->and($snapshot->getBaseline()->start->toDateString())->toBe($period->yearBefore()->start->toDateString());
        Queue::assertPushedOn('reports', BuildAnalyticsSnapshot::class, fn (BuildAnalyticsSnapshot $job): bool => $job->snapshotId === $snapshot->getId());
        Queue::assertPushed(BuildAnalyticsSnapshot::class, 1);
    });

    it('replaces a GA4 fetch stuck for too long', function (): void {
        $stuck = AnalyticsSnapshot::factory()->pending()->create(['created_at' => now()->subMinutes(RequestAnalyticsRefresh::STUCK_MINUTES + 1)]);

        livewire(AnalyticsOverview::class)->callAction('refresh');

        expect($stuck->refresh()->getStatus())->toBe(SearchConsoleSnapshotStatus::Failed)
            ->and(AnalyticsSnapshot::query()->count())->toBe(2);
        Queue::assertPushed(BuildAnalyticsSnapshot::class, 1);
    });

    it('queues one read of the GTM container from «کانتینر زنده»', function (): void {
        livewire(TagManagerContainer::class)->callAction('refresh');
        livewire(TagManagerContainer::class)->callAction('refresh');

        expect(TagManagerSnapshot::query()->sole()->getRequestedBy())->toBe($this->admin->getKey());
        Queue::assertPushedOn('reports', BuildTagManagerSnapshot::class);
        Queue::assertPushed(BuildTagManagerSnapshot::class, 1);
    });

    it('refreshes every GA4 period and the container from the MCP tool a skill calls, reusing a refresh already queued', function (): void {
        connectDashboardGoogle();
        $queued = AnalyticsSnapshot::factory()->pending()->create();

        HutanaSeoServer::tool(MarketingRefreshGoogleReports::class)->assertOk()->assertSee(['"analytics_snapshot_id":'.$queued->getId(), '"tag_manager_snapshot_id"', 'marketing/analytics/funnel', 'marketing/tag-manager/live']);

        expect(AnalyticsSnapshot::query()->orderBy('days')->pluck('days')->all())->toBe(RequestAnalyticsRefresh::DAYS)
            ->and(TagManagerSnapshot::query()->count())->toBe(1);
        Queue::assertPushed(BuildAnalyticsSnapshot::class, count(RequestAnalyticsRefresh::DAYS) - 1);
        Queue::assertPushed(BuildTagManagerSnapshot::class, 1);
    });

    it('queues nothing from the MCP tool for a source that is not connected', function (): void {
        config(['services.google_analytics.property_id' => null, 'services.google_tag_manager.account_id' => null]);

        HutanaSeoServer::tool(MarketingRefreshGoogleReports::class)->assertOk()->assertSee(['"not_connected":["ga4","tag_manager"]']);

        Queue::assertNothingPushed();
    });
});

it('refreshes every GA4 period against the period before and the container every night at 00:15 Tehran time', function (): void {
    Queue::fake();
    $event = collect(app(Schedule::class)->events())->first(fn (ScheduledEvent $event): bool => str_contains((string) $event->description, RefreshAnalyticsSnapshots::class));

    expect($event?->expression)->toBe('15 0 * * *')->and($event?->timezone)->toBe('Asia/Tehran');

    (new RefreshAnalyticsSnapshots)->handle(app(RequestAnalyticsRefresh::class), app(RequestTagManagerRefresh::class));

    expect(AnalyticsSnapshot::query()->where('compare_to', AnalyticsSnapshot::COMPARE_PREVIOUS)->orderBy('days')->pluck('days')->all())->toBe(RequestAnalyticsRefresh::DAYS)
        ->and(AnalyticsSnapshot::query()->whereNotNull('requested_by')->exists())->toBeFalse();
    Queue::assertPushed(BuildAnalyticsSnapshot::class, count(RequestAnalyticsRefresh::DAYS));
    Queue::assertPushed(BuildTagManagerSnapshot::class, 1);
});

describe('the GA4 job', function (): void {
    it('asks GA4 again past the cache, saves every report, and keeps unregistered custom dimensions as gaps', function (): void {
        connectDashboardGoogle();
        $snapshot = AnalyticsSnapshot::factory()->pending()->create();
        $period = $snapshot->getPeriod();
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'ya29.panel', 'expires_in' => 3599]),
            DASHBOARD_GA4_REPORT_URL => fn (Request $request) => dashboardGa4Answer($request, $request['dateRanges'][0]['startDate'] === $period->start->toDateString() ? 40 : 10),
            'analyticsadmin.googleapis.com/*' => Http::response(['keyEvents' => [['eventName' => 'purchase']]]),
        ]);
        app(GoogleAnalytics::class)->report([], ['sessions'], $period);

        BuildAnalyticsSnapshot::dispatchSync($snapshot->getId());

        $snapshot->refresh();
        expect($snapshot->getStatus())->toBe(SearchConsoleSnapshotStatus::Ready)
            ->and($snapshot->getProperty())->toBe('569066769')
            ->and($snapshot->totals('current')['sessions'])->toBe(40)
            ->and($snapshot->totals('baseline')['sessions'])->toBe(10)
            ->and($snapshot->dataset('daily.current')[0]['date'])->toBe($period->start->toDateString())
            ->and($snapshot->dataset('channels')[0])->toMatchArray(['sessionDefaultChannelGroup' => 'Organic Search', 'sessions_after' => 40, 'sessions_before' => 10, 'sessions_change' => 30, 'sessions_change_percent' => 300.0])
            ->and($snapshot->dataset('events')[0])->toMatchArray(['eventName' => 'add_to_cart', 'origin' => 'site'])
            ->and($snapshot->keyEvents())->toBe(['purchase'])
            ->and($snapshot->dataset('filter_types'))->toBe([])
            ->and($snapshot->gaps())->toHaveKeys(['filter_types', 'filter_values', 'filter_lists', 'methods']);
        // The totals asked before the job were cached; the job asked GA4 for them again.
        expect(Http::recorded(fn (Request $request): bool => $request->url() === DASHBOARD_GA4_REPORT_URL && $request['dimensions'] === [] && $request['dateRanges'][0]['startDate'] === $period->start->toDateString() && array_column($request['metrics'], 'name') === ['sessions'])->count())->toBe(1)
            ->and(Http::recorded(fn (Request $request): bool => $request->url() === DASHBOARD_GA4_REPORT_URL && $request['dimensions'] === [] && $request['dateRanges'][0]['startDate'] === $period->start->toDateString())->count())->toBeGreaterThan(2);
    });

    it('saves why it failed, in Persian, when GA4 refuses the property', function (): void {
        connectDashboardGoogle();
        $snapshot = AnalyticsSnapshot::factory()->pending()->create();
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'ya29.panel', 'expires_in' => 3599]),
            DASHBOARD_GA4_REPORT_URL => Http::response(['error' => ['code' => 403, 'message' => 'User does not have sufficient permissions for this property.']], 403),
        ]);

        BuildAnalyticsSnapshot::dispatchSync($snapshot->getId());

        expect($snapshot->refresh()->getStatus())->toBe(SearchConsoleSnapshotStatus::Failed)
            ->and($snapshot->getError())->toContain('گوگل آنالیتیکس خطا داد')->toContain('sufficient permissions');
    });

    it('fails without calling Google when GA4 is not connected', function (): void {
        config(['services.google_analytics.property_id' => null]);
        Http::fake();
        $snapshot = AnalyticsSnapshot::factory()->pending()->create();

        BuildAnalyticsSnapshot::dispatchSync($snapshot->getId());

        expect($snapshot->refresh()->getError())->toContain('گوگل آنالیتیکس وصل نیست');
        Http::assertNothingSent();
    });
});

it('reads the GTM container with its versions and unpublished changes, tags pointing at trigger names', function (): void {
    connectDashboardGoogle();
    $snapshot = TagManagerSnapshot::factory()->pending()->create();
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => 'ya29.gtm', 'expires_in' => 3599]),
        DASHBOARD_GTM_CONTAINER.'/workspaces/2/tags' => Http::response(['tag' => [['tagId' => '17', 'name' => 'Google tag', 'type' => 'googtag', 'firingTriggerId' => ['2147479573'], 'parameter' => [['key' => 'tagId', 'value' => 'G-QKEX48M80L']]], ['tagId' => '19', 'name' => 'GA4 - Event - filter_list', 'type' => 'gaawe', 'firingTriggerId' => ['11'], 'parameter' => [['key' => 'eventName', 'value' => 'filter_list']]]]]),
        DASHBOARD_GTM_CONTAINER.'/workspaces/2/triggers' => Http::response(['trigger' => [['triggerId' => '11', 'name' => 'CE - filter_list', 'type' => 'customEvent', 'customEventFilter' => [['type' => 'equals', 'parameter' => [['key' => 'arg0', 'value' => '{{_event}}'], ['key' => 'arg1', 'value' => 'filter_list']]]]]]]),
        DASHBOARD_GTM_CONTAINER.'/workspaces/2/variables' => Http::response(['variable' => [['variableId' => '3', 'name' => 'DLV - filter_type', 'type' => 'v', 'parameter' => [['key' => 'name', 'value' => 'filter_type']]]]]),
        DASHBOARD_GTM_CONTAINER.'/workspaces/2/built_in_variables' => Http::response(['builtInVariable' => [['type' => 'event', 'name' => 'Event']]]),
        DASHBOARD_GTM_CONTAINER.'/workspaces/2/status' => Http::response(['workspaceChange' => [['tag' => ['name' => 'GA4 - Event - stock_alert'], 'changeStatus' => 'added']]]),
        DASHBOARD_GTM_CONTAINER.'/versions:live' => Http::response(['containerVersionId' => '2', 'name' => 'GA4 events v1', 'tag' => [[], []], 'trigger' => [[]], 'variable' => [[]]]),
        DASHBOARD_GTM_CONTAINER.'/version_headers' => Http::response(['containerVersionHeader' => [['containerVersionId' => '1', 'name' => 'Empty Container'], ['containerVersionId' => '2', 'name' => 'GA4 events v1', 'numTags' => '2']]]),
    ]);

    BuildTagManagerSnapshot::dispatchSync($snapshot->getId());

    $snapshot->refresh();
    expect($snapshot->getStatus())->toBe(SearchConsoleSnapshotStatus::Ready)
        ->and($snapshot->getContainer())->toBe('GTM-MSTTDHZP')
        ->and($snapshot->dataset('tags')[0]['triggers'])->toBe(['Initialization - All Pages'])
        ->and($snapshot->dataset('tags')[1])->toMatchArray(['event_name' => 'filter_list', 'triggers' => ['CE - filter_list']])
        ->and($snapshot->dataset('triggers')[0])->toMatchArray(['match' => 'equals', 'value' => 'filter_list'])
        ->and($snapshot->dataset('variables')[0]['key'])->toBe('filter_type')
        ->and($snapshot->dataset('versions')[0])->toMatchArray(['container_version_id' => '2', 'tags' => 2])
        ->and($snapshot->dataset('unpublished')[0])->toBe(['kind' => 'tag', 'name' => 'GA4 - Event - stock_alert', 'change' => 'added']);
    Http::assertNotSent(fn (Request $request): bool => $request->method() !== 'GET' && str_contains($request->url(), 'tagmanager'));
});

describe('the pages', function (): void {
    it('shows the latest ready GA4 snapshot with its charts and analysis', function (string $page, array $seen): void {
        AnalyticsSnapshot::factory()->create();

        livewire($page)->assertOk()->assertSee($seen);
    })->with([
        'overview' => [AnalyticsOverview::class, ['نخستین دوره با داده', 'فروش ثبت شده', 'ارقام روز به روز']],
        'acquisition' => [AnalyticsAcquisition::class, ['سهم کانال‌ها', 'جستجوی گوگل (رایگان)', 'google / organic']],
        'pages' => [AnalyticsPages::class, ['صفحه‌های ورود با تعامل کم', '/categories/skin-care', 'صفحه‌های ورودی که به خرید رسیدند']],
        'products' => [AnalyticsProducts::class, ['محصول‌های پربازدیدی که به سبد نمی‌روند', 'ژل ماسک آبرسان فلوبیون', 'پرفروش‌ها']],
        'funnel' => [AnalyticsFunnel::class, ['بیشترین ریزش', 'از دیدن محصول تا خرید']],
        'events' => [AnalyticsEvents::class, ['رویدادهای سایت که هنوز نرسیده‌اند', 'stock_alert', 'add_to_wishlist']],
        'audience' => [AnalyticsAudience::class, ['موبایل از کامپیوتر عقب است', 'برگشتی‌ها', 'شلوغ‌ترین ساعت‌ها']],
        'behavior' => [AnalyticsBehavior::class, ['فیلترهای پرکاربرد', 'پرجستجوترین عبارت‌ها', 'ضد آفتاب']],
    ]);

    it('tells which GA4 reports are missing and how to register the custom dimensions', function (): void {
        $snapshot = AnalyticsSnapshot::factory()->create();
        $snapshot->setData([...$snapshot->getData(), 'filter_types' => [], 'filter_values' => [], 'gaps' => ['filter_types' => 'بعد سفارشی این گزارش هنوز در GA4 ثبت نشده']])->save();

        livewire(AnalyticsBehavior::class)->assertSee(['گزارش‌هایی که GA4 نداد', 'Custom definitions']);
    });

    it('lists the site events that never arrived as zero rows on «رویدادهای دریافتی»', function (): void {
        AnalyticsSnapshot::factory()->create();

        livewire(AnalyticsEvents::class)
            ->searchTable('stock_alert')
            ->assertSee('درخواست «خبرم کن»')
            ->assertDontSee('view_item_list');
    });

    it('opens «راهنما» with the page\'s sources, charts and words', function (): void {
        AnalyticsSnapshot::factory()->create();

        livewire(AnalyticsFunnel::class)->mountAction('guide')
            ->assertMountedActionModalSee(['راهنمای «قیف خرید»', 'runReport', 'قیف خرید در موبایل و کامپیوتر', 'به‌روزرسانی از گوگل']);
    });

    it('downloads the raw rows as CSV', function (): void {
        AnalyticsSnapshot::factory()->create();

        livewire(AnalyticsProducts::class)->callAction('downloadCsv')->assertFileDownloaded();
    });

    it('asks for a first refresh before there is any data, and polls while one runs', function (): void {
        livewire(AnalyticsOverview::class)->assertSee('هنوز داده‌ای از گوگل نگرفته‌ایم');

        AnalyticsSnapshot::factory()->pending()->create();

        livewire(AnalyticsOverview::class)->assertSee('در صف')->assertSeeHtml('wire:poll.3s="checkRefresh"');
    });

    it('shows which site events no GTM tag carries, and how many GA4 received', function (): void {
        TagManagerSnapshot::factory()->create();
        AnalyticsSnapshot::factory()->create();

        livewire(TagManagerContainer::class)
            ->assertOk()
            ->assertSee(['رویدادهایی که هیچ تگی ندارند', 'stock_alert', 'GA4 events v1'])
            ->filterTable('kind', 'event')
            ->searchTable('pharmacist_chat')
            ->assertSee(['CE - pharmacist_chat', 'GA4 - Event - pharmacist_chat', 'تگ دارد و رسیده']);
    });

    it('keeps admins without the permission out', function (string $page): void {
        $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::ContentEditor)->create(), 'admin')
            ->get($page::getUrl())
            ->assertForbidden();
    })->with(['GA4' => [AnalyticsOverview::class], 'Tag Manager' => [TagManagerContainer::class]]);
});
