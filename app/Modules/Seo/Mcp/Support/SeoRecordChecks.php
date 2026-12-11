<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Support;

use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductCollection;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Catalog\Models\Tag;
use App\Modules\Seo\Enums\SeoEntityType;
use App\Modules\Seo\Support\SeoContentRules;
use App\Modules\Seo\Support\SeoFieldAllowlist;
use App\Modules\Seo\Support\SeoText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Checks of the records behind the pages (references/google-guidance.md), from the database only: missing,
 * duplicate and badly sized SEO text, thin listings, shared product text, overlapping categories and health claims.
 */
final class SeoRecordChecks
{
    /**
     * @param  list<SeoEntityType>  $types
     * @return list<array<string, mixed>>
     */
    public static function run(array $types): array
    {
        $issues = [];

        foreach ($types as $type) {
            $records = self::records($type);
            $issues = [...$issues, ...self::text($type, $records), ...self::content($type, $records)];
        }

        if (array_filter($types, fn (SeoEntityType $type): bool => in_array($type, [SeoEntityType::Category, SeoEntityType::Subcategory, SeoEntityType::Tag], true)) !== []) {
            $issues = [...$issues, ...self::overlappingTaxonomy()];
        }

        $empty = array_values(array_filter($issues, fn (array $issue): bool => $issue['code'] === 'noindex_empty'));

        if ($empty !== []) {
            $issues[] = SeoIssue::make('soft_404_risk', count($empty).' listing pages (categories, subcategories, brands, tags) answer 200 with no product for sale. They are noindex today, which keeps them out of results, but Googlebot still crawls them; stock them, merge them, or decide whether empty ones should answer 404 (owner\'s decision).', ['count' => count($empty)]);
        }

        return $issues;
    }

    /**
     * The title a record's page shows before « | هوتانا».
     */
    public static function effectiveTitle(SeoEntityType $type, Model $record): string
    {
        $seoTitle = $type->isWritable() ? $record->getAttribute(SeoFieldAllowlist::FIELD_TITLE) : null;

        return filled($seoTitle) ? (string) $seoTitle : ($record instanceof Brand ? 'برند '.$record->getNameFa() : $type->name($record));
    }

    public static function effectiveDescription(SeoEntityType $type, Model $record): ?string
    {
        return SeoText::description(
            $type->isWritable() ? $record->getAttribute(SeoFieldAllowlist::FIELD_DESCRIPTION) : null,
            $record instanceof Product ? $record->getShortDescription() : null,
            $record->getAttribute('description'),
        );
    }

    /**
     * Public records of a type (only those have pages to rank).
     *
     * @return Collection<int, Model>
     */
    private static function records(SeoEntityType $type): Collection
    {
        return EntityFacts::query($type)
            ->when($type === SeoEntityType::Product, fn (Builder $query) => $query->with(['brand', 'variants']))
            ->get()
            ->filter(fn (Model $record): bool => EntityFacts::isPublic($record))
            ->values();
    }

