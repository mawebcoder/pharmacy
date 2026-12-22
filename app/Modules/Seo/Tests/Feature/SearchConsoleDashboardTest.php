<?php

declare(strict_types=1);

use App\Modules\Identity\Database\Seeders\RolesSeeder;
use App\Modules\Identity\Enums\AdminRole;
use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Actions\RequestSearchConsoleRefresh;
use App\Modules\Seo\Enums\SearchConsoleSnapshotStatus;
use App\Modules\Seo\Filament\Pages\MarketingIndexing;
use App\Modules\Seo\Filament\Pages\MarketingOverview;
use App\Modules\Seo\Filament\Pages\MarketingPages;
use App\Modules\Seo\Filament\Pages\MarketingQueries;
use App\Modules\Seo\Filament\Pages\MarketingSegments;
use App\Modules\Seo\Jobs\BuildSearchConsoleSnapshot;
use App\Modules\Seo\Jobs\InspectSearchConsolePages;
use App\Modules\Seo\Jobs\RefreshSearchConsoleSnapshots;
use App\Modules\Seo\Mcp\Support\SearchConsole;
use App\Modules\Seo\Mcp\Support\SearchConsolePeriod;
use App\Modules\Seo\Models\SearchConsoleSnapshot;
use App\Modules\Seo\Queries\SearchConsoleReport;
use Filament\Facades\Filament;
use Illuminate\Console\Scheduling\Event as ScheduledEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

use function Pest\Livewire\livewire;

/*
| The marketing panel («بازاریابی», user decision 2026-12-09): five pages over a saved Search Console snapshot, and
| «به‌روزرسانی از گوگل» queues a job that asks Google again for everything. Google is faked; no request leaves the test.
*/

const DASHBOARD_QUERY_URL = 'https://www.googleapis.com/webmasters/v3/sites/sc-domain%3Ahutana.ir/searchAnalytics/query';

const DASHBOARD_SITEMAPS_URL = 'https://www.googleapis.com/webmasters/v3/sites/sc-domain%3Ahutana.ir/sitemaps';

const DASHBOARD_INSPECT_URL = 'https://searchconsole.googleapis.com/v1/urlInspection/index:inspect';

/**
 * A service account key made for the test, as GSC_CREDENTIALS on sc-domain:hutana.ir.
 */
