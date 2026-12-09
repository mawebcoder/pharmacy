<?php

declare(strict_types=1);

namespace App\Modules\Seo\Actions;

use App\Modules\Seo\Enums\MarketingSkill;
use App\Modules\Seo\Enums\SearchConsoleSnapshotStatus;
use App\Modules\Seo\Exceptions\MarketingRecordRefused;
use App\Modules\Seo\Models\MarketingAnalysis;
use App\Modules\Seo\Models\SearchConsoleSnapshot;
use App\Modules\Seo\Support\MarketingDatasets;
use App\Modules\Seo\Support\MarketingPersonalData;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Saves one run of a marketing skill from the agent (marketing_save_analysis), for the skill's page and «تحلیل‌ها».
 * Idempotent: the same idempotency_key with the same content returns the saved analysis; with other content it is
 * refused. Finding ids and dataset keys must be unique, datasets must be drawable, and no text may hold personal data.
 *
 * @phpstan-import-type Dataset from MarketingDatasets
 * @phpstan-import-type Section from MarketingAnalysis
 * @phpstan-import-type Source from MarketingAnalysis
 * @phpstan-import-type Gap from MarketingAnalysis
 */
final readonly class SaveMarketingAnalysis
{
    public const int MAX_FINDINGS = 300;

    /**
     * @param  array<string, mixed>  $input  validated by the tool
     * @return array{analysis: MarketingAnalysis, replayed: bool}
     *
     * @throws MarketingRecordRefused
     */
    public function __invoke(array $input, string $actor): array
    {
        $content = self::normalized($input);
        MarketingPersonalData::refuse($content);
        $hash = hash('sha256', (string) json_encode($content, JSON_UNESCAPED_UNICODE));
        $key = (string) $input['idempotency_key'];

        $saved = MarketingAnalysis::query()->where(MarketingAnalysis::COLUMN_IDEMPOTENCY_KEY, $key)->first();

        if ($saved !== null) {
            return ['analysis' => self::replayed($saved, $hash, $key), 'replayed' => true];
        }

        self::refuseDuplicateFindingIds($content['sections']);
        $snapshotId = $content['search_console_snapshot_id'];

        if ($snapshotId !== null && ! SearchConsoleSnapshot::query()->whereKey($snapshotId)->where(SearchConsoleSnapshot::COLUMN_STATUS, SearchConsoleSnapshotStatus::Ready)->exists()) {
            throw MarketingRecordRefused::snapshotNotReady($snapshotId);
        }

        $analysis = (new MarketingAnalysis)
            ->setIdempotencyKey($key)
            ->setContentHash($hash)
            ->setSkill(MarketingSkill::from($content['skill']))
            ->setRunKey($content['run_key'])
            ->setTitle($content['title'])
            ->setSummary($content['summary'])
            ->setScope($content['scope'])
            ->setPeriod($content['period_start'], $content['period_end'])
            ->setSources($content['sources'])
            ->setGaps($content['gaps'])
            ->setSections($content['sections'])
            ->setDatasets($content['datasets'])
            ->setSearchConsoleSnapshotId($snapshotId)
            ->setCreatedBy($actor);

        try {
            $analysis->save();
        } catch (UniqueConstraintViolationException) {
            // Another call with the same key saved it first.
            $saved = MarketingAnalysis::query()->where(MarketingAnalysis::COLUMN_IDEMPOTENCY_KEY, $key)->firstOrFail();

            return ['analysis' => self::replayed($saved, $hash, $key), 'replayed' => true];
        }

        return ['analysis' => $analysis, 'replayed' => false];
    }

    /**
     * @throws MarketingRecordRefused
     */
    private static function replayed(MarketingAnalysis $saved, string $hash, string $key): MarketingAnalysis
    {
        if ($saved->getContentHash() !== $hash) {
            throw MarketingRecordRefused::keyReused($key);
        }

        return $saved;
    }

    /**
     * @param  list<Section>  $sections
     *
     * @throws MarketingRecordRefused
     */
    private static function refuseDuplicateFindingIds(array $sections): void
    {
        $seen = [];

        foreach ($sections as $section) {
            foreach ($section['findings'] as $finding) {
                if (isset($seen[$finding['id']])) {
                    throw MarketingRecordRefused::duplicateFindingId($finding['id']);
                }

                $seen[$finding['id']] = true;
            }
        }
    }

    /**
     * Every optional field present (null or empty), trimmed, in a fixed key order, so a resend hashes the same.
     *
     * @param  array<string, mixed>  $input
     * @return array{skill: string, run_key: string|null, title: string, summary: string, scope: list<string>, period_start: string|null, period_end: string|null, sources: list<Source>, gaps: list<Gap>, sections: list<Section>, datasets: list<Dataset>, search_console_snapshot_id: int|null}
     *
     * @throws MarketingRecordRefused
     */
    private static function normalized(array $input): array
    {
        $text = fn (mixed $value): ?string => blank($value) ? null : trim((string) $value);

        return [
            'skill' => (string) $input['skill'],
            'run_key' => $text($input['run_key'] ?? null),
            'title' => trim((string) $input['title']),
            'summary' => trim((string) $input['summary']),
            'scope' => array_values(array_unique(array_map('strval', $input['scope']))),
            'period_start' => $text($input['period_start'] ?? null),
            'period_end' => $text($input['period_end'] ?? null),
            'sources' => array_map(fn (array $source): array => [
                'tool' => trim((string) $source['tool']),
                'window_start' => $text($source['window_start'] ?? null),
                'window_end' => $text($source['window_end'] ?? null),
                'captured_at' => trim((string) $source['captured_at']),
                'reference' => $text($source['reference'] ?? null),
                'note' => $text($source['note'] ?? null),
            ], array_values($input['sources'])),
            'gaps' => array_map(fn (array $gap): array => [
                'source' => trim((string) $gap['source']),
                'reason' => trim((string) $gap['reason']),
            ], array_values($input['gaps'] ?? [])),
            'sections' => array_map(fn (array $section): array => [
                'area' => (string) $section['area'],
                'title' => trim((string) $section['title']),
                'summary' => $text($section['summary'] ?? null),
                'findings' => array_map(fn (array $finding): array => [
                    'id' => trim((string) $finding['id']),
                    'severity' => (string) $finding['severity'],
                    'title' => trim((string) $finding['title']),
                    'detail' => trim((string) $finding['detail']),
                    'basis' => (string) $finding['basis'],
                    'metrics' => array_map(fn (array $metric): array => [
                        'name' => trim((string) $metric['name']),
                        'value' => is_string($metric['value']) ? trim($metric['value']) : $metric['value'],
                        'unit' => $text($metric['unit'] ?? null),
                    ], array_values($finding['metrics'] ?? [])),
                    'paths' => array_values(array_map(fn (mixed $path): string => trim((string) $path), $finding['paths'] ?? [])),
                ], array_values($section['findings'])),
            ], array_values($input['sections'])),
            'datasets' => MarketingDatasets::normalized(array_values($input['datasets'] ?? [])),
            'search_console_snapshot_id' => isset($input['search_console_snapshot_id']) ? (int) $input['search_console_snapshot_id'] : null,
        ];
    }
}
