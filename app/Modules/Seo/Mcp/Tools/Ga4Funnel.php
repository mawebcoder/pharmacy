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

#[Name('ga4_funnel')]
#[Description('The shopping funnel of hutana.ir in Google Analytics 4 (read-only, cached): users and events at view_item → add_to_cart → begin_checkout → add_shipping_info → add_payment_info → purchase over a period, each step\'s share of the step before and of the first, optionally split by channel, device or landing page. A step whose event the site does not send yet shows 0 and is listed in missing_steps (see hutana-analytics-events). Answers phase_not_enabled until GA4_PROPERTY_ID and a key are set.')]
#[IsReadOnly]
final class Ga4Funnel extends GoogleAnalyticsTool
{
    public const array STEPS = ['view_item', 'add_to_cart', 'begin_checkout', 'add_shipping_info', 'add_payment_info', 'purchase'];

    private const array BREAKDOWNS = ['sessionDefaultChannelGroup', 'deviceCategory', 'landingPage', 'sessionSourceMedium'];

    public function handle(Request $request, GoogleAnalytics $analytics): Response|ResponseFactory
    {
        $input = $request->validate([
            ...$this->periodRules(),
            'breakdown' => ['sometimes', 'string', 'in:'.implode(',', self::BREAKDOWNS)],
        ]);
        $period = $this->period($input);
        $breakdown = $input['breakdown'] ?? null;

        try {
            $report = $analytics->report(
                $breakdown === null ? ['eventName'] : ['eventName', $breakdown],
                ['totalUsers', 'eventCount'],
                $period,
                [['dimension' => 'eventName', 'match_type' => 'FULL_REGEXP', 'value' => implode('|', self::STEPS)]],
                limit: GoogleAnalytics::MAX_ROWS,
            );
        } catch (SeoProposalRefused $refused) {
            return $this->refused($refused);
        }

        $groups = [];

        foreach ($report['rows'] as $row) {
            $groups[$breakdown === null ? 'all' : (string) $row[$breakdown]][(string) $row['eventName']] = $row;
        }

        $seen = array_unique(array_column($report['rows'], 'eventName'));

        return $this->answer([
            'property_id' => $analytics->propertyId(),
            'period' => $period->toArray(),
            'breakdown' => $breakdown,
            'funnels' => array_map(fn (string $group, array $events): array => ['group' => $group, 'steps' => self::steps($events)], array_keys($groups), $groups),
            'missing_steps' => array_values(array_diff(self::STEPS, $seen)),
            'note' => 'Users per step are counted separately, not as one path; read the shares as drop-off between steps.',
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->periodSchema($schema),
            'breakdown' => $schema->string()->enum(self::BREAKDOWNS)->description('Split the funnel by this; none gives one funnel.'),
        ];
    }

    /**
     * @param  array<string, array<string, mixed>>  $events
     * @return list<array{step: string, users: int, events: int, of_previous: float|null, of_first: float|null}>
     */
    private static function steps(array $events): array
    {
        $first = (int) ($events[self::STEPS[0]]['totalUsers'] ?? 0);
        $previous = null;
        $steps = [];

        foreach (self::STEPS as $step) {
            $users = (int) ($events[$step]['totalUsers'] ?? 0);
            $steps[] = [
                'step' => $step,
                'users' => $users,
                'events' => (int) ($events[$step]['eventCount'] ?? 0),
                'of_previous' => $previous === null || $previous === 0 ? null : round($users / $previous, 4),
                'of_first' => $first === 0 ? null : round($users / $first, 4),
            ];
            $previous = $users;
        }

        return $steps;
    }
}