function connectDashboardSearchConsole(): void
{
    $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($key, $privateKey);

    config([
        'services.search_console.credentials' => json_encode(['type' => 'service_account', 'client_email' => 'panel@hutana-test.iam.gserviceaccount.com', 'private_key' => $privateKey]),
        'services.search_console.property' => 'sc-domain:hutana.ir',
        'services.search_console.inspection_limit' => 2,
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

    it('queues one fetch for the chosen period and comparison, and a second click waits for it', function (): void {
        livewire(MarketingOverview::class, ['days' => 90, 'compare' => SearchConsoleSnapshot::COMPARE_YEAR])->callAction('refresh');
        livewire(MarketingOverview::class, ['days' => 90, 'compare' => SearchConsoleSnapshot::COMPARE_YEAR])->callAction('refresh');

        $snapshot = SearchConsoleSnapshot::query()->sole();
        $period = SearchConsolePeriod::lastDays(90);
        expect($snapshot->getStatus())->toBe(SearchConsoleSnapshotStatus::Pending)
            ->and($snapshot->getDays())->toBe(90)
            ->and($snapshot->getRequestedBy())->toBe($this->admin->getKey())
            ->and($snapshot->getPeriod()->start->toDateString())->toBe($period->start->toDateString())
            ->and($snapshot->getBaseline()->start->toDateString())->toBe($period->yearBefore()->start->toDateString());
        Queue::assertPushedOn('reports', BuildSearchConsoleSnapshot::class, fn (BuildSearchConsoleSnapshot $job): bool => $job->snapshotId === $snapshot->getId());
        Queue::assertPushed(BuildSearchConsoleSnapshot::class, 1);
    });

    it('replaces a fetch stuck for more than half an hour', function (): void {
        $stuck = SearchConsoleSnapshot::factory()->pending()->create(['created_at' => now()->subMinutes(31)]);

        livewire(MarketingOverview::class)->callAction('refresh');

        expect($stuck->refresh()->getStatus())->toBe(SearchConsoleSnapshotStatus::Failed)
            ->and(SearchConsoleSnapshot::query()->count())->toBe(2);
        Queue::assertPushed(BuildSearchConsoleSnapshot::class, 1);
    });
});

it('refreshes every period length against the period before every night at 04:00 Tehran time', function (): void {
    Queue::fake();
    $event = collect(app(Schedule::class)->events())->first(fn (ScheduledEvent $event): bool => str_contains((string) $event->description, RefreshSearchConsoleSnapshots::class));

    expect($event?->expression)->toBe('0 4 * * *')->and($event?->timezone)->toBe('Asia/Tehran');

    (new RefreshSearchConsoleSnapshots)->handle(app(RequestSearchConsoleRefresh::class));

    expect(SearchConsoleSnapshot::query()->orderBy('days')->pluck('days')->all())->toBe([7, 28, 90, 180, 480])
        ->and(SearchConsoleSnapshot::query()->whereNotNull('requested_by')->exists())->toBeFalse()
        ->and(SearchConsoleSnapshot::query()->where('compare_to', SearchConsoleSnapshot::COMPARE_PREVIOUS)->count())->toBe(5);
    Queue::assertPushed(BuildSearchConsoleSnapshot::class, 5);
});

describe('the job', function (): void {
    it('asks Google again for every dataset, past the cache, and saves them as ready', function (): void {
        connectDashboardSearchConsole();
        $period = SearchConsolePeriod::lastDays(28);
        $snapshot = SearchConsoleSnapshot::factory()->pending()->create();
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'ya29.panel', 'expires_in' => 3599]),
            DASHBOARD_QUERY_URL => fn (Request $request) => Http::response(['rows' => match (true) {
                $request['dimensions'] === [] => [['clicks' => $request['startDate'] === $period->start->toDateString() ? 14 : 3, 'impressions' => 400, 'ctr' => 0.035, 'position' => 9.2]],
                $request['dimensions'] === ['query'] => [['keys' => ['کرم ضد لک شیلاندر'], 'clicks' => 2, 'impressions' => 120, 'ctr' => 0.0167, 'position' => 8.4]],
                $request['dimensions'] === ['page'] => [['keys' => ['https://hutana.ir/brands/shilander'], 'clicks' => 2, 'impressions' => 120, 'ctr' => 0.0167, 'position' => 8.4]],
                default => [],
            }]),
            DASHBOARD_SITEMAPS_URL => Http::response(['sitemap' => [['path' => 'https://hutana.ir/sitemap_index.xml', 'errors' => '1', 'warnings' => '4', 'isSitemapsIndex' => true]]]),
            DASHBOARD_INSPECT_URL => fn (Request $request) => $request['inspectionUrl'] === 'https://hutana.ir/brands/shilander'
                ? Http::response(['inspectionResult' => ['indexStatusResult' => ['verdict' => 'PASS', 'coverageState' => 'Submitted and indexed']]])
                : Http::response(['error' => ['code' => 400, 'message' => 'URL not in property.']], 400),
        ]);
        app(SearchConsole::class)->rows([], $period);
        Http::assertSentCount(2);

        BuildSearchConsoleSnapshot::dispatchSync($snapshot->getId());

        $snapshot->refresh();
        expect($snapshot->getStatus())->toBe(SearchConsoleSnapshotStatus::Ready)
            ->and($snapshot->getError())->toBeNull()
            ->and($snapshot->getData()['totals']['current']['clicks'])->toBe(14)
            ->and($snapshot->getData()['totals']['baseline']['clicks'])->toBe(3)
            ->and($snapshot->dataset('queries')[0])->toMatchArray(['query' => 'کرم ضد لک شیلاندر', 'impressions_after' => 120, 'impressions_before' => 120])
            ->and($snapshot->dataset('pages')[0])->toMatchArray(['path' => '/brands/shilander', 'type' => 'brand'])
            ->and($snapshot->dataset('striking')[0])->toMatchArray(['query' => 'کرم ضد لک شیلاندر', 'position' => 8.4])
            ->and($snapshot->dataset('sitemaps')[0])->toMatchArray(['errors' => 1, 'warnings' => 4])
            ->and($snapshot->dataset('inspections'))->toHaveCount(2)
            ->and($snapshot->dataset('inspections')[0])->toMatchArray(['path' => '/brands/shilander', 'verdict' => 'PASS'])
            ->and($snapshot->dataset('inspections')[1])->toHaveKey('error');
        // The totals asked for before the job were in the cache; the job asked Google for them again.
        expect(Http::recorded(fn (Request $request): bool => $request->url() === DASHBOARD_QUERY_URL && $request['dimensions'] === [] && $request['type'] === 'web' && $request['startDate'] === $period->start->toDateString())->count())->toBeGreaterThan(1);
    });

    it('inspects pages in batches of ten, one job each, and shares each page\'s answer with the next snapshot', function (): void {
        connectDashboardSearchConsole();
        Queue::fake();
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'ya29.panel', 'expires_in' => 3599]),
            DASHBOARD_INSPECT_URL => Http::response(['inspectionResult' => ['indexStatusResult' => ['verdict' => 'PASS', 'coverageState' => 'Submitted and indexed']]]),
        ]);
        $paths = array_map(fn (int $number): string => "/products/p-{$number}", range(1, 12));
        $running = fn (): SearchConsoleSnapshot => SearchConsoleSnapshot::factory()->create([
            'status' => SearchConsoleSnapshotStatus::Running,
            'data' => ['property' => 'sc-domain:hutana.ir', 'inspections' => [], 'inspection_paths' => $paths],
            'finished_at' => null,
        ]);
        $first = $running();

        (new InspectSearchConsolePages($first->getId()))->handle(app(SearchConsoleReport::class));

        expect($first->refresh()->getStatus())->toBe(SearchConsoleSnapshotStatus::Running)
            ->and($first->dataset('inspections'))->toHaveCount(InspectSearchConsolePages::BATCH);
        Queue::assertPushedOn('reports', InspectSearchConsolePages::class, fn (InspectSearchConsolePages $job): bool => $job->snapshotId === $first->getId());

        (new InspectSearchConsolePages($first->getId()))->handle(app(SearchConsoleReport::class));

        expect($first->refresh()->getStatus())->toBe(SearchConsoleSnapshotStatus::Ready)
            ->and($first->dataset('inspections'))->toHaveCount(12)
            ->and($first->getData())->not->toHaveKey('inspection_paths');

        $second = $running();
        (new InspectSearchConsolePages($second->getId()))->handle(app(SearchConsoleReport::class));
        (new InspectSearchConsolePages($second->getId()))->handle(app(SearchConsoleReport::class));

        expect($second->refresh()->dataset('inspections'))->toHaveCount(12);
        // Twelve pages, two snapshots: Google was asked once per page.
        expect(Http::recorded(fn (Request $request): bool => $request->url() === DASHBOARD_INSPECT_URL))->toHaveCount(12);
    });

    it('saves why it failed, in Persian, when Search Console is not connected', function (): void {
        config(['services.search_console.credentials' => null]);
        Http::fake();
        $snapshot = SearchConsoleSnapshot::factory()->pending()->create();

        BuildSearchConsoleSnapshot::dispatchSync($snapshot->getId());

        expect($snapshot->refresh()->getStatus())->toBe(SearchConsoleSnapshotStatus::Failed)
            ->and($snapshot->getError())->toContain('Search Console وصل نیست');
        Http::assertNothingSent();
    });
});

