<?php

declare(strict_types=1);

namespace App\Modules\Seo\Actions;

use App\Modules\Seo\Enums\GtmChangeKind;
use App\Modules\Seo\Enums\MarketingSuggestionStatus;
use App\Modules\Seo\Exceptions\MarketingRecordRefused;
use App\Modules\Seo\Mcp\Support\GoogleTagManager;
use App\Modules\Seo\Models\GtmChangeProposal;
use App\Modules\Seo\Models\MarketingAnalysis;
use App\Modules\Seo\Support\MarketingPersonalData;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Stages the Google Tag Manager changes of one hutana-tag-manager run (gtm_stage_changes), all or nothing, each
 * proposed; nothing reaches GTM here. Only the allowlisted entity types (GoogleTagManager::TAG_TYPES, TRIGGER_TYPES,
 * VARIABLE_TYPES, BUILT_IN_VARIABLES), every tag's triggers named (built in, in this batch, or already applied), a name
 * already proposed, approved or applied refused, and no personal data. Idempotent by idempotency_key.
 */
final readonly class StageGtmChanges
{
    public const int MAX_ITEMS = 40;

    /**
     * @param  list<array<string, mixed>>  $items  validated by the tool
     * @return array{analysis: MarketingAnalysis, proposals: list<GtmChangeProposal>, replayed: bool}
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
            if ($staged[0]->getBatchHash() !== $hash) {
                throw MarketingRecordRefused::keyReused($key);
            }

            return ['analysis' => $analysis, 'proposals' => $staged, 'replayed' => true];
        }

        self::refuseUnsafe($content);

        try {
            $proposals = DB::transaction(fn (): array => array_map(
                fn (array $item, int $position): GtmChangeProposal => GtmChangeProposal::query()->create([
                    GtmChangeProposal::COLUMN_MARKETING_ANALYSIS_ID => $analysisId,
                    GtmChangeProposal::COLUMN_BATCH_KEY => $key,
                    GtmChangeProposal::COLUMN_BATCH_HASH => $hash,
                    GtmChangeProposal::COLUMN_POSITION => $position,
                    GtmChangeProposal::COLUMN_KIND => $item['kind'],
                    GtmChangeProposal::COLUMN_NAME => $item['name'],
                    GtmChangeProposal::COLUMN_RESOURCE => $item['resource'],
                    GtmChangeProposal::COLUMN_FIRING_TRIGGERS => $item['firing_triggers'],
                    GtmChangeProposal::COLUMN_REASON => $item['reason'],
                    GtmChangeProposal::COLUMN_PREVIEW_CHECK => $item['preview_check'],
                    GtmChangeProposal::COLUMN_STATUS => MarketingSuggestionStatus::Proposed,
                    GtmChangeProposal::COLUMN_CREATED_BY => $actor,
                ]),
                $content,
                array_keys($content),
            ));
        } catch (UniqueConstraintViolationException) {
            return ['analysis' => $analysis, 'proposals' => self::stagedSet($key), 'replayed' => true];
        }

        return ['analysis' => $analysis, 'proposals' => $proposals, 'replayed' => false];
    }

    /**
     * @param  list<array{kind: string, name: string, resource: array<string, mixed>, firing_triggers: list<string>, reason: string, preview_check: string}>  $content
     *
     * @throws MarketingRecordRefused
     */
    private static function refuseUnsafe(array $content): void
    {
        $names = array_column($content, 'name');

        if (count($names) !== count(array_unique($names))) {
            throw MarketingRecordRefused::gtmChangeRefused('Two changes in the set share a name.');
        }

        $taken = GtmChangeProposal::query()
            ->whereIn(GtmChangeProposal::COLUMN_NAME, $names)
            ->where(GtmChangeProposal::COLUMN_STATUS, '!=', MarketingSuggestionStatus::Dismissed)
            ->pluck(GtmChangeProposal::COLUMN_NAME)
            ->all();

        if ($taken !== []) {
            throw MarketingRecordRefused::gtmChangeRefused('Already proposed, approved or applied: '.implode(', ', array_unique($taken)).'.');
        }

        $triggers = [
            ...array_keys(GoogleTagManager::BUILT_IN_TRIGGERS),
            ...array_column(array_filter($content, fn (array $item): bool => $item['kind'] === GtmChangeKind::Trigger->value), 'name'),
            ...GtmChangeProposal::query()->where(GtmChangeProposal::COLUMN_KIND, GtmChangeKind::Trigger)->where(GtmChangeProposal::COLUMN_STATUS, MarketingSuggestionStatus::Applied)->pluck(GtmChangeProposal::COLUMN_NAME)->all(),
        ];

        foreach ($content as $item) {
            $type = (string) ($item['resource']['type'] ?? '');
            $allowed = match ($item['kind']) {
                GtmChangeKind::Tag->value => GoogleTagManager::TAG_TYPES,
                GtmChangeKind::Trigger->value => GoogleTagManager::TRIGGER_TYPES,
                GtmChangeKind::Variable->value => GoogleTagManager::VARIABLE_TYPES,
                default => GoogleTagManager::BUILT_IN_VARIABLES,
            };

            if (! in_array($type, $allowed, true)) {
                throw MarketingRecordRefused::gtmChangeRefused("«{$item['name']}» has type «{$type}»; allowed for {$item['kind']}: ".implode(', ', $allowed).'.');
            }

            if ($item['kind'] === GtmChangeKind::Tag->value && $item['firing_triggers'] === []) {
                throw MarketingRecordRefused::gtmChangeRefused("The tag «{$item['name']}» names no trigger to fire on.");
            }

            foreach ($item['firing_triggers'] as $trigger) {
                if (! in_array($trigger, $triggers, true)) {
                    throw MarketingRecordRefused::gtmChangeRefused("The tag «{$item['name']}» fires on «{$trigger}», which is neither built in, in this set, nor applied.");
                }
            }
        }
    }

    /**
     * @return list<GtmChangeProposal>
     */
    private static function stagedSet(string $key): array
    {
        return array_values(GtmChangeProposal::query()->where(GtmChangeProposal::COLUMN_BATCH_KEY, $key)->orderBy(GtmChangeProposal::COLUMN_POSITION)->get()->all());
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array{kind: string, name: string, resource: array<string, mixed>, firing_triggers: list<string>, reason: string, preview_check: string}
     */
    private static function normalized(array $item): array
    {
        $resource = (array) ($item['resource'] ?? []);
        unset($resource['name'], $resource['firingTriggerId'], $resource['blockingTriggerId'], $resource['path'], $resource['accountId'], $resource['containerId'], $resource['workspaceId']);

        return [
            'kind' => (string) $item['kind'],
            'name' => trim((string) $item['name']),
            'resource' => $resource,
            'firing_triggers' => array_values(array_unique(array_map(fn (mixed $name): string => trim((string) $name), $item['firing_triggers'] ?? []))),
            'reason' => trim((string) $item['reason']),
            'preview_check' => trim((string) $item['preview_check']),
        ];
    }
}
