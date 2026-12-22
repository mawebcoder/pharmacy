<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Actions\RequestAnalyticsRefresh;
use App\Modules\Seo\Actions\RequestSearchConsoleRefresh;
use App\Modules\Seo\Actions\RequestTagManagerRefresh;
use App\Modules\Seo\Filament\Pages\AnalyticsAcquisition;
use App\Modules\Seo\Filament\Pages\AnalyticsAudience;
use App\Modules\Seo\Filament\Pages\AnalyticsBehavior;
use App\Modules\Seo\Filament\Pages\AnalyticsEvents;
use App\Modules\Seo\Filament\Pages\AnalyticsFunnel;
use App\Modules\Seo\Filament\Pages\AnalyticsOverview;
use App\Modules\Seo\Filament\Pages\AnalyticsPages;
use App\Modules\Seo\Filament\Pages\AnalyticsProducts;
use App\Modules\Seo\Filament\Pages\TagManagerContainer;
use App\Modules\Seo\Mcp\Support\GoogleAnalytics;
use App\Modules\Seo\Mcp\Support\GoogleTagManager;
use App\Modules\Seo\Mcp\Support\SeoTool;
use App\Modules\Seo\Models\AnalyticsSnapshot;
use App\Modules\Seo\Models\SearchConsoleSnapshot;
use App\Modules\Seo\Models\TagManagerSnapshot;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('marketing_refresh_google_reports')]
#[Description('Refreshes the marketing panel\'s own Google pages from Google (owner, 2026-12-19): queues a fresh GA4 fetch for every period length (or the given days) against the period before, behind the GA4 pages (نمای کلی آنالیتیکس، منابع ورودی، صفحه‌ها و ورودها، محصولات و فروش، قیف خرید، رویدادهای دریافتی، مخاطبان و دستگاه‌ها، فیلتر، جستجو و گفت‌وگو), and a fresh read of the GTM container behind «کانتینر زنده»; optionally the 28-day Search Console snapshot too. Every marketing skill calls it once at the start of a run, without asking: it only re-reads Google into the panel and changes nothing on the site, in GA4 or in GTM. A refresh already queued for the same choice is reused. The jobs finish within a few minutes on the reports queue; answers with each snapshot id, its status and the page links.')]
final class MarketingRefreshGoogleReports extends SeoTool
{
    /** The panel pages these refreshes fill. */
    public const array PAGES = [
        AnalyticsOverview::class, AnalyticsAcquisition::class, AnalyticsPages::class, AnalyticsProducts::class,
        AnalyticsFunnel::class, AnalyticsEvents::class, AnalyticsAudience::class, AnalyticsBehavior::class, TagManagerContainer::class,
    ];

    public function handle(Request $request, RequestAnalyticsRefresh $requestAnalytics, RequestTagManagerRefresh $requestTagManager, RequestSearchConsoleRefresh $requestSearchConsole): ResponseFactory
    {
        $input = $request->validate([
            'days' => ['sometimes', 'array', 'min:1'],
            'days.*' => ['integer', 'in:'.implode(',', RequestAnalyticsRefresh::DAYS)],
            'search_console' => ['sometimes', 'boolean'],
        ]);
        $queued = ['ga4' => [], 'tag_manager' => null, 'search_console' => null];

        if (GoogleAnalytics::isConfigured()) {
            foreach (array_values(array_unique(array_map(intval(...), $input['days'] ?? RequestAnalyticsRefresh::DAYS))) as $days) {
                $snapshot = $requestAnalytics($days, AnalyticsSnapshot::COMPARE_PREVIOUS, null);
                $queued['ga4'][] = ['analytics_snapshot_id' => $snapshot->getId(), 'days' => $days, 'status' => $snapshot->getStatus()->value, 'period' => $snapshot->getPeriod()->toArray()];
            }
        }

        if (GoogleTagManager::isConfigured()) {
            $snapshot = $requestTagManager(null);
            $queued['tag_manager'] = ['tag_manager_snapshot_id' => $snapshot->getId(), 'status' => $snapshot->getStatus()->value];
        }

        if ((bool) ($input['search_console'] ?? false)) {
            $snapshot = $requestSearchConsole(28, SearchConsoleSnapshot::COMPARE_PREVIOUS, null);
            $queued['search_console'] = ['search_console_snapshot_id' => $snapshot->getId(), 'status' => $snapshot->getStatus()->value];
        }

        return $this->answer([
            'queued' => $queued,
            'not_connected' => array_keys(array_filter(['ga4' => ! GoogleAnalytics::isConfigured(), 'tag_manager' => ! GoogleTagManager::isConfigured()])),
            'previous' => self::latest(),
            'pages' => array_map(fn (string $page): array => ['label' => $page::getNavigationLabel(), 'url' => $page::getUrl(panel: 'admin')], self::PAGES),
            'note' => 'The pages show the new data once each job is ready (a few minutes). Until then they show the previous snapshot; read GA4 itself with the ga4_* tools.',
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'days' => $schema->array()->items($schema->integer()->enum(RequestAnalyticsRefresh::DAYS))->description('GA4 period lengths to refresh; default all ('.implode(', ', RequestAnalyticsRefresh::DAYS).').'),
            'search_console' => $schema->boolean()->description('Also refresh the 28-day Search Console snapshot (slower: it inspects pages one by one). Default false.'),
        ];
    }

    /**
     * The latest ready GA4 snapshot for each period length and the latest ready GTM read.
     *
     * @return array{ga4: list<array{analytics_snapshot_id: int, days: int, period: array{start: string, end: string}, finished_at: string|null}>, tag_manager: array{tag_manager_snapshot_id: int, container: string|null, finished_at: string|null}|null}
     */
    public static function latest(): array
    {
        $ga4 = [];

        foreach (RequestAnalyticsRefresh::DAYS as $days) {
            $snapshot = AnalyticsSnapshot::latestReady($days, AnalyticsSnapshot::COMPARE_PREVIOUS);

            if ($snapshot !== null) {
                $ga4[] = ['analytics_snapshot_id' => $snapshot->getId(), 'days' => $days, 'period' => $snapshot->getPeriod()->toArray(), 'finished_at' => $snapshot->getFinishedAt()?->toIso8601String()];
            }
        }

        $tagManager = TagManagerSnapshot::latestReady();

        return [
            'ga4' => $ga4,
            'tag_manager' => $tagManager === null ? null : ['tag_manager_snapshot_id' => $tagManager->getId(), 'container' => $tagManager->getContainer(), 'finished_at' => $tagManager->getFinishedAt()?->toIso8601String()],
        ];
    }
}