it('pages through Google past 25,000 rows', function (): void {
    connectDashboardSearchConsole();
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => 'ya29.panel', 'expires_in' => 3599]),
        DASHBOARD_QUERY_URL => fn (Request $request) => Http::response(['rows' => array_fill(0, $request['startRow'] === 0 ? $request['rowLimit'] : 3, ['keys' => ['q'], 'clicks' => 0, 'impressions' => 1, 'ctr' => 0, 'position' => 50])]),
    ]);

    $rows = app(SearchConsole::class)->rows(['query'], SearchConsolePeriod::lastDays(28), limit: 30000);

    expect($rows)->toHaveCount(SearchConsole::MAX_ROWS + 3);
    Http::assertSent(fn (Request $request): bool => $request->url() === DASHBOARD_QUERY_URL && $request['startRow'] === SearchConsole::MAX_ROWS && $request['rowLimit'] === 30000 - SearchConsole::MAX_ROWS);
});

describe('the pages', function (): void {
    it('shows the latest ready snapshot with its analysis', function (string $page, array $seen): void {
        SearchConsoleSnapshot::factory()->create();

        livewire($page)->assertOk()->assertSee($seen);
    })->with([
        'overview' => [MarketingOverview::class, ['بیشترین رشد کلیک', '/brands/giulietta-osti']],
        'queries' => [MarketingQueries::class, ['نزدیک صفحهٔ اول', 'کرم ضد لک شیلاندر', 'رقابت صفحه‌ها سر یک عبارت']],
        'pages' => [MarketingPages::class, ['نمایش زیاد، کلیک کم', 'کرم مرطوب‌کننده اوره ۱۰٪']],
        'indexing' => [MarketingIndexing::class, ['Crawled - currently not indexed', 'canonical انتخابی گوگل با ما فرق دارد', 'sitemap_index.xml']],
        'segments' => [MarketingSegments::class, ['موبایل در برابر دسکتاپ', 'MERCHANT_LISTINGS']],
    ]);

    it('lists the raw rows, searchable', function (): void {
        SearchConsoleSnapshot::factory()->create();

        livewire(MarketingQueries::class)
            ->searchTable('شیلاندر')
            ->assertSee('کرم ضد لک شیلاندر')
            ->assertDontSee('کرم اوره ۱۰ درصد');
    });

    it('opens «راهنما» above the tabs, not inside the hidden «داده خام» tab', function (): void {
        SearchConsoleSnapshot::factory()->create();

        $html = livewire(MarketingQueries::class)->mountAction('guide')->assertMountedActionModalSee('راهنمای «کلمات کلیدی»')->html();

        expect(substr_count($html, 'wire:partial="action-modals"'))->toBe(1)
            ->and(strpos($html, 'wire:partial="action-modals"'))->toBeLessThan(strpos($html, 'fi-sc-tabs'));
    });

    it('downloads the raw rows as CSV', function (): void {
        SearchConsoleSnapshot::factory()->create();

        livewire(MarketingQueries::class)->callAction('downloadCsv')->assertFileDownloaded();
    });

    it('asks for a first refresh before there is any data, and polls while one runs', function (): void {
        livewire(MarketingOverview::class)->assertSee('برای این بازه هنوز داده‌ای از گوگل نگرفته‌ایم');

        SearchConsoleSnapshot::factory()->pending()->create();

        livewire(MarketingOverview::class)->assertSee('در صف')->assertSeeHtml('wire:poll.3s="checkRefresh"');
    });

    it('keeps admins without the permission out', function (): void {
        $this->actingAs(AdminUser::factory()->withTwoFactorAuthentication()->withRole(AdminRole::ContentEditor)->create(), 'admin')
            ->get(MarketingOverview::getUrl())
            ->assertForbidden();
    });
});

it('prunes snapshots older than the retention period', function (): void {
    config(['services.search_console.snapshot_retention_days' => 90]);
    SearchConsoleSnapshot::factory()->create(['created_at' => now()->subDays(91)]);
    $recent = SearchConsoleSnapshot::factory()->create(['created_at' => now()->subDays(89)]);

    Artisan::call('model:prune', ['--model' => [SearchConsoleSnapshot::class]]);

    expect(SearchConsoleSnapshot::query()->pluck('id')->all())->toBe([$recent->getId()]);
});
