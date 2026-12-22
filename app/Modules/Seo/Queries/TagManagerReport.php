<?php

declare(strict_types=1);

namespace App\Modules\Seo\Queries;

use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Mcp\Support\GoogleTagManager;
use App\Modules\Seo\Models\AnalyticsSnapshot;
use App\Modules\Seo\Models\TagManagerSnapshot;
use App\Modules\Seo\Support\AnalyticsSiteEvents;

/**
 * «کانتینر زنده» of the marketing panel («بازاریابی»): the Google Tag Manager container read fresh through the Tag
 * Manager API (the workspace's tags, triggers and variables in plain rows, the live version, the version history and
 * the unpublished changes), and, at display time, which trigger and tag carry each of the site's events to GA4 and how
 * many GA4 received (coverage()).
 */
final readonly class TagManagerReport
{
    /** Tag Manager's own ids of the built-in triggers a tag can fire on. */
    public const array BUILT_IN_TRIGGER_NAMES = [
        '2147479553' => 'All Pages',
        '2147479572' => 'Consent Initialization - All Pages',
        '2147479573' => 'Initialization - All Pages',
    ];

    public const array TYPE_LABELS = [
        'googtag' => 'Google tag',
        'gaawe' => 'رویداد GA4',
        'html' => 'HTML سفارشی',
        'customEvent' => 'رویداد سفارشی',
        'pageview' => 'بازدید صفحه',
        'v' => 'متغیر Data Layer',
        'c' => 'مقدار ثابت',
        'jsm' => 'جاوااسکریپت سفارشی',
    ];

    public function __construct(private GoogleTagManager $tagManager) {}

    /**
     * @return array<string, mixed>
     *
     * @throws SeoProposalRefused when Tag Manager is not connected or answers with an error
     */
    public function build(): array
    {
        $container = $this->tagManager->container();
        $triggers = array_map(self::trigger(...), $container['triggers']);
        // `+`, not a spread: GTM's ids are numeric strings, which a spread would renumber.
        $triggerNames = array_column($triggers, 'name', 'id') + self::BUILT_IN_TRIGGER_NAMES;

        return [
            'container' => (string) config('services.google_tag_manager.container_id'),
            'workspace' => $container['workspace'],
            'live_version' => $container['live_version'],
            'tags' => array_map(fn (array $tag): array => self::tag($tag, $triggerNames), $container['tags']),
            'triggers' => $triggers,
            'variables' => array_map(self::variable(...), $container['variables']),
            'built_in_variables' => array_map(fn (array $variable): string => (string) ($variable['name'] ?? $variable['type'] ?? ''), $container['built_in_variables']),
            'versions' => $this->tagManager->versions(),
            'unpublished' => $this->tagManager->unpublishedChanges(),
        ];
    }

    /**
     * Each site event with the triggers that catch it, the tags they fire, and how many GA4 received in the latest
     * 28-day snapshot (null before the first GA4 refresh).
     *
     * @return list<array{event: string, label: string, stage: string, triggers: list<string>, tags: list<string>, ga4_events: int|null, status: string}>
     */
    public static function coverage(TagManagerSnapshot $snapshot, ?AnalyticsSnapshot $analytics): array
    {
        $received = $analytics === null ? null : array_column($analytics->dataset('events'), 'eventCount_after', 'eventName');
        $tags = $snapshot->dataset('tags');
        $rows = [];

        foreach (AnalyticsSiteEvents::EVENTS as $event => $about) {
            $triggers = array_values(array_filter($snapshot->dataset('triggers'), fn (array $trigger): bool => self::catches($trigger, $event)));
            $triggerNames = array_column($triggers, 'name');
            $firing = array_values(array_filter($tags, fn (array $tag): bool => ! $tag['paused'] && array_intersect($tag['triggers'], $triggerNames) !== []));
            $count = $received === null ? null : (int) ($received[$event] ?? 0);

            $rows[] = [
                'event' => $event,
                'label' => $about['label'],
                'stage' => $about['stage'],
                'triggers' => $triggerNames,
                'tags' => array_column($firing, 'name'),
                'ga4_events' => $count,
                'status' => match (true) {
                    $firing === [] => 'no_tag',
                    $count === null => 'unknown',
                    $count === 0 => 'not_received',
                    default => 'ok',
                },
            ];
        }

        return $rows;
    }

    /**
     * Whether a Custom Event trigger fires for an event name, as GTM would decide it.
     *
     * @param  array<string, mixed>  $trigger
     */
    public static function catches(array $trigger, string $event): bool
    {
        if ($trigger['type'] !== 'customEvent' || $trigger['value'] === '') {
            return false;
        }

        $value = (string) $trigger['value'];

        return match ($trigger['match']) {
            'equals' => $value === $event,
            'contains' => str_contains($event, $value),
            'startsWith' => str_starts_with($event, $value),
            'endsWith' => str_ends_with($event, $value),
            'matchRegex' => @preg_match('~'.str_replace('~', '\~', $value).'~', $event) === 1,
            default => false,
        };
    }

    /**
     * @param  array<string, mixed>  $tag
     * @param  array<int|string, string>  $triggerNames
     * @return array{id: string, name: string, type: string, event_name: string|null, measurement_id: string|null, sends_ecommerce: bool, parameters: list<string>, triggers: list<string>, paused: bool}
     */
    private static function tag(array $tag, array $triggerNames): array
    {
        $parameters = array_column((array) ($tag['parameter'] ?? []), null, 'key');
        $eventParameters = array_map(
            fn (array $row): string => implode(' = ', array_column((array) ($row['map'] ?? []), 'value')),
            (array) ($parameters['eventSettingsTable']['list'] ?? []),
        );

        return [
            'id' => (string) ($tag['tagId'] ?? ''),
            'name' => (string) ($tag['name'] ?? ''),
            'type' => (string) ($tag['type'] ?? ''),
            'event_name' => isset($parameters['eventName']) ? (string) $parameters['eventName']['value'] : null,
            'measurement_id' => (string) ($parameters['measurementIdOverride']['value'] ?? $parameters['tagId']['value'] ?? '') ?: null,
            'sends_ecommerce' => ($parameters['sendEcommerceData']['value'] ?? 'false') === 'true',
            'parameters' => array_values($eventParameters),
            'triggers' => array_values(array_map(fn (mixed $id): string => $triggerNames[(string) $id] ?? (string) $id, (array) ($tag['firingTriggerId'] ?? []))),
            'paused' => (bool) ($tag['paused'] ?? false),
        ];
    }

    /**
     * @param  array<string, mixed>  $trigger
     * @return array{id: string, name: string, type: string, match: string, value: string}
     */
    private static function trigger(array $trigger): array
    {
        $filter = (array) ($trigger['customEventFilter'][0] ?? []);
        $value = array_column((array) ($filter['parameter'] ?? []), 'value', 'key')['arg1'] ?? '';

        return [
            'id' => (string) ($trigger['triggerId'] ?? ''),
            'name' => (string) ($trigger['name'] ?? ''),
            'type' => (string) ($trigger['type'] ?? ''),
            'match' => (string) ($filter['type'] ?? ''),
            'value' => (string) $value,
        ];
    }

    /**
     * @param  array<string, mixed>  $variable
     * @return array{id: string, name: string, type: string, key: string}
     */
    private static function variable(array $variable): array
    {
        return [
            'id' => (string) ($variable['variableId'] ?? ''),
            'name' => (string) ($variable['name'] ?? ''),
            'type' => (string) ($variable['type'] ?? ''),
            'key' => (string) (array_column((array) ($variable['parameter'] ?? []), 'value', 'key')['name'] ?? ''),
        ];
    }
}
