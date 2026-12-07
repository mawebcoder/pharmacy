<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\Subcategory;
use App\Modules\Catalog\Models\Tag;
use App\Modules\Shared\Support\SearchText;
use Meilisearch\Client;

/**
 * Replaces the synonyms of the Meilisearch product, brand, category and subcategory indexes (roadmap D21.5.6; brands and categories
 * since 2026-11-15). A group is mutual: every word or phrase in it finds the others; a one-way group (2026-12-07) only
 * makes its first phrase find the rest. Text is normalised like
 * product text so «ویتامين دي» and «ویتامین دی» agree. Used by the Search module whenever its synonyms change.
 */
final readonly class ApplySearchSynonyms
{
    public function __construct(private Client $meilisearch) {}

    /**
     * @param  list<list<string>>  $groups  e.g. [['ویتامین دی', 'ویتامین d', 'd3', 'vitamin d'], …]
     * @param  list<list<string>>  $oneWayGroups  the term first, then what it also finds
     */
    public function __invoke(array $groups, array $oneWayGroups = []): void
    {
        /** @var array<non-empty-string, list<non-empty-string>> $synonyms phrases are non-empty (map() drops empty ones) */
        $synonyms = self::map($groups, $oneWayGroups);

        foreach ([new Product, new Brand, new Category, new Subcategory, new Tag] as $model) {
            $this->meilisearch->index($model->indexableAs())->updateSynonyms($synonyms);
        }
    }

    /**
     * @param  list<list<string>>  $groups
     * @param  list<list<string>>  $oneWayGroups
     * @return array<string, list<string>> every normalised phrase => the phrases it also finds
     */
    public static function map(array $groups, array $oneWayGroups = []): array
    {
        $map = [];
        $add = function (string $phrase, array $others) use (&$map): void {
            if ($others !== []) {
                $map[$phrase] = array_values(array_unique([...($map[$phrase] ?? []), ...$others]));
            }
        };

        foreach ($groups as $group) {
            $phrases = self::phrases($group);

            foreach ($phrases as $phrase) {
                $add($phrase, array_values(array_diff($phrases, [$phrase])));
            }
        }

        foreach ($oneWayGroups as $group) {
            $phrases = self::phrases($group);

            if ($phrases !== []) {
                $add($phrases[0], array_values(array_diff($phrases, [$phrases[0]])));
            }
        }

        ksort($map);

        return $map;
    }

    /**
     * @param  list<string>  $group
     * @return list<string>
     */
    private static function phrases(array $group): array
    {
        return array_values(array_unique(array_filter(array_map(SearchText::normalize(...), $group), fn (string $phrase): bool => $phrase !== '')));
    }
}
