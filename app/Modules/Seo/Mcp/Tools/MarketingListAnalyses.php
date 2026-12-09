<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Mcp\Support\MarketingFacts;
use App\Modules\Seo\Mcp\Support\SeoTool;
use App\Modules\Seo\Models\MarketingAnalysis;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('marketing_list_analyses')]
#[Description('Read-only. Saved marketing analyses, newest first, 20 per page: id, title, scope, data window, number of findings, missing sources and the page URL. Read one in full with marketing_get_analysis.')]
#[IsReadOnly]
final class MarketingListAnalyses extends SeoTool
{
    private const int PER_PAGE = 20;

    public function handle(Request $request): ResponseFactory
    {
        $input = $request->validate(['page' => ['sometimes', 'integer', 'min:1']]);
        $page = (int) ($input['page'] ?? 1);
        $analyses = MarketingAnalysis::query()->latest(MarketingAnalysis::COLUMN_ID)->forPage($page, self::PER_PAGE + 1)->get();

        return $this->answer([
            'analyses' => $analyses->take(self::PER_PAGE)->map(fn (MarketingAnalysis $analysis): array => MarketingFacts::analysisSummary($analysis))->values()->all(),
            'page' => $page,
            'has_more' => $analyses->count() > self::PER_PAGE,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return ['page' => $schema->integer()];
    }
}
