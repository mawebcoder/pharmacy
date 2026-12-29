<?php

declare(strict_types=1);

namespace App\Modules\Seo\Enums;

use App\Modules\Seo\Actions\ApplyProductCategoryMove;
use App\Modules\Seo\Actions\ApplySeoProposal;
use App\Modules\Seo\Actions\ApplySynonymProposal;
use App\Modules\Seo\Actions\ApplyTagProposal;
use App\Modules\Seo\Actions\RejectProductCategoryMove;
use App\Modules\Seo\Actions\RejectSeoProposal;
use App\Modules\Seo\Actions\RejectSynonymProposal;
use App\Modules\Seo\Actions\RejectTagProposal;
use App\Modules\Seo\Models\ProductCategoryMove;
use App\Modules\Seo\Models\SeoProposal;
use App\Modules\Seo\Models\StagedChange;
use App\Modules\Seo\Models\SynonymProposal;
use App\Modules\Seo\Models\TagProposal;
use App\Modules\Shared\Contracts\HasLabel;
use App\Modules\Shared\Enums\LabelledEnum;

/**
 * What a row of «پیشنهادها» changes when it is applied (owner, 2026-12-29): an SEO field, a search synonym group, a
 * tag or a product category move. A row without a kind is a marketing idea that changes nothing by itself. Each kind
 * keeps its own model over marketing_suggestions, its apply and reject actions and its admin permission.
 */
enum StagedChangeKind: string implements HasLabel
{
    use LabelledEnum;

    case SeoField = 'seo_field';
    case Synonym = 'synonym';
    case Tag = 'tag';
    case CategoryMove = 'category_move';

    public function label(): string
    {
        return match ($this) {
            self::SeoField => 'تغییر سئو',
            self::Synonym => 'مترادف جستجو',
            self::Tag => 'برچسب',
            self::CategoryMove => 'جابه‌جایی محصول',
        };
    }

    /**
     * @return class-string<StagedChange>
     */
    public function modelClass(): string
    {
        return match ($this) {
            self::SeoField => SeoProposal::class,
            self::Synonym => SynonymProposal::class,
            self::Tag => TagProposal::class,
            self::CategoryMove => ProductCategoryMove::class,
        };
    }

    /**
     * The action that applies a row of this kind: invoked with the row, the approving admin and an optional note.
     *
     * @return class-string
     */
    public function applyAction(): string
    {
        return match ($this) {
            self::SeoField => ApplySeoProposal::class,
            self::Synonym => ApplySynonymProposal::class,
            self::Tag => ApplyTagProposal::class,
            self::CategoryMove => ApplyProductCategoryMove::class,
        };
    }

    /**
     * @return class-string
     */
    public function rejectAction(): string
    {
        return match ($this) {
            self::SeoField => RejectSeoProposal::class,
            self::Synonym => RejectSynonymProposal::class,
            self::Tag => RejectTagProposal::class,
            self::CategoryMove => RejectProductCategoryMove::class,
        };
    }

    /**
     * The admin permission that applies or rejects a row of this kind (the same as before the merge).
     */
    public function permission(): string
    {
        return match ($this) {
            self::SeoField => 'Approve:SeoProposal',
            self::Synonym => 'Approve:SynonymProposal',
            self::Tag => 'Approve:TagProposal',
            self::CategoryMove => 'Approve:ProductCategoryMove',
        };
    }

    public function area(): MarketingArea
    {
        return match ($this) {
            self::SeoField, self::Synonym => MarketingArea::Search,
            self::Tag, self::CategoryMove => MarketingArea::Catalog,
        };
    }

    public function fixer(): MarketingSuggestionFixer
    {
        return match ($this) {
            self::SeoField => MarketingSuggestionFixer::SeoOptimize,
            self::Synonym => MarketingSuggestionFixer::SearchSynonyms,
            self::Tag => MarketingSuggestionFixer::Tags,
            self::CategoryMove => MarketingSuggestionFixer::Categories,
        };
    }
}