    /**
     * @param  Collection<int, Model>  $records
     * @return list<array<string, mixed>>
     */
    private static function text(SeoEntityType $type, Collection $records): array
    {
        $issues = [];
        $titles = [];
        $descriptions = [];
        $boilerplate = [];
        $names = [];

        foreach ($records as $record) {
            $at = ['entity_type' => $type->value, 'ids' => [(int) $record->getKey()], 'urls' => [$type->url($record)]];
            $title = self::effectiveTitle($type, $record);
            $description = self::effectiveDescription($type, $record);
            $titles[$title][] = $record;
            $boilerplate[(string) preg_replace('/[\d۰-۹]+/u', '#', $title)][] = $record;
            $names[$type->name($record)][] = $record;

            if ($description !== null) {
                $descriptions[$description][] = $record;
            }

            if ($type->isWritable()) {
                $seoTitle = $record->getAttribute(SeoFieldAllowlist::FIELD_TITLE);
                $seoDescription = $record->getAttribute(SeoFieldAllowlist::FIELD_DESCRIPTION);

                if (blank($seoTitle)) {
                    $issues[] = SeoIssue::make('missing_title', "No seo_title; the page shows «{$title}».", $at);
                } elseif (! self::inRange(SeoFieldAllowlist::FIELD_TITLE, $seoTitle)) {
                    $issues[] = SeoIssue::make('title_length', 'seo_title has '.mb_strlen($seoTitle).' characters.', $at);
                }

                if (blank($seoDescription)) {
                    $issues[] = SeoIssue::make('missing_description', $description === null ? 'No description at all; the site default is shown.' : 'No seo_description; built from the record text.', $at);
                } elseif (! self::inRange(SeoFieldAllowlist::FIELD_DESCRIPTION, $seoDescription)) {
                    $issues[] = SeoIssue::make('description_length', 'seo_description has '.mb_strlen($seoDescription).' characters.', $at);
                }
            }

            if (($word = SeoTextChecks::repeatedWord($title)) !== null) {
                $issues[] = SeoIssue::make('title_repetition', "«{$word}» repeats in «{$title}».", $at);
            }

            if (SeoTextChecks::isLatinOnly($title)) {
                $issues[] = SeoIssue::make('title_script', "«{$title}» has no Persian text.", $at);
            }

            if (($year = SeoTextChecks::outdatedYear($title)) !== null) {
                $issues[] = SeoIssue::make('title_year', "«{$title}» names the year {$year}.", $at);
            }

            if (SeoTextChecks::isKeywordList($description)) {
                $issues[] = SeoIssue::make('description_keyword_list', 'The description reads as a keyword list.', $at);
            }

            $arabic = array_keys(array_filter([
                'name' => $type->name($record),
                'seo_title' => $type->isWritable() ? $record->getAttribute(SeoFieldAllowlist::FIELD_TITLE) : null,
                'seo_description' => $type->isWritable() ? $record->getAttribute(SeoFieldAllowlist::FIELD_DESCRIPTION) : null,
                'description' => $record->getAttribute('description'),
            ], fn (mixed $text): bool => preg_match('/[\x{064A}\x{0643}]/u', (string) $text) === 1));

            if ($arabic !== []) {
                $issues[] = SeoIssue::make('arabic_characters', 'Arabic ي or ك instead of Persian ی or ک in '.implode(', ', $arabic).'; searches typed with Persian letters may not match.', $at);
            }

            if ($record instanceof Product && blank($record->getNameEn())) {
                $issues[] = SeoIssue::make('name_en_missing', 'No English name: shoppers who search the Latin brand or product name (a common mixed-script search) will not find it.', $at);
            }

            if (preg_match('/[^\x20-\x7E]/', (string) $record->getAttribute('slug')) === 1) {
                $issues[] = SeoIssue::make('persian_slug', 'Persian slug (valid, but unlike the rest). A Latin slug can be staged (seo_stage_metadata_update, field slug); the old address redirects 301. Changing addresses is the owner\'s decision.', $at);
            }
        }

        $issues = [...$issues, ...self::groups($type, $titles, 'duplicate_title', 'Same page title «%s»')];
        $issues = [...$issues, ...self::groups($type, $descriptions, $type === SeoEntityType::Product ? 'description_shared' : 'duplicate_description', 'Same description «%s»')];
        $issues = [...$issues, ...self::groups($type, $names, 'duplicate_name', 'Same name «%s»')];

        $boilerplate = array_filter($boilerplate, fn (array $group, string $key): bool => str_contains($key, '#') && count(array_unique(array_map(fn (Model $record): string => self::effectiveTitle($type, $record), $group))) > 1, ARRAY_FILTER_USE_BOTH);

        return [...$issues, ...self::groups($type, $boilerplate, 'title_boilerplate', 'Titles differ only by a number: «%s»')];
    }

