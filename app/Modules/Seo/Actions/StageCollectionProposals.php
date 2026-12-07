<?php

declare(strict_types=1);

namespace App\Modules\Seo\Actions;

use App\Modules\Catalog\Http\Requests\StoreCollectionRequest;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductCollection;
use App\Modules\Seo\Enums\CollectionProposalAction;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Models\CollectionProposal;
use App\Modules\Seo\Support\SeoContentRules;
use App\Modules\Seo\Support\SeoFieldAllowlist;
use App\Modules\Shared\Support\PersianNormalizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Stores collections proposed by the agent as pending proposals (hutana-seo-mcp,
 * catalog_stage_collection_proposals): a new collection with its products, or products to add to an existing one.
 * Nothing on the site changes until the user confirms in chat (catalog_apply_collection_proposals) or an admin
 * approves. Names and slugs follow the same rules as the SEO identity fields (Persian name, Latin English name,
 * lowercase slug, unique, no health claims), the admin form's rules apply, and every product must be for sale. All or
 * nothing: if one item breaks a rule, nothing of the call is stored.
 */
final readonly class StageCollectionProposals
{
    public const int MAX_ITEMS = 20;

    public const int MAX_PRODUCTS = 100;

    /**
     * @param  list<array{action: string, collection_id?: int|null, name_fa?: string|null, name_en?: string|null, slug?: string|null, description?: string|null, is_active?: bool|null, product_ids: list<int>, rationale: string}>  $items
     * @return list<CollectionProposal>
     *
     * @throws SeoProposalRefused
     */
    public function __invoke(array $items, string $proposedBy): array
    {
        if (count($items) > self::MAX_ITEMS) {
            throw SeoProposalRefused::batchTooLarge(self::MAX_ITEMS);
        }

        $rows = [];
        $seen = [];

        foreach ($items as $item) {
            $productIds = array_values(array_unique(array_map(intval(...), $item['product_ids'])));
            $this->assertSellable($productIds);
            $row = [
                CollectionProposal::COLUMN_PRODUCT_IDS => $productIds,
                CollectionProposal::COLUMN_RATIONALE => trim($item['rationale']),
                CollectionProposal::COLUMN_STATUS => SeoProposalStatus::Pending,
                CollectionProposal::COLUMN_PROPOSED_BY => $proposedBy,
            ];

            $rows[] = CollectionProposalAction::from($item['action']) === CollectionProposalAction::Create
                ? $row + $this->newCollection($item, $seen)
                : $row + $this->addition((int) ($item['collection_id'] ?? 0), $productIds);
        }

        return DB::transaction(fn (): array => array_map(fn (array $row): CollectionProposal => CollectionProposal::query()->create($row), $rows));
    }

    /**
     * @param  array{name_fa?: string|null, name_en?: string|null, slug?: string|null, description?: string|null, is_active?: bool|null}  $item
     * @param  array<string, list<string>>  $seen
     * @return array<string, mixed>
     *
     * @throws SeoProposalRefused
     */
    private function newCollection(array $item, array &$seen): array
    {
        $text = fn (string $key): ?string => blank($item[$key] ?? null) ? null : trim((string) $item[$key]);
        $values = [
            ProductCollection::COLUMN_NAME_FA => $text('name_fa') === null ? null : PersianNormalizer::letters((string) $text('name_fa')),
            ProductCollection::COLUMN_NAME_EN => $text('name_en'),
            ProductCollection::COLUMN_SLUG => $text('slug'),
            ProductCollection::COLUMN_DESCRIPTION => $text('description'),
        ];

        foreach ([ProductCollection::COLUMN_NAME_FA, ProductCollection::COLUMN_SLUG] as $required) {
            if ($values[$required] === null) {
                throw SeoProposalRefused::validationFailed($required, 'is required for a new collection.');
            }
        }

        if (! is_bool($item['is_active'] ?? null)) {
            throw SeoProposalRefused::validationFailed('is_active', 'say whether the collection goes live at once; ask the user for each collection.');
        }

        foreach ([ProductCollection::COLUMN_NAME_FA => SeoFieldAllowlist::FIELD_NAME, ProductCollection::COLUMN_NAME_EN => SeoFieldAllowlist::FIELD_NAME_EN, ProductCollection::COLUMN_SLUG => SeoFieldAllowlist::FIELD_SLUG] as $column => $field) {
            if ($values[$column] === null) {
                continue;
            }

            if (($problem = SeoContentRules::identityProblem($field, $values[$column])) !== null) {
                throw SeoProposalRefused::validationFailed($column, $problem);
            }

            [$min, $max] = SeoContentRules::lengthRange($field);

            if (mb_strlen($values[$column]) < $min || mb_strlen($values[$column]) > $max) {
                throw SeoProposalRefused::lengthOutOfRange($column, mb_strlen($values[$column]), $min, $max);
            }
        }

        foreach ([ProductCollection::COLUMN_NAME_FA, ProductCollection::COLUMN_DESCRIPTION] as $column) {
            if (($word = SeoContentRules::claimWordIn($values[$column])) !== null) {
                throw SeoProposalRefused::ymylClaim($column, $word);
            }
        }

        foreach ([ProductCollection::COLUMN_NAME_FA, ProductCollection::COLUMN_SLUG] as $column) {
            $this->assertUnique($column, (string) $values[$column], $seen[$column] ?? []);
            $seen[$column][] = (string) $values[$column];
        }

        $validator = Validator::make($values, StoreCollectionRequest::baseRules());

        if ($validator->fails()) {
            $column = (string) array_key_first($validator->errors()->messages());

            throw SeoProposalRefused::validationFailed($column, (string) $validator->errors()->first($column));
        }

        return [
            CollectionProposal::COLUMN_ACTION => CollectionProposalAction::Create,
            CollectionProposal::COLUMN_NAME_FA => $values[ProductCollection::COLUMN_NAME_FA],
            CollectionProposal::COLUMN_NAME_EN => $values[ProductCollection::COLUMN_NAME_EN],
            CollectionProposal::COLUMN_SLUG => $values[ProductCollection::COLUMN_SLUG],
            CollectionProposal::COLUMN_DESCRIPTION => $values[ProductCollection::COLUMN_DESCRIPTION],
            CollectionProposal::COLUMN_IS_ACTIVE => $item['is_active'],
        ];
    }

    /**
     * @param  list<int>  $productIds
     * @return array<string, mixed>
     *
     * @throws SeoProposalRefused
     */
    private function addition(int $collectionId, array $productIds): array
    {
        $collection = ProductCollection::query()->find($collectionId);

        if ($collection === null) {
            throw SeoProposalRefused::notFound('collection', $collectionId);
        }

        $present = $collection->products()->whereKey($productIds)->pluck('products.id')->map(intval(...))->values()->all();

        if ($present !== []) {
            throw SeoProposalRefused::alreadyInCollection($collectionId, array_values($present));
        }

        return [
            CollectionProposal::COLUMN_ACTION => CollectionProposalAction::AddProducts,
            CollectionProposal::COLUMN_COLLECTION_ID => $collectionId,
        ];
    }

    /**
     * @param  list<int>  $productIds
     *
     * @throws SeoProposalRefused
     */
    private function assertSellable(array $productIds): void
    {
        if ($productIds === [] || count($productIds) > self::MAX_PRODUCTS) {
            throw SeoProposalRefused::validationFailed('product_ids', 'give 1–'.self::MAX_PRODUCTS.' products.');
        }

        $sellable = Product::query()->sellable()->whereKey($productIds)->pluck('id')->map(intval(...))->all();
        $missing = array_values(array_diff($productIds, $sellable));

        if ($missing !== []) {
            throw SeoProposalRefused::productsNotSellable($missing);
        }
    }

    /**
     * A collection's Persian name and slug are its own: not used by a live or deleted collection, a pending proposal,
     * or another item of this call.
     *
     * @param  list<string>  $seenInCall
     *
     * @throws SeoProposalRefused
     */
    private function assertUnique(string $column, string $value, array $seenInCall): void
    {
        if (in_array($value, $seenInCall, true)) {
            throw SeoProposalRefused::duplicateValue($column, 'another item of this call');
        }

        $live = ProductCollection::query()->withTrashed()->where($column, $value)->value(ProductCollection::COLUMN_ID);

        if ($live !== null) {
            throw SeoProposalRefused::duplicateValue($column, "collection #{$live}");
        }

        $proposed = CollectionProposal::query()
            ->where(CollectionProposal::COLUMN_STATUS, SeoProposalStatus::Pending)
            ->where($column, $value)
            ->value(CollectionProposal::COLUMN_ID);

        if ($proposed !== null) {
            throw SeoProposalRefused::duplicateValue($column, "pending collection proposal #{$proposed}");
        }
    }
}
