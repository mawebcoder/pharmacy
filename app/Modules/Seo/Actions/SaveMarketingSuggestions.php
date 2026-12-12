<?php

declare(strict_types=1);

namespace App\Modules\Seo\Actions;

use App\Modules\Seo\Enums\MarketingSuggestionStatus;
use App\Modules\Seo\Exceptions\MarketingRecordRefused;
use App\Modules\Seo\Models\MarketingAnalysis;
use App\Modules\Seo\Models\MarketingSuggestion;
use App\Modules\Seo\Support\MarketingPersonalData;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Saves a set of suggestions for one analysis (marketing_save_suggestions), all or nothing, each proposed, with the
 * skill that carries it out (fixer) and no admin yet (AssignMarketingSuggestions). Idempotent:
 * the same idempotency_key with the same content returns the saved set; with other content it is refused. Every
 * finding_ref must name a finding of the analysis, and no text may hold personal data.
 */
final readonly class SaveMarketingSuggestions
{
    public const int MAX_ITEMS = 50;

    /**
     * @param  list<array<string, mixed>>  $items  validated by the tool
     * @return array{analysis: MarketingAnalysis, suggestions: list<MarketingSuggestion>, replayed: bool}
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

        $saved = self::savedSet($key);

        if ($saved !== []) {
            return ['analysis' => $analysis, 'suggestions' => self::replayed($saved, $hash, $key), 'replayed' => true];
        }

        $findingIds = array_flip($analysis->findingIds());

        foreach ($content as $item) {
            foreach ($item['finding_refs'] as $ref) {
                if (! isset($findingIds[$ref])) {
                    throw MarketingRecordRefused::unknownFindingRef($ref);
                }
            }
        }

        try {
            $suggestions = DB::transaction(fn (): array => array_map(
                fn (array $item, int $position): MarketingSuggestion => MarketingSuggestion::query()->create([
                    MarketingSuggestion::COLUMN_MARKETING_ANALYSIS_ID => $analysisId,
                    MarketingSuggestion::COLUMN_BATCH_KEY => $key,
                    MarketingSuggestion::COLUMN_BATCH_HASH => $hash,
                    MarketingSuggestion::COLUMN_POSITION => $position,
                    MarketingSuggestion::COLUMN_AREA => $item['area'],
                    MarketingSuggestion::COLUMN_TYPE => $item['type'],
                    MarketingSuggestion::COLUMN_FIXER => $item['fixer'],
                    MarketingSuggestion::COLUMN_TITLE => $item['title'],
                    MarketingSuggestion::COLUMN_DETAIL => $item['detail'],
                    MarketingSuggestion::COLUMN_PRIORITY => $item['priority'],
                    MarketingSuggestion::COLUMN_IMPACT => $item['impact'],
                    MarketingSuggestion::COLUMN_EFFORT => $item['effort'],
                    MarketingSuggestion::COLUMN_TARGET_PATH => $item['target_path'],
                    MarketingSuggestion::COLUMN_MAIN_KEYWORD => $item['main_keyword'],
                    MarketingSuggestion::COLUMN_FINDING_REFS => $item['finding_refs'],
                    MarketingSuggestion::COLUMN_BEFORE_TEXT => $item['before'],
                    MarketingSuggestion::COLUMN_AFTER_TEXT => $item['after'],
                    MarketingSuggestion::COLUMN_STATUS => MarketingSuggestionStatus::Proposed,
                    MarketingSuggestion::COLUMN_CREATED_BY => $actor,
                ]),
                $content,
                array_keys($content),
            ));
        } catch (UniqueConstraintViolationException) {
            // Another call with the same key saved the set first.
            return ['analysis' => $analysis, 'suggestions' => self::replayed(self::savedSet($key), $hash, $key), 'replayed' => true];
        }

        return ['analysis' => $analysis, 'suggestions' => $suggestions, 'replayed' => false];
    }

    /**
     * @return list<MarketingSuggestion>
     */
    private static function savedSet(string $key): array
    {
        return array_values(MarketingSuggestion::query()->where(MarketingSuggestion::COLUMN_BATCH_KEY, $key)->orderBy(MarketingSuggestion::COLUMN_POSITION)->get()->all());
    }

    /**
     * @param  list<MarketingSuggestion>  $saved
     * @return list<MarketingSuggestion>
     *
     * @throws MarketingRecordRefused
     */
    private static function replayed(array $saved, string $hash, string $key): array
    {
        if ($saved[0]->getBatchHash() !== $hash) {
            throw MarketingRecordRefused::keyReused($key);
        }

        return $saved;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array{area: string, type: string, fixer: string, title: string, detail: string, priority: int, impact: string, effort: string, target_path: string|null, main_keyword: string|null, finding_refs: list<string>, before: string|null, after: string|null}
     */
    private static function normalized(array $item): array
    {
        $text = fn (mixed $value): ?string => blank($value) ? null : trim((string) $value);

        return [
            'area' => (string) $item['area'],
            'type' => trim((string) $item['type']),
            'fixer' => (string) $item['fixer'],
            'title' => trim((string) $item['title']),
            'detail' => trim((string) $item['detail']),
            'priority' => (int) $item['priority'],
            'impact' => (string) $item['impact'],
            'effort' => (string) $item['effort'],
            'target_path' => $text($item['target_path'] ?? null),
            'main_keyword' => $text($item['main_keyword'] ?? null),
            'finding_refs' => array_values(array_unique(array_map(fn (mixed $ref): string => trim((string) $ref), $item['finding_refs'] ?? []))),
            'before' => $text($item['before'] ?? null),
            'after' => $text($item['after'] ?? null),
        ];
    }
}
