<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Mcp\Support\GoogleAnalytics;
use App\Modules\Seo\Mcp\Support\GoogleAnalyticsTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('ga4_list_events')]
#[Description('The events Google Analytics 4 received from hutana.ir over a period (read-only, cached): each event name with its count and users, whether it is marked a key event, and the key events that never arrived. Use it to see what the site really sends before suggesting events (hutana-analytics-events). Answers phase_not_enabled until GA4_PROPERTY_ID and a key are set.')]
#[IsReadOnly]
final class Ga4ListEvents extends GoogleAnalyticsTool
{
    public function handle(Request $request, GoogleAnalytics $analytics): Response|ResponseFactory
    {
        $input = $request->validate($this->periodRules());
        $period = $this->period($input);

        try {
            $report = $analytics->report(['eventName'], ['eventCount', 'totalUsers'], $period, limit: 500);
            $keyEvents = $analytics->keyEvents();
        } catch (SeoProposalRefused $refused) {
            return $this->refused($refused);
        }

        $received = array_column($report['rows'], 'eventName');

        return $this->answer([
            'property_id' => $analytics->propertyId(),
            'period' => $period->toArray(),
            'events' => array_map(fn (array $row): array => [
                'event_name' => $row['eventName'],
                'events' => $row['eventCount'],
                'users' => $row['totalUsers'],
                'is_key_event' => in_array($row['eventName'], $keyEvents, true),
            ], $report['rows']),
            'key_events' => $keyEvents,
            'key_events_not_received' => array_values(array_diff($keyEvents, $received)),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return $this->periodSchema($schema);
    }
}
