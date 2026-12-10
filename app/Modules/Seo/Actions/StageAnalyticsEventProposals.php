<?php

declare(strict_types=1);

namespace App\Modules\Seo\Actions;

use App\Modules\Seo\Enums\MarketingSuggestionStatus;
use App\Modules\Seo\Exceptions\MarketingRecordRefused;
use App\Modules\Seo\Models\AnalyticsEventProposal;
use App\Modules\Seo\Models\MarketingAnalysis;
use App\Modules\Seo\Support\MarketingPersonalData;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Stages the GA4 events of one hutana-analytics-events run (analytics_stage_event_proposals), all or nothing, each
 * proposed. Idempotent: the same idempotency_key with the same content returns the staged set; with other content it
 * is refused. An event already proposed, approved or applied is refused, and no text may hold personal data.
 */
final readonly class StageAnalyticsEventProposals
{
    public const int MAX_ITEMS = 40;

    /**
     * @param  list<array<string, mixed>>  $items  validated by the tool
     * @return array{analysis: MarketingAnalysis, proposals: list<AnalyticsEventProposal>, replayed: bool}
     *
     * @throws MarketingRecordRefused
     */
    public function __invoke(int $analysisId, string $key, array $items, string $actor): array
    {
        if (count($items) > self::MAX_ITEMS) {
            throw MarketingRecordRefused::batchTooLarge(count($items), self::MAX_ITEMS);
        }

        $analysis = MarketingAnalysis::query()->find($analysisId) ?? throw MarketingRecordRefused::notFound('analysis', $analysisId);
        $content = array_map(self::normalized(...), $items);
        MarketingPersonalData::refuse($content, 'items');
        $hash = hash('sha256', (string) json_encode([$analysisId, $content], JSON_UNESCAPED_UNICODE));

        $staged = self::stagedSet($key);

        if ($staged !== []) {
            return ['analysis' => $analysis, 'proposals' => self::replayed($staged, $hash, $key), 'replayed' => true];
        }

        $taken = AnalyticsEventProposal::query()
            ->whereIn(AnalyticsEventProposal::COLUMN_EVENT_NAME, array_column($content, 'event_name'))
            ->where(AnalyticsEventProposal::COLUMN_STATUS, '!=', MarketingSuggestionStatus::Dismissed)
            ->distinct()
            ->pluck(AnalyticsEventProposal::COLUMN_EVENT_NAME)
            ->all();

        if ($taken !== []) {
            throw MarketingRecordRefused::eventsAlreadyProposed(array_values($taken));
        }

        try {
            $proposals = DB::transaction(fn (): array => array_map(
                fn (array $item, int $position): AnalyticsEventProposal => AnalyticsEventProposal::query()->create([
                    AnalyticsEventProposal::COLUMN_MARKETING_ANALYSIS_ID => $analysisId,
                    AnalyticsEventProposal::COLUMN_BATCH_KEY => $key,
                    AnalyticsEventProposal::COLUMN_BATCH_HASH => $hash,
                    AnalyticsEventProposal::COLUMN_POSITION => $position,
                    AnalyticsEventProposal::COLUMN_EVENT_NAME => $item['event_name'],
                    AnalyticsEventProposal::COLUMN_STAGE => $item['stage'],
                    AnalyticsEventProposal::COLUMN_TRIGGER => $item['trigger'],
                    AnalyticsEventProposal::COLUMN_SOURCE_FILE => $item['source_file'],
                    AnalyticsEventProposal::COLUMN_TARGET_PATH => $item['target_path'],
                    AnalyticsEventProposal::COLUMN_PARAMETERS => $item['parameters'],
                    AnalyticsEventProposal::COLUMN_QUESTION => $item['question'],
                    AnalyticsEventProposal::COLUMN_EVIDENCE => $item['evidence'],
                    AnalyticsEventProposal::COLUMN_IS_KEY_EVENT => $item['is_key_event'],
                    AnalyticsEventProposal::COLUMN_PRIORITY => $item['priority'],
                    AnalyticsEventProposal::COLUMN_EFFORT => $item['effort'],
                    AnalyticsEventProposal::COLUMN_STATUS => MarketingSuggestionStatus::Proposed,
                    AnalyticsEventProposal::COLUMN_CREATED_BY => $actor,
                ]),
                $content,
                array_keys($content),
            ));
        } catch (UniqueConstraintViolationException) {
            // Another call with the same key staged the set first.
            return ['analysis' => $analysis, 'proposals' => self::replayed(self::stagedSet($key), $hash, $key), 'replayed' => true];
        }

        return ['analysis' => $analysis, 'proposals' => $proposals, 'replayed' => false];
    }

    /**
     * @return list<AnalyticsEventProposal>
     */
    private static function stagedSet(string $key): array
    {
        return array_values(AnalyticsEventProposal::query()->where(AnalyticsEventProposal::COLUMN_BATCH_KEY, $key)->orderBy(AnalyticsEventProposal::COLUMN_POSITION)->get()->all());
    }

    /**
     * @param  list<AnalyticsEventProposal>  $staged
     * @return list<AnalyticsEventProposal>
     *
     * @throws MarketingRecordRefused
     */
    private static function replayed(array $staged, string $hash, string $key): array
    {
        if ($staged[0]->getBatchHash() !== $hash) {
            throw MarketingRecordRefused::keyReused($key);
        }

        return $staged;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array{event_name: string, stage: string, trigger: string, source_file: string|null, target_path: string|null, parameters: list<array{name: string, value: string}>, question: string, evidence: string, is_key_event: bool, priority: int, effort: string}
     */
    private static function normalized(array $item): array
    {
        $text = fn (mixed $value): ?string => blank($value) ? null : trim((string) $value);

        return [
            'event_name' => trim((string) $item['event_name']),
            'stage' => (string) $item['stage'],
            'trigger' => trim((string) $item['trigger']),
            'source_file' => $text($item['source_file'] ?? null),
            'target_path' => $text($item['target_path'] ?? null),
            'parameters' => array_values(array_map(fn (array $parameter): array => [
                'name' => trim((string) $parameter['name']),
                'value' => trim((string) $parameter['value']),
            ], $item['parameters'] ?? [])),
            'question' => trim((string) $item['question']),
            'evidence' => trim((string) $item['evidence']),
            'is_key_event' => (bool) ($item['is_key_event'] ?? false),
            'priority' => (int) $item['priority'],
            'effort' => (string) $item['effort'],
        ];
    }
}
