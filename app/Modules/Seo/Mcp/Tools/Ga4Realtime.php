<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Mcp\Support\GoogleAnalytics;
use App\Modules\Seo\Mcp\Support\SeoTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('ga4_realtime')]
#[Description('Google Analytics 4 in the last minutes (read-only, never cached, at most 30 minutes): the people on the site, and events by event name (default), device, country, city or screen. activeUsers cannot be grouped by eventName (Google refuses the pair); active_users in the answer is the total. Use it to check that a newly built event really arrives before marking its proposal applied (hutana-analytics-events). Answers phase_not_enabled until GA4_PROPERTY_ID and a key are set.')]
#[IsReadOnly]
final class Ga4Realtime extends SeoTool
{
    public function handle(Request $request, GoogleAnalytics $analytics): Response|ResponseFactory
    {
        $input = $request->validate([
            'minutes' => ['sometimes', 'integer', 'min:1', 'max:30'],
            'dimensions' => ['sometimes', 'array', 'max:2'],
            'dimensions.*' => ['string', 'distinct', Rule::in(GoogleAnalytics::REALTIME_DIMENSIONS)],
            'metrics' => ['sometimes', 'array', 'max:3'],
            'metrics.*' => ['string', 'distinct', Rule::in(GoogleAnalytics::REALTIME_METRICS)],
        ]);
        $minutes = (int) ($input['minutes'] ?? 30);

        try {
            $report = $analytics->realtime(array_values($input['dimensions'] ?? ['eventName']), array_values($input['metrics'] ?? ['eventCount']), $minutes);
            // Google does not count users per event in realtime, so the people on the site are asked for on their own.
            $activeUsers = $analytics->realtime([], ['activeUsers'], $minutes)['totals']['activeUsers'] ?? 0;
        } catch (SeoProposalRefused $refused) {
            return $this->refused($refused);
        }

        return $this->answer([
            'property_id' => $analytics->propertyId(),
            'minutes' => $minutes,
            'active_users' => $activeUsers,
            'rows' => $report['rows'],
            'totals' => $report['totals'],
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'minutes' => $schema->integer()->description('The last minutes, 1–30, default 30.'),
            'dimensions' => $schema->array()->max(2)->items($schema->string()->enum(GoogleAnalytics::REALTIME_DIMENSIONS))->description('Default ["eventName"].'),
            'metrics' => $schema->array()->max(3)->items($schema->string()->enum(GoogleAnalytics::REALTIME_METRICS))->description('Default ["eventCount"]. activeUsers only with dimensions other than eventName.'),
        ];
    }
}
