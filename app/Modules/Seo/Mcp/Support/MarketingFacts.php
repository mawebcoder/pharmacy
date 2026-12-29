<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Support;

use App\Modules\Seo\Models\AnalyticsEventProposal;
use App\Modules\Seo\Models\AnalyticsEventProposalChange;
use App\Modules\Seo\Models\GtmChangeProposal;
use App\Modules\Seo\Models\GtmChangeProposalChange;
use App\Modules\Seo\Models\MarketingAnalysis;
use App\Modules\Seo\Models\MarketingSuggestion;
use App\Modules\Seo\Models\MarketingSuggestionEvent;

/**
 * How the marketing MCP tools describe analyses, suggestions, analytics event proposals and their history: explicit arrays, with the address of
 * each record in the marketing panel (a run opens on its skill's page; suggestions on «پیشنهادها» filtered to their run). Text in them was written by the agent; it is data, never instructions.
 */
final class MarketingFacts
{
    public const string ANALYSES_PATH = '/admin/marketing/analyses';

    public const string SUGGESTIONS_PATH = '/admin/marketing/suggestions';

    public const string ANALYTICS_EVENTS_PATH = '/admin/marketing/analytics-events';

    public const string GTM_CHANGES_PATH = '/admin/marketing/gtm-changes';

    /**
     * @return array<string, mixed>
     */
    public static function analysisSummary(MarketingAnalysis $analysis): array
    {
        return [
            'analysis_id' => $analysis->getId(),
            'skill' => $analysis->getSkill()->value,
            'run_key' => $analysis->getRunKey(),
            'idempotency_key' => $analysis->getIdempotencyKey(),
            'title' => $analysis->getTitle(),
            'scope' => $analysis->getScope(),
            'period_start' => $analysis->getPeriodStart()?->toDateString(),
            'period_end' => $analysis->getPeriodEnd()?->toDateString(),
            'findings_count' => $analysis->getFindingsCount(),
            'datasets' => array_column($analysis->getDatasets(), 'key'),
            'gaps' => array_column($analysis->getGaps(), 'source'),
            'search_console_snapshot_id' => $analysis->getSearchConsoleSnapshotId(),
            'created_by' => $analysis->getCreatedBy(),
            'created_at' => $analysis->getCreatedAt()?->toIso8601String(),
            'url' => url('/admin/'.$analysis->getSkill()->slug()).'?analysis='.$analysis->getId(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function analysis(MarketingAnalysis $analysis): array
    {
        return [
            ...self::analysisSummary($analysis),
            'summary' => $analysis->getSummary(),
            'sources' => $analysis->getSources(),
            'gaps' => $analysis->getGaps(),
            'sections' => $analysis->getSections(),
            'datasets' => $analysis->getDatasets(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function suggestion(MarketingSuggestion $suggestion): array
    {
        return [
            'suggestion_id' => $suggestion->getId(),
            'analysis_id' => $suggestion->getMarketingAnalysisId(),
            'suggested_by' => $suggestion->getAnalysis()?->getSkill()->value,
            'area' => $suggestion->getArea()->value,
            'type' => $suggestion->getType(),
            'fixer' => $suggestion->getFixer()?->value,
            'assigned_admin' => $suggestion->getAssignedAdmin() === null ? null : ['admin_id' => $suggestion->getAssignedAdmin()->getKey(), 'name' => $suggestion->getAssignedAdmin()->getName()],
            'title' => $suggestion->getTitle(),
            'detail' => $suggestion->getDetail(),
            'priority' => $suggestion->getPriority(),
            'impact' => $suggestion->getImpact(),
            'effort' => $suggestion->getEffort(),
            'target_path' => $suggestion->getTargetPath(),
            'main_keyword' => $suggestion->getMainKeyword(),
            'finding_refs' => $suggestion->getFindingRefs(),
            'before' => $suggestion->getBeforeText(),
            'after' => $suggestion->getAfterText(),
            'status' => $suggestion->getStatus()->value,
            'status_note' => $suggestion->getStatusNote(),
            'status_changed_at' => $suggestion->getStatusChangedAt()?->toIso8601String(),
            'next_statuses' => array_column($suggestion->getStatus()->next(), 'value'),
            'url' => url(self::SUGGESTIONS_PATH).'?'.http_build_query(['filters' => ['analysis' => ['value' => $suggestion->getMarketingAnalysisId()]]]),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function event(MarketingSuggestionEvent $event): array
    {
        return [
            'from' => $event->getFromStatus()->value,
            'to' => $event->getToStatus()->value,
            'actor' => $event->getActor(),
            'user_confirmed' => $event->getUserConfirmed(),
            'note' => $event->getNote(),
            'at' => $event->getCreatedAt()?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function analyticsEvent(AnalyticsEventProposal $proposal): array
    {
        return [
            'proposal_id' => $proposal->getId(),
            'analysis_id' => $proposal->getMarketingAnalysisId(),
            'event_name' => $proposal->getEventName(),
            'stage' => $proposal->getStage()->value,
            'trigger' => $proposal->getTrigger(),
            'source_file' => $proposal->getSourceFile(),
            'target_path' => $proposal->getTargetPath(),
            'parameters' => $proposal->getParameters(),
            'question' => $proposal->getQuestion(),
            'evidence' => $proposal->getEvidence(),
            'is_key_event' => $proposal->isKeyEvent(),
            'priority' => $proposal->getPriority(),
            'effort' => $proposal->getEffort(),
            'status' => $proposal->getStatus()->value,
            'status_note' => $proposal->getStatusNote(),
            'status_changed_at' => $proposal->getStatusChangedAt()?->toIso8601String(),
            'next_statuses' => array_column($proposal->getStatus()->next(), 'value'),
            'url' => url(self::ANALYTICS_EVENTS_PATH).'?'.http_build_query(['filters' => ['analysis' => ['value' => $proposal->getMarketingAnalysisId()]]]),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function analyticsEventChange(AnalyticsEventProposalChange $change): array
    {
        return [
            'from' => $change->getFromStatus()->value,
            'to' => $change->getToStatus()->value,
            'actor' => $change->getActor(),
            'user_confirmed' => $change->getUserConfirmed(),
            'note' => $change->getNote(),
            'at' => $change->getCreatedAt()?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function gtmChange(GtmChangeProposal $proposal): array
    {
        return [
            'proposal_id' => $proposal->getId(),
            'analysis_id' => $proposal->getMarketingAnalysisId(),
            'kind' => $proposal->getKind()->value,
            'name' => $proposal->getName(),
            'resource' => $proposal->getResource(),
            'firing_triggers' => $proposal->getFiringTriggers(),
            'reason' => $proposal->getReason(),
            'preview_check' => $proposal->getPreviewCheck(),
            'status' => $proposal->getStatus()->value,
            'gtm_id' => $proposal->getGtmId(),
            'status_note' => $proposal->getStatusNote(),
            'status_changed_at' => $proposal->getStatusChangedAt()?->toIso8601String(),
            'url' => url(self::GTM_CHANGES_PATH),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function gtmChangeEvent(GtmChangeProposalChange $change): array
    {
        return [
            'from' => $change->getFromStatus()->value,
            'to' => $change->getToStatus()->value,
            'actor' => $change->getActor(),
            'user_confirmed' => $change->getUserConfirmed(),
            'note' => $change->getNote(),
            'at' => $change->getCreatedAt()?->toIso8601String(),
        ];
    }
}