    /**
     * @param  Collection<int, Model>  $records
     * @return list<array<string, mixed>>
     */
    private static function content(SeoEntityType $type, Collection $records): array
    {
        $issues = [];
        $brands = $type === SeoEntityType::Product ? Brand::query()->get() : collect();

        foreach ($records as $record) {
            $at = ['entity_type' => $type->value, 'ids' => [(int) $record->getKey()], 'urls' => [$type->url($record)]];

            if (in_array($type, [SeoEntityType::Category, SeoEntityType::Subcategory, SeoEntityType::Brand], true) || $record instanceof ProductCollection) {
                if (blank(strip_tags((string) $record->getAttribute('description')))) {
                    $issues[] = SeoIssue::make('thin_listing', 'Listing page without a description.', $at);
                }

                if (! $record instanceof ProductCollection && EntityFacts::noindexReason($record) !== null) {
                    $issues[] = SeoIssue::make('noindex_empty', 'No product for sale, so the page is noindex.', $at);
                }
            }

            if ($record instanceof Tag && EntityFacts::noindexReason($record) !== null) {
                $issues[] = SeoIssue::make('noindex_empty', 'No product for sale, so the page is noindex.', $at);
            }

            if (! $record instanceof Product) {
                continue;
            }

            if (blank($record->getShortDescription()) || blank(strip_tags((string) $record->getDescription()))) {
                $issues[] = SeoIssue::make('product_text_missing', 'Short description or description is empty.', $at);
            }

            if (($word = SeoContentRules::claimWordIn($record->getShortDescription().' '.strip_tags((string) $record->getDescription()))) !== null) {
                $issues[] = SeoIssue::make('ymyl_claim_in_text', "The product text uses «{$word}»; never repeat it in SEO text and review the claim.", $at);
            }

            foreach ($brands as $brand) {
                if ($brand->getKey() !== $record->getBrandId() && mb_strlen($brand->getNameFa()) >= 3 && str_contains(str_replace(['اُ', 'ُ'], ['ا', ''], $record->getNameFa()), str_replace(['اُ', 'ُ'], ['ا', ''], $brand->getNameFa()))) {
                    $issues[] = SeoIssue::make('name_brand_mismatch', "The name mentions «{$brand->getNameFa()}» but the brand is «{$record->getBrand()?->getNameFa()}».", $at);
                }
            }

            if ($record->getVariants()->filter(fn (ProductVariant $variant): bool => $variant->isActive())->count() > 1) {
                $issues[] = SeoIssue::make('variants_without_group', 'Several active variants on one page without ProductGroup markup (a code change).', $at);
            }
        }

        if ($type === SeoEntityType::Product) {
            $byEnglish = $records->filter(fn (Model $record): bool => filled($record->getAttribute('name_en')))->groupBy(fn (Model $record): string => mb_strtolower((string) $record->getAttribute('name_en')));

            foreach ($byEnglish as $englishName => $group) {
                if ($group->map(fn (Model $record): string => (string) $record->getAttribute('name_fa'))->unique()->count() > 1) {
                    $issues[] = SeoIssue::make('english_name_mismatch', "Different products share the English name «{$englishName}».", ['entity_type' => 'product', 'ids' => $group->map(fn (Model $record): int => (int) $record->getKey())->values()->all()]);
                }
            }
        }

        return $issues;
    }

    /**
     * Categories, subcategories and tags with the same Persian or English name compete for the same searches.
     *
     * @return list<array<string, mixed>>
     */
    private static function overlappingTaxonomy(): array
    {
        $entries = [];

        foreach ([SeoEntityType::Category, SeoEntityType::Subcategory, SeoEntityType::Tag] as $type) {
            foreach (EntityFacts::query($type)->get() as $record) {
                foreach (array_filter([$record->getAttribute('name_fa'), $record->getAttribute('name_en')]) as $name) {
                    $entries[mb_strtolower(str_replace("\u{200C}", ' ', trim((string) $name)))][$type->value.':'.$record->getKey()] = $type->url($record);
                }
            }
        }

        $issues = [];

        foreach ($entries as $name => $pages) {
            if (count($pages) > 1) {
                $issues[] = SeoIssue::make('overlapping_taxonomy', "«{$name}» names ".count($pages).' listing pages; pick one main page and merge or differentiate the others (a human decision).', ['pages' => array_keys($pages), 'urls' => array_values($pages)]);
            }
        }

        return $issues;
    }

    /**
     * @param  array<string, list<Model>>  $groups
     * @return list<array<string, mixed>>
     */
    private static function groups(SeoEntityType $type, array $groups, string $code, string $detail): array
    {
        $issues = [];

        foreach ($groups as $value => $records) {
            if (count($records) > 1) {
                $issues[] = SeoIssue::make($code, sprintf($detail, mb_substr((string) $value, 0, 80)), [
                    'entity_type' => $type->value,
                    'ids' => array_map(fn (Model $record): int => (int) $record->getKey(), $records),
                    'urls' => array_map(fn (Model $record): string => $type->url($record), $records),
                ]);
            }
        }

        return $issues;
    }

    private static function inRange(string $field, string $value): bool
    {
        [$min, $max] = SeoContentRules::lengthRange($field);

        return mb_strlen($value) >= $min && mb_strlen($value) <= $max;
    }
}
