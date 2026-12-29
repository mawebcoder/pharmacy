<?php

declare(strict_types=1);

namespace App\Modules\Seo\Models;

use App\Modules\Catalog\Enums\TagType;
use App\Modules\Catalog\Models\Tag;
use App\Modules\Seo\Database\Factories\TagProposalFactory;
use App\Modules\Seo\Enums\StagedChangeKind;
use App\Modules\Seo\Enums\TagProposalAction;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A tag proposed by the SEO MCP agent (hutana-seo-mcp): a new tag (name, English name, slug, type, whether it is
 * featured, optionally its products) or products to attach to an existing one. It changes the site when the user
 * confirms it in chat (catalog_apply_tag_proposals) or an admin approves it in «پیشنهادها» (both run
 * ApplyTagProposal); an admin can also reject it. Once a new tag is created, tag_id points to it.
 * A row of marketing_suggestions since the merge (owner, 2026-12-29), shown on «پیشنهادها»; the tag is in the
 * change column.
 */
final class TagProposal extends StagedChange
{
    /** @use HasFactory<TagProposalFactory> */
    use HasFactory;

    public const string COLUMN_ACTION = 'change->action';

    public const string COLUMN_TAG_ID = 'change->tag_id';

    public const string COLUMN_NAME_FA = 'change->name_fa';

    public const string COLUMN_NAME_EN = 'change->name_en';

    public const string COLUMN_SLUG = 'change->slug';

    public const string COLUMN_TYPE = 'change->type';

    public const string COLUMN_IS_FEATURED = 'change->is_featured';

    public const string COLUMN_PRODUCT_IDS = 'change->product_ids';

    public function getAction(): TagProposalAction
    {
        return $this->getAttribute(self::COLUMN_ACTION);
    }

    public function getTagId(): ?int
    {
        $value = $this->getAttribute(self::COLUMN_TAG_ID);

        return $value === null ? null : (int) $value;
    }

    public function setTagId(?int $tagId): static
    {
        return $this->setAttribute(self::COLUMN_TAG_ID, $tagId);
    }

    public function getNameFa(): ?string
    {
        return $this->getAttribute(self::COLUMN_NAME_FA);
    }

    public function getNameEn(): ?string
    {
        return $this->getAttribute(self::COLUMN_NAME_EN);
    }

    public function getSlug(): ?string
    {
        return $this->getAttribute(self::COLUMN_SLUG);
    }

    public function getType(): ?TagType
    {
        return $this->getAttribute(self::COLUMN_TYPE);
    }

    public function getIsFeatured(): ?bool
    {
        $value = $this->getAttribute(self::COLUMN_IS_FEATURED);

        return $value === null ? null : (bool) $value;
    }

    /**
     * @return list<int>
     */
    public function getProductIds(): array
    {
        return array_values(array_map(intval(...), $this->getAttribute(self::COLUMN_PRODUCT_IDS) ?? []));
    }

    /**
     * @return BelongsTo<Tag, $this>
     */
    public function tag(): BelongsTo
    {
        return $this->belongsTo(Tag::class, self::COLUMN_TAG_ID);
    }

    public function getTag(): ?Tag
    {
        return $this->tag()->withTrashed()->first();
    }

    public static function kind(): StagedChangeKind
    {
        return StagedChangeKind::Tag;
    }

    protected function changeTitle(): string
    {
        return $this->getAction()->label().': '.($this->getNameFa() ?? '#'.$this->getTagId());
    }

    protected function changeSummary(): string
    {
        return trim(($this->getNameFa() ?? '').' '.($this->getSlug() === null ? '' : '('.$this->getSlug().')')).' — '.count($this->getProductIds()).' محصول';
    }

    protected function targetPath(): ?string
    {
        return $this->getSlug() === null ? null : '/t/'.$this->getSlug();
    }

    /**
     * @return array<string, string>
     */
    protected function changeCasts(): array
    {
        return [
            self::COLUMN_ACTION => TagProposalAction::class,
            self::COLUMN_TAG_ID => 'integer',
            self::COLUMN_TYPE => TagType::class,
            self::COLUMN_IS_FEATURED => 'boolean',
            self::COLUMN_PRODUCT_IDS => 'array',
        ];
    }
}
