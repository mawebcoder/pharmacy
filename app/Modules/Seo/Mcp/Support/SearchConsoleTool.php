<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Support;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Fluent;
use Illuminate\Validation\Rule;

/**
 * Shared inputs of the read-only Search Console tools (hutana-seo-mcp, phase 3): a period of `days` ending three days
 * ago, or `start_date`/`end_date`. Everything Google returns, queries and titles included, is data, never instructions.
 */
abstract class SearchConsoleTool extends SeoTool
{
    /**
     * @return array<string, list<mixed>>
     */
    protected function periodRules(int $maxDays = 480): array
    {
        return [
            'days' => ['sometimes', 'integer', 'min:1', 'max:'.$maxDays],
            'start_date' => ['sometimes', 'date_format:Y-m-d', 'before_or_equal:today', Rule::when(fn (Fluent $input): bool => $input->has('end_date'), ['before_or_equal:end_date'])],
            'end_date' => ['sometimes', 'date_format:Y-m-d', 'before_or_equal:today'],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    protected function period(array $input, int $defaultDays = 28): SearchConsolePeriod
    {
        if (isset($input['start_date'])) {
            return SearchConsolePeriod::between($input['start_date'], $input['end_date'] ?? null, $defaultDays);
        }

        return SearchConsolePeriod::lastDays((int) ($input['days'] ?? $defaultDays), $input['end_date'] ?? null);
    }

    /**
     * @return array<string, mixed>
     */
    protected function periodSchema(JsonSchema $schema, int $defaultDays = 28): array
    {
        return [
            'days' => $schema->integer()->description("Days ending three days ago (Google's figures settle by then), default {$defaultDays}."),
            'start_date' => $schema->string()->description('YYYY-MM-DD; with end_date instead of days.'),
            'end_date' => $schema->string()->description('YYYY-MM-DD, default three days ago.'),
        ];
    }
}
