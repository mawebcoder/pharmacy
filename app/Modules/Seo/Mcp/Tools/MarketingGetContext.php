<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Enums\MarketingArea;
use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Enums\MarketingSuggestionStatus;
use App\Modules\Seo\Filament\SearchConsolePage;
use App\Modules\Seo\Mcp\Support\GoogleAnalytics;
use App\Modules\Seo\Mcp\Support\GoogleTagManager;
use App\Modules\Seo\Mcp\Support\MarketingFacts;
use App\Modules\Seo\Mcp\Support\PageSpeed;
use App\Modules\Seo\Mcp\Support\SeoTool;
use App\Modules\Seo\Models\MarketingAnalysis;
use App\Modules\Seo\Models\MarketingSuggestion;
use App\Modules\Seo\Models\SearchConsoleSnapshot;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('marketing_get_context')]
#[Description('Read-only. Where the marketing panel («بازاریابی») stands before an analysis: which data sources the server can read (Search Console, GA4, Tag Manager and page speed yes or no), the latest saved Search Console snapshot for each period length (its id goes into marketing_save_analysis as search_console_snapshot_id), the latest GA4 snapshot for each period length and GTM container read behind the panel\'s GA4 and Tag Manager pages (google_reports; refresh them with marketing_refresh_google_reports), how many analyses are saved and suggestions per status, the latest run of every marketing skill and its page, the areas and statuses the save tools accept, and the panel pages.')]
#[IsReadOnly]
final class MarketingGetContext extends SeoTool
{
    public function handle(Request $request): ResponseFactory
    {
        $snapshots = [];

        foreach (array_keys(SearchConsolePage::DAY_LABELS) as $days) {
            $snapshot = SearchConsoleSnapshot::latestReady($days, SearchConsoleSnapshot::COMPARE_PREVIOUS);

            if ($snapshot !== null) {
                $snapshots[] = [
                    'search_console_snapshot_id' => $snapshot->getId(),
                    'days' => $days,
                    'compare_to' => $snapshot->getCompareTo(),
                    'period' => $snapshot->getPeriod()->toArray(),
                    'finished_at' => $snapshot->getFinishedAt()?->toIso8601String(),
                ];
            }
        }

        $latest = MarketingAnalysis::query()->latest(MarketingAnalysis::COLUMN_ID)->first();
        $counts = MarketingSuggestion::query()->ideas()->toBase()->selectRaw('status, count(*) as total')->groupBy(MarketingSuggestion::COLUMN_STATUS)->pluck('total', 'status');

        return $this->answer([
            'sources' => [
                'search_console' => trim((string) config('services.search_console.credentials')) !== '',
                'site_audits' => true,
                'catalog' => true,
                'ga4' => GoogleAnalytics::isConfigured(),
                'tag_manager' => GoogleTagManager::isConfigured(),
                'pagespeed' => PageSpeed::isConfigured(),
            ],
            'search_console_snapshots' => $snapshots,
            'google_reports' => MarketingRefreshGoogleReports::latest(),
            'analyses_count' => MarketingAnalysis::query()->count(),
            'latest_analysis' => $latest === null ? null : MarketingFacts::analysisSummary($latest),
            'skills' => array_map(function (MarketingSkill $skill): array {
                $run = MarketingAnalysis::latestOf($skill);

                return [
                    'skill' => $skill->value,
                    'page_url' => url('/admin/'.$skill->slug()),
                    'latest_analysis_id' => $run?->getId(),
                    'latest_run_at' => $run?->getCreatedAt()?->toIso8601String(),
                ];
            }, MarketingSkill::cases()),
            'suggestions_by_status' => array_map(fn (MarketingSuggestionStatus $status): array => ['status' => $status->value, 'count' => (int) ($counts[$status->value] ?? 0)], MarketingSuggestionStatus::cases()),
            'areas' => array_column(MarketingArea::cases(), 'value'),
            'menu' => [
                ['label' => 'تحلیل‌ها', 'url' => url(MarketingFacts::ANALYSES_PATH)],
                ['label' => 'پیشنهادها', 'url' => url(MarketingFacts::SUGGESTIONS_PATH)],
                ['label' => 'نمای کلی', 'url' => url('/admin/marketing/overview')],
                ['label' => 'کلمات کلیدی', 'url' => url('/admin/marketing/queries')],
                ['label' => 'صفحات و فرصت‌ها', 'url' => url('/admin/marketing/pages')],
                ['label' => 'ایندکس و نقشهٔ سایت', 'url' => url('/admin/marketing/indexing')],
                ['label' => 'بخش‌بندی', 'url' => url('/admin/marketing/segments')],
                ...array_map(fn (string $page): array => ['label' => $page::getNavigationLabel(), 'url' => $page::getUrl(panel: 'admin')], MarketingRefreshGoogleReports::PAGES),
            ],
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
