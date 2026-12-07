<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Support;

use App\Modules\Seo\Enums\SeoEntityType;
use Illuminate\Database\Eloquent\Model;

/**
 * Hutana's own landing page for a Persian search phrase: the public page whose name and title contain every word of
 * it, listing pages before products, and the other pages competing for it (seo_map_keywords_to_urls and the Search
 * Console tools).
 */
final class KeywordLandingPages
{
    public const array TYPES = ['category', 'subcategory', 'brand', 'tag', 'collection', 'product', 'page'];

    /** Listing pages win ties: they are the landing pages for broad phrases. */
    private const array TYPE_WEIGHT = ['category' => 5, 'subcategory' => 4, 'brand' => 3, 'tag' => 2, 'collection' => 2, 'page' => 1, 'product' => 0];

    /**
     * @param  list<string>  $keywords
     * @param  list<string>  $types
     * @return list<array{keyword: string, best: array<string, mixed>|null, competing: list<array<string, mixed>>, status: string}>
     */
    public function map(array $keywords, array $types = self::TYPES, bool $withCompeting = true): array
    {
        $pages = $this->pages($types);
        $mappings = [];

        foreach ($keywords as $keyword) {
            $words = array_values(array_filter(SeoTextChecks::words($keyword), fn (string $word): bool => mb_strlen($word) >= 2 && $word !== 'خرید'));
            $matches = array_values(array_filter($pages, fn (array $page): bool => $words !== [] && array_diff($words, $page['words']) === []));
            usort($matches, fn (array $a, array $b): int => [self::TYPE_WEIGHT[$b['entity_type']], -count($b['words'])] <=> [self::TYPE_WEIGHT[$a['entity_type']], -count($a['words'])]);
            $strip = fn (array $page): array => array_diff_key($page, ['words' => true]);

            $mappings[] = [
                'keyword' => $keyword,
                'best' => $matches === [] ? null : $strip($matches[0]),
                'competing' => $withCompeting ? array_map($strip, array_slice(array_values(array_filter($matches, fn (array $page): bool => $page['entity_type'] !== 'product' && $page !== $matches[0])), 0, 5)) : [],
                'status' => $matches === [] ? 'no_landing_page' : 'mapped',
            ];
        }

        return $mappings;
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
