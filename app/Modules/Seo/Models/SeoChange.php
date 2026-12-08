<?php

declare(strict_types=1);

namespace App\Modules\Seo\Models;

use App\Modules\Seo\Enums\SeoEntityType;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * One SEO field change made live from an approved proposal (hutana-seo-mcp phase 1), kept as history: SEO work is
 * read-only since 2026-12-08, so no new rows are written. Append-only: a row can never be updated or deleted. Tag and
 * synonym proposals applied in chat use VIA_CHAT as their review note.
 */
final class SeoChange extends Model
{
    public const ?string UPDATED_AT = null;

    public const string COLUMN_ID = 'id';

    public const string COLUMN_SEO_PROPOSAL_ID = 'seo_proposal_id';

    public const string COLUMN_ENTITY_TYPE = 'entity_type';

    public const string COLUMN_ENTITY_ID = 'entity_id';

    public const string COLUMN_FIELD = 'field';

    public const string COLUMN_URL = 'url';

    public const string COLUMN_BEFORE = 'before';

    public const string COLUMN_AFTER = 'after';

    public const string COLUMN_PROPOSED_BY = 'proposed_by';

    public const string COLUMN_APPROVED_BY = 'approved_by';

    public const string COLUMN_APPROVED_VIA = 'approved_via';

    /** An admin approved it in «پیشنهادهای سئو». */
    public const string VIA_ADMIN = 'admin';

    /** The user said yes in chat and allowed the apply call. */
    public const string VIA_CHAT = 'user-confirmed-in-chat';

    protected $table = 'seo_change_log';

    protected $guarded = [self::COLUMN_ID];

    public function getSeoProposalId(): int
    {
        return (int) $this->getAttribute(self::COLUMN_SEO_PROPOSAL_ID);
    }

    public function getField(): string
    {
        return (string) $this->getAttribute(self::COLUMN_FIELD);
    }

    public function getBefore(): ?string
    {
        return $this->getAttribute(self::COLUMN_BEFORE);
    }

    public function getAfter(): ?string
    {
        return $this->getAttribute(self::COLUMN_AFTER);
    }

    public function getApprovedBy(): ?int
    {
        return $this->getAttribute(self::COLUMN_APPROVED_BY);
    }

    public function getApprovedVia(): string
    {
        return (string) $this->getAttribute(self::COLUMN_APPROVED_VIA);
    }

    public function getEntityType(): SeoEntityType
    {
        return $this->getAttribute(self::COLUMN_ENTITY_TYPE);
    }

    public function getEntityId(): int
    {
        return (int) $this->getAttribute(self::COLUMN_ENTITY_ID);
    }

    public function getId(): int
    {
        return (int) $this->getAttribute(self::COLUMN_ID);
    }

    protected static function booted(): void
    {
        self::updating(fn (): never => throw new LogicException('The SEO change log is append-only.'));
        self::deleting(fn (): never => throw new LogicException('The SEO change log is append-only.'));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            self::COLUMN_ENTITY_TYPE => SeoEntityType::class,
            self::COLUMN_ENTITY_ID => 'integer',
            self::COLUMN_APPROVED_BY => 'integer',
        ];
    }
}
