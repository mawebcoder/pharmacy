<?php

declare(strict_types=1);

namespace App\Modules\Seo\Actions;

use App\Modules\Catalog\Enums\TagType;
use App\Modules\Catalog\Http\Requests\StoreTagRequest;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\Tag;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Enums\TagProposalAction;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Models\TagProposal;
use App\Modules\Seo\Support\SeoContentRules;
use App\Modules\Seo\Support\SeoFieldAllowlist;
use App\Modules\Shared\Support\PersianNormalizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Stores tags proposed by the agent as pending proposals (hutana-seo-mcp, catalog_stage_tag_proposals): a new tag,
 * optionally with its products, or products to attach to an existing one. Nothing on the site changes until the user
 * confirms in chat (catalog_apply_tag_proposals) or an admin approves. Names and slugs follow the same rules as the
 * SEO identity fields (Persian name, Latin English name, lowercase slug, unique, no health claims), the admin form's
 * rules apply, and every product must be for sale. All or nothing: if one item breaks a rule, nothing of the call is
 * stored.
 */
final readonly class StageTagProposals
{
    public const int MAX_ITEMS = 20;

    public const int MAX_PRODUCTS = 100;

    /**
     * @param  list<array{action: string, tag_id?: int|null, name_fa?: string|null, name_en?: string|null, slug?: string|null, type?: string|null, is_featured?: bool|null, product_ids?: list<int>|null, rationale: string}>  $items
     * @return list<TagProposal>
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
            $isNew = TagProposalAction::from($item['action']) === TagProposalAction::Create;
            $productIds = array_values(array_unique(array_map(intval(...), $item['product_ids'] ?? [])));
            $this->assertSellable($productIds, required: ! $isNew);
            $row = [
                TagProposal::COLUMN_PRODUCT_IDS => $productIds,
                TagProposal::COLUMN_RATIONALE => trim($item['rationale']),
                TagProposal::COLUMN_STATUS => SeoProposalStatus::Pending,
                TagProposal::COLUMN_PROPOSED_BY => $proposedBy,
            ];

            $rows[] = $isNew
                ? $row + $this->newTag($item, $seen)
                : $row + $this->attachment((int) ($item['tag_id'] ?? 0), $productIds);
        }

        return DB::transaction(fn (): array => array_map(fn (array $row): TagProposal => TagProposal::query()->create($row), $rows));
    }

    /**
     * @param  array{name_fa?: string|null, name_en?: string|null, slug?: string|null, type?: string|null, is_featured?: bool|null}  $item
     * @param  array<string, list<string>>  $seen
     * @return array<string, mixed>
     *
     * @throws SeoProposalRefused
     */
    private function newTag(array $item, array &$seen): array
    {
        $text = fn (string $key): ?string => blank($item[$key] ?? null) ? null : trim((string) $item[$key]);
        $values = [
            Tag::COLUMN_NAME_FA => $text('name_fa') === null ? null : PersianNormalizer::letters((string) $text('name_fa')),
            Tag::COLUMN_NAME_EN => $text('name_en'),
            Tag::COLUMN_SLUG => $text('slug'),
            Tag::COLUMN_TYPE => $text('type'),
            Tag::COLUMN_IS_FEATURED => $item['is_featured'] ?? null,
        ];

        foreach ([Tag::COLUMN_NAME_FA, Tag::COLUMN_SLUG, Tag::COLUMN_TYPE] as $required) {
            if ($values[$required] === null) {
                throw SeoProposalRefused::validationFailed($required, 'is required for a new tag.');
            }
        }

        if (! is_bool($values[Tag::COLUMN_IS_FEATURED])) {
            throw SeoProposalRefused::validationFailed('is_featured', 'say whether the tag is featured on the home page; ask the user for each tag.');
        }

        foreach ([Tag::COLUMN_NAME_FA => SeoFieldAllowlist::FIELD_NAME, Tag::COLUMN_NAME_EN => SeoFieldAllowlist::FIELD_NAME_EN, Tag::COLUMN_SLUG => SeoFieldAllowlist::FIELD_SLUG] as $column => $field) {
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

        foreach ([Tag::COLUMN_NAME_FA, Tag::COLUMN_NAME_EN] as $column) {
            if (($word = SeoContentRules::claimWordIn($values[$column])) !== null) {
                throw SeoProposalRefused::ymylClaim($column, $word);
            }
        }

        foreach ([Tag::COLUMN_NAME_FA, Tag::COLUMN_SLUG] as $column) {
            $this->assertUnique($column, (string) $values[$column], $seen[$column] ?? []);
            $seen[$column][] = (string) $values[$column];
        }

        $validator = Validator::make($values, StoreTagRequest::baseRules());

        if ($validator->fails()) {
            $column = (string) array_key_first($validator->errors()->messages());

            throw SeoProposalRefused::validationFailed($column, (string) $validator->errors()->first($column));
        }

        return [
            TagProposal::COLUMN_ACTION => TagProposalAction::Create,
            TagProposal::COLUMN_NAME_FA => $values[Tag::COLUMN_NAME_FA],
            TagProposal::COLUMN_NAME_EN => $values[Tag::COLUMN_NAME_EN],
            TagProposal::COLUMN_SLUG => $values[Tag::COLUMN_SLUG],
            TagProposal::COLUMN_TYPE => TagType::from((string) $values[Tag::COLUMN_TYPE]),
            TagProposal::COLUMN_IS_FEATURED => $values[Tag::COLUMN_IS_FEATURED],
        ];
    }

    /**
     * @param  list<int>  $productIds
     * @return array<string, mixed>
     *
     * @throws SeoProposalRefused
     */
    private function attachment(int $tagId, array $productIds): array
    {
        $tag = Tag::query()->find($tagId);

        if ($tag === null) {
            throw SeoProposalRefused::notFound('tag', $tagId);
        }

        $present = $tag->products()->whereKey($productIds)->pluck('products.id')->map(intval(...))->values()->all();

        if ($present !== []) {
            throw SeoProposalRefused::alreadyTagged($tagId, array_values($present));
        }

        return [
            TagProposal::COLUMN_ACTION => TagProposalAction::AttachProducts,
            TagProposal::COLUMN_TAG_ID => $tagId,
        ];
    }

    /**
     * A new tag may start empty; attaching needs at least one product.
     *
     * @param  list<int>  $productIds
     *
     * @throws SeoProposalRefused
     */
    private function assertSellable(array $productIds, bool $required): void
    {
        if (($required && $productIds === []) || count($productIds) > self::MAX_PRODUCTS) {
            throw SeoProposalRefused::validationFailed('product_ids', 'give '.($required ? '1' : '0').'–'.self::MAX_PRODUCTS.' products.');
        }

        $sellable = Product::query()->sellable()->whereKey($productIds)->pluck('id')->map(intval(...))->all();
        $missing = array_values(array_diff($productIds, $sellable));

        if ($missing !== []) {
            throw SeoProposalRefused::productsNotSellable($missing);
        }
    }

    /**
     * A tag's Persian name and slug are its own: not used by a live or deleted tag, a pending proposal, or another
     * item of this call.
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

        $live = Tag::query()->withTrashed()->where($column, $value)->value(Tag::COLUMN_ID);

        if ($live !== null) {
            throw SeoProposalRefused::duplicateValue($column, "tag #{$live}");
        }

        $proposed = TagProposal::query()
            ->where(TagProposal::COLUMN_STATUS, SeoProposalStatus::Pending)
            ->where($column === Tag::COLUMN_SLUG ? TagProposal::COLUMN_SLUG : TagProposal::COLUMN_NAME_FA, $value)
            ->value(TagProposal::COLUMN_ID);

        if ($proposed !== null) {
            throw SeoProposalRefused::duplicateValue($column, "pending tag proposal #{$proposed}");
        }
    }
}
