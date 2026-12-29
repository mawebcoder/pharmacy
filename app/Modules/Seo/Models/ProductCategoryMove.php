<?php

declare(strict_types=1);

namespace App\Modules\Seo\Models;

use App\Modules\Catalog\Models\Subcategory;
use App\Modules\Seo\Database\Factories\ProductCategoryMoveFactory;
use App\Modules\Seo\Enums\StagedChangeKind;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Products the SEO MCP agent proposes to move to another main subcategory (owner, 2026-12-12; skill
 * hutana-seo-optimize), often for a marketing suggestion. It changes the site when the user confirms it in chat
 * (catalog_apply_category_moves) or an admin approves it in «پیشنهادها» (both run ApplyProductCategoryMove);
 * an admin can also reject it. before_subcategory_ids keeps each product's main subcategory when it was staged.
 * A row of marketing_suggestions since the merge (owner, 2026-12-29), shown on «پیشنهادها»; the move is in the
 * change column.
 */
final class ProductCategoryMove extends StagedChange
{
    /** @use HasFactory<ProductCategoryMoveFactory> */
    use HasFactory;

    public const string COLUMN_TO_SUBCATEGORY_ID = 'change->to_subcategory_id';

    public const string COLUMN_PRODUCT_IDS = 'change->product_ids';

    public const string COLUMN_BEFORE_SUBCATEGORY_IDS = 'change->before_subcategory_ids';

    public const string COLUMN_MARKETING_SUGGESTION_ID = 'change->marketing_suggestion_id';

    public function getToSubcategoryId(): int
    {
        return (int) $this->getAttribute(self::COLUMN_TO_SUBCATEGORY_ID);
    }

    /**
     * @return list<int>
     */
    public function getProductIds(): array
    {
        return array_values(array_map(intval(...), $this->getAttribute(self::COLUMN_PRODUCT_IDS) ?? []));
    }

    /**
     * Each product's main subcategory when the move was staged, keyed by product id (null: it had none).
     *
     * @return array<int, int|null>
     */
    public function getBeforeSubcategoryIds(): array
    {
        $before = [];

        foreach ($this->getAttribute(self::COLUMN_BEFORE_SUBCATEGORY_IDS) ?? [] as $productId => $subcategoryId) {
            $before[(int) $productId] = $subcategoryId === null ? null : (int) $subcategoryId;
        }

        return $before;
    }

    public function getMarketingSuggestionId(): ?int
    {
        $value = $this->getAttribute(self::COLUMN_MARKETING_SUGGESTION_ID);

        return $value === null ? null : (int) $value;
    }

    /**
     * @return BelongsTo<Subcategory, $this>
     */
    public function toSubcategory(): BelongsTo
    {
        return $this->belongsTo(Subcategory::class, self::COLUMN_TO_SUBCATEGORY_ID)->withTrashed();
    }

    public function getToSubcategory(): ?Subcategory
    {
        return $this->getRelationValue('toSubcategory');
    }

    public static function kind(): StagedChangeKind
    {
        return StagedChangeKind::CategoryMove;
    }

    protected function changeTitle(): string
    {
        return 'جابه‌جایی '.count($this->getProductIds()).' محصول به زیردستهٔ #'.$this->getToSubcategoryId();
    }

    protected function changeSummary(): string
    {
        return 'محصولات '.implode('، ', array_map(fn (int $id): string => '#'.$id, $this->getProductIds())).' → زیردستهٔ #'.$this->getToSubcategoryId();
    }

    /**
     * @return array<string, string>
     */
    protected function changeCasts(): array
    {
        return [
            self::COLUMN_TO_SUBCATEGORY_ID => 'integer',
            self::COLUMN_PRODUCT_IDS => 'array',
            self::COLUMN_BEFORE_SUBCATEGORY_IDS => 'array',
            self::COLUMN_MARKETING_SUGGESTION_ID => 'integer',
        ];
    }
}
