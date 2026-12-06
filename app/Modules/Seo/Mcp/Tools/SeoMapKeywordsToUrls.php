<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Enums\SeoEntityType;
use App\Modules\Seo\Mcp\Support\EntityFacts;
use App\Modules\Seo\Mcp\Support\SeoRecordChecks;
use App\Modules\Seo\Mcp\Support\SeoTextChecks;
use App\Modules\Seo\Mcp\Support\SeoTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('seo_map_keywords_to_urls')]
#[Description('Maps up to 50 Persian search phrases to Hutana\'s own pages: for each phrase the best landing page (name and page title matching every word), other pages competing for it (cannibalization: pick one main page and differentiate the rest), or no_landing_page. Internal only: no search volume or rankings (phase 3).')]
#[IsReadOnly]
final class SeoMapKeywordsToUrls extends SeoTool
{
    private const array DEFAULT_TYPES = ['category', 'subcategory', 'brand', 'tag', 'collection', 'product', 'page'];

    /** Listing pages win ties: they are the landing pages for broad phrases. */
    private const array TYPE_WEIGHT = ['category' => 5, 'subcategory' => 4, 'brand' => 3, 'tag' => 2, 'collection' => 2, 'page' => 1, 'product' => 0];

    public function handle(Request $request): Response|ResponseFactory
    {
        $input = $request->validate([
            'keywords' => ['required', 'array', 'min:1', 'max:50'],
            'keywords.*' => ['string', 'max:120'],
            'scope_types' => ['sometimes', 'array'],
            'scope_types.*' => ['string', 'in:'.implode(',', self::DEFAULT_TYPES)],
            'detect_cannibalization' => ['sometimes', 'boolean'],
        ]);
        $pages = $this->pages($input['scope_types'] ?? self::DEFAULT_TYPES);
        $mappings = [];

        foreach ($input['keywords'] as $keyword) {
            $words = array_values(array_filter(SeoTextChecks::words($keyword), fn (string $word): bool => mb_strlen($word) >= 2 && $word !== 'خرید'));
            $matches = array_values(array_filter($pages, fn (array $page): bool => $words !== [] && array_diff($words, $page['words']) === []));
            usort($matches, fn (array $a, array $b): int => [self::TYPE_WEIGHT[$b['entity_type']], -count($b['words'])] <=> [self::TYPE_WEIGHT[$a['entity_type']], -count($a['words'])]);
            $strip = fn (array $page): array => array_diff_key($page, ['words' => true]);

            $mappings[] = [
                'keyword' => $keyword,
                'best' => $matches === [] ? null : $strip($matches[0]),
                'competing' => ($input['detect_cannibalization'] ?? true) ? array_map($strip, array_slice(array_values(array_filter($matches, fn (array $page): bool => $page['entity_type'] !== 'product' && $page !== $matches[0])), 0, 5)) : [],
                'status' => $matches === [] ? 'no_landing_page' : 'mapped',
            ];
        }

        return $this->answer(['mappings' => $mappings]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'keywords' => $schema->array()->max(50)->items($schema->string())->description('Persian search phrases, e.g. «شامپو ضد ریزش مو».')->required(),
            'scope_types' => $schema->array()->items($schema->string()->enum(self::DEFAULT_TYPES)),
            'detect_cannibalization' => $schema->boolean(),
        ];
    }

    /**
     * Every public page with the words of its name and title.
     *
     * @param  list<string>  $types
     * @return list<array<string, mixed>>
     */
    private function pages(array $types): array
    {
        $pages = [];

        foreach ($types as $value) {
            $type = SeoEntityType::from($value);

            foreach (EntityFacts::query($type)->get() as $record) {
                /** @var Model $record */
                if (! EntityFacts::isPublic($record)) {
                    continue;
                }

                $title = SeoRecordChecks::effectiveTitle($type, $record);
                $pages[] = [
                    'entity_type' => $type->value,
                    'id' => (int) $record->getKey(),
                    'name' => $type->name($record),
                    'title' => $title,
                    'url' => $type->url($record),
                    'words' => array_values(array_unique(SeoTextChecks::words($type->name($record).' '.$title.' '.$record->getAttribute('name_en')))),
                ];
            }
        }

        return $pages;
    }
}
