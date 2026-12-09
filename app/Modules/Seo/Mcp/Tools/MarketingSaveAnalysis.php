<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Actions\SaveMarketingAnalysis;
use App\Modules\Seo\Enums\MarketingArea;
use App\Modules\Seo\Enums\MarketingFindingSeverity;
use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Exceptions\MarketingRecordRefused;
use App\Modules\Seo\Mcp\Support\MarketingFacts;
use App\Modules\Seo\Mcp\Support\SeoTool;
use App\Modules\Seo\Support\MarketingDatasets;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Name('marketing_save_analysis')]
#[Description('Saves one run of a marketing skill on the server; it changes nothing on the site. Call it at the end of EVERY run of a marketing skill: each run is a new record, and the skill\'s page in the marketing panel («بازاریابی») shows its latest run. Send: skill (the skill\'s folder name), run_key (the same for every skill of one hutana-marketing-pipeline pass; leave out for a single run), idempotency_key (8–100 characters, letters, digits . _ : -; resending the same content with it returns the saved analysis with replayed true, other content with it is refused as duplicate_key_mismatch), title, summary (the executive summary), scope (areas covered), period_start and period_end (the data window, YYYY-MM-DD), sources (every tool read, with its window and captured_at), gaps (sources not available and why), sections (one per area, each with findings: a unique id like search-1, severity, title, detail, basis observed or assumption, metrics and site paths), datasets (the figures to draw on the page: stat cards, bar, line or pie charts, tables; up to 20, 500 rows each), and search_console_snapshot_id from marketing_get_context when the analysis used it. No personal data (emails, phone numbers): refused as personal_data. Answers with analysis_id and the page URL.')]
#[IsIdempotent]
final class MarketingSaveAnalysis extends SeoTool
{
    public function handle(Request $request, SaveMarketingAnalysis $save): Response|ResponseFactory
    {
        $areas = array_column(MarketingArea::cases(), 'value');
        $input = $request->validate([
            'skill' => ['required', 'string', Rule::enum(MarketingSkill::class)],
            'run_key' => ['nullable', 'string', 'between:8,100', 'regex:/^[A-Za-z0-9._:-]+$/'],
            'idempotency_key' => ['required', 'string', 'between:8,100', 'regex:/^[A-Za-z0-9._:-]+$/'],
            'title' => ['required', 'string', 'max:200'],
            'summary' => ['required', 'string', 'max:5000'],
            'scope' => ['required', 'array', 'min:1'],
            'scope.*' => ['string', Rule::in($areas)],
            'period_start' => ['nullable', 'date_format:Y-m-d'],
            'period_end' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:period_start'],
            'sources' => ['required', 'array', 'min:1', 'max:40'],
            'sources.*.tool' => ['required', 'string', 'max:80'],
            'sources.*.window_start' => ['nullable', 'date_format:Y-m-d'],
            'sources.*.window_end' => ['nullable', 'date_format:Y-m-d'],
            'sources.*.captured_at' => ['required', 'date'],
            'sources.*.reference' => ['nullable', 'string', 'max:255'],
            'sources.*.note' => ['nullable', 'string', 'max:500'],
            'gaps' => ['sometimes', 'array', 'max:30'],
            'gaps.*.source' => ['required', 'string', 'max:80'],
            'gaps.*.reason' => ['required', 'string', 'max:500'],
            'sections' => ['required', 'array', 'min:1', 'max:20'],
            'sections.*.area' => ['required', 'string', Rule::in($areas)],
            'sections.*.title' => ['required', 'string', 'max:200'],
            'sections.*.summary' => ['nullable', 'string', 'max:3000'],
            'sections.*.findings' => ['required', 'array', 'min:1', 'max:50'],
            'sections.*.findings.*.id' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/'],
            'sections.*.findings.*.severity' => ['required', 'string', Rule::enum(MarketingFindingSeverity::class)],
            'sections.*.findings.*.title' => ['required', 'string', 'max:200'],
            'sections.*.findings.*.detail' => ['required', 'string', 'max:3000'],
            'sections.*.findings.*.basis' => ['required', 'string', 'in:observed,assumption'],
            'sections.*.findings.*.metrics' => ['sometimes', 'array', 'max:20'],
            'sections.*.findings.*.metrics.*.name' => ['required', 'string', 'max:80'],
            'sections.*.findings.*.metrics.*.value' => ['required', 'max:120'],
            'sections.*.findings.*.metrics.*.unit' => ['nullable', 'string', 'max:20'],
            'sections.*.findings.*.paths' => ['sometimes', 'array', 'max:20'],
            'sections.*.findings.*.paths.*' => ['string', 'max:255', 'starts_with:/'],
            'datasets' => ['sometimes', 'array', 'max:'.MarketingDatasets::MAX_DATASETS],
            'datasets.*.key' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9_-]+$/'],
            'datasets.*.title' => ['required', 'string', 'max:200'],
            'datasets.*.kind' => ['required', 'string', Rule::in(MarketingDatasets::KINDS)],
            'datasets.*.description' => ['nullable', 'string', 'max:1000'],
            'datasets.*.basis' => ['required', 'string', 'in:observed,assumption'],
            'datasets.*.columns' => ['required', 'array', 'min:1', 'max:12'],
            'datasets.*.columns.*.key' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9_]+$/'],
            'datasets.*.columns.*.label' => ['required', 'string', 'max:80'],
            'datasets.*.columns.*.type' => ['required', 'string', Rule::in(MarketingDatasets::COLUMN_TYPES)],
            'datasets.*.rows' => ['present', 'array', 'max:'.MarketingDatasets::MAX_ROWS],
            'datasets.*.rows.*' => ['array'],
            'search_console_snapshot_id' => ['nullable', 'integer'],
        ]);

        $findings = array_sum(array_map(fn (array $section): int => count($section['findings']), $input['sections']));

        if ($findings > SaveMarketingAnalysis::MAX_FINDINGS) {
            return $this->refusedMarketing(MarketingRecordRefused::batchTooLarge($findings, SaveMarketingAnalysis::MAX_FINDINGS));
        }

        try {
            $saved = $save($input, 'agent:'.($request->user()?->getAuthIdentifier() ?? 'stdio'));
        } catch (MarketingRecordRefused $refused) {
            return $this->refusedMarketing($refused);
        }

        return $this->answer(['replayed' => $saved['replayed'], 'analysis' => MarketingFacts::analysisSummary($saved['analysis'])]);
    }

    public function schema(JsonSchema $schema): array
    {
        $areas = array_column(MarketingArea::cases(), 'value');

        return [
            'skill' => $schema->string()->enum(array_column(MarketingSkill::cases(), 'value'))->description('The skill this run belongs to; its page shows the latest run.')->required(),
            'run_key' => $schema->string()->description('Shared by every skill of one hutana-marketing-pipeline pass, e.g. pipeline-2026-12-09T20-00; leave out for a single run.'),
            'idempotency_key' => $schema->string()->description('Unique per run, e.g. analysis-2026-12-09-search; reuse it only to resend the same content.')->required(),
            'title' => $schema->string()->description('Up to 200 characters, in Persian.')->required(),
            'summary' => $schema->string()->description('The executive summary, up to 5000 characters, in Persian.')->required(),
            'scope' => $schema->array()->items($schema->string()->enum($areas))->description('The areas this analysis covers.')->required(),
            'period_start' => $schema->string()->description('YYYY-MM-DD: the first day of the data window.'),
            'period_end' => $schema->string()->description('YYYY-MM-DD: the last day of the data window (three days ago or earlier for Search Console).'),
            'sources' => $schema->array()->max(40)->items($schema->object([
                'tool' => $schema->string()->description('The tool or source read, e.g. gsc_compare_periods, seo_run_automated_seo_scan, codebase, database.')->required(),
                'window_start' => $schema->string()->description('YYYY-MM-DD'),
                'window_end' => $schema->string()->description('YYYY-MM-DD'),
                'captured_at' => $schema->string()->description('ISO 8601 date and time it was read.')->required(),
                'reference' => $schema->string()->description('A file path, snapshot id or query name.'),
                'note' => $schema->string()->description('Lag, sampling or limits of this source.'),
            ]))->required(),
            'gaps' => $schema->array()->max(30)->items($schema->object([
                'source' => $schema->string()->description('e.g. ga4, tag_manager, google_ads, business_profile, merchant_center.')->required(),
                'reason' => $schema->string()->description('Why it was not read, e.g. Not connected.')->required(),
            ])),
            'sections' => $schema->array()->max(20)->items($schema->object([
                'area' => $schema->string()->enum($areas)->required(),
                'title' => $schema->string()->required(),
                'summary' => $schema->string(),
                'findings' => $schema->array()->max(50)->items($schema->object([
                    'id' => $schema->string()->description('Unique in the analysis, letters, digits . _ -, e.g. search-1; suggestions refer to it.')->required(),
                    'severity' => $schema->string()->enum(array_column(MarketingFindingSeverity::cases(), 'value'))->required(),
                    'title' => $schema->string()->required(),
                    'detail' => $schema->string()->required(),
                    'basis' => $schema->string()->enum(['observed', 'assumption'])->description('observed: measured in a source; assumption: estimated or inferred.')->required(),
                    'metrics' => $schema->array()->max(20)->items($schema->object([
                        'name' => $schema->string()->required(),
                        'value' => $schema->string()->description('A number or short text.')->required(),
                        'unit' => $schema->string(),
                    ])),
                    'paths' => $schema->array()->max(20)->items($schema->string())->description('Site paths like /products/x.'),
                ]))->required(),
            ]))->required(),
            'datasets' => $schema->array()->max(MarketingDatasets::MAX_DATASETS)->items($schema->object([
                'key' => $schema->string()->description('Unique in the run, lowercase letters, digits, _ and -, e.g. top_pages.')->required(),
                'title' => $schema->string()->description('In Persian, shown above the chart or table.')->required(),
                'kind' => $schema->string()->enum(MarketingDatasets::KINDS)->description('stat: one card per row (columns label and value, optional note), at most 12; bar, line, pie: the first column (text or date) labels the axis or slices and every number column after it is a series; table: all columns as they are.')->required(),
                'description' => $schema->string()->description('What it shows and any lag or sampling.'),
                'basis' => $schema->string()->enum(['observed', 'assumption'])->required(),
                'columns' => $schema->array()->max(12)->items($schema->object([
                    'key' => $schema->string()->description('lowercase letters, digits and _.')->required(),
                    'label' => $schema->string()->description('In Persian.')->required(),
                    'type' => $schema->string()->enum(MarketingDatasets::COLUMN_TYPES)->description('percent as a share 0–1; money in toman.')->required(),
                ]))->required(),
                'rows' => $schema->array()->max(MarketingDatasets::MAX_ROWS)->items($schema->object())->description('Objects keyed by column key; numbers for number, percent and money columns.')->required(),
            ])),
            'search_console_snapshot_id' => $schema->integer()->description('From marketing_get_context, when the analysis used that snapshot.'),
        ];
    }
}
