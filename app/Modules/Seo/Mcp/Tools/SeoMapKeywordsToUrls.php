<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Mcp\Support\KeywordLandingPages;
use App\Modules\Seo\Mcp\Support\SeoTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('seo_map_keywords_to_urls')]
#[Description('Maps up to 50 Persian search phrases to Hutana\'s own pages: for each phrase the best landing page (name and page title matching every word), other pages competing for it (cannibalization: pick one main page and differentiate the rest), or no_landing_page. Internal only: no search volume; real rankings come from the gsc_* and seo_find_* Search Console tools.')]
#[IsReadOnly]
final class SeoMapKeywordsToUrls extends SeoTool
{
    public function handle(Request $request, KeywordLandingPages $landingPages): ResponseFactory
    {
        $input = $request->validate([
            'keywords' => ['required', 'array', 'min:1', 'max:50'],
            'keywords.*' => ['string', 'max:120'],
            'scope_types' => ['sometimes', 'array'],
            'scope_types.*' => ['string', 'in:'.implode(',', KeywordLandingPages::TYPES)],
            'detect_cannibalization' => ['sometimes', 'boolean'],
        ]);

        return $this->answer(['mappings' => $landingPages->map(
            array_values($input['keywords']),
            $input['scope_types'] ?? KeywordLandingPages::TYPES,
            $input['detect_cannibalization'] ?? true,
        )]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'keywords' => $schema->array()->max(50)->items($schema->string())->description('Persian search phrases, e.g. «شامپو ضد ریزش مو».')->required(),
            'scope_types' => $schema->array()->items($schema->string()->enum(KeywordLandingPages::TYPES)),
            'detect_cannibalization' => $schema->boolean(),
        ];
    }
}
