<?php

declare(strict_types=1);

namespace App\Modules\Seo\Models;

use App\Modules\Seo\Database\Factories\SeoProposalFactory;
use App\Modules\Seo\Enums\SeoEntityType;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Enums\StagedChangeKind;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * One SEO field change proposed by the SEO MCP agent (hutana-seo-mcp phase 1): the record, the field, its value when
 * proposed and the new value. A row of marketing_suggestions since the merge (owner, 2026-12-29): the value before and
 * after sit in before_text and after_text, the record in the change column, and it shows on «پیشنهادها». It goes live
 * when the user confirms it in chat (seo_apply_proposals) or an admin approves it there (both run ApplySeoProposal); an
 * admin can also reject it (RejectSeoProposal).
 */
final class SeoProposal extends StagedChange
{
    /** @use HasFactory<SeoProposalFactory> */
    use HasFactory;

    public const string COLUMN_ENTITY_TYPE = 'change->entity_type';

    public const string COLUMN_ENTITY_ID = 'change->entity_id';

    public const string COLUMN_URL = 'change->url';

    public const string COLUMN_FIELD = 'change->field';

    public const string COLUMN_BEFORE = 'before_text';

    public const string COLUMN_AFTER = 'after_text';

    /** Supplement, medicine, medical-device or health wording: approving needs a reviewer note. */
    public const string FLAG_YMYL_REVIEW = 'ymyl_review';

    /** The value uses a health-claim word (SeoContentRules::claimWordIn): staged, but shown as a warning. */
    public const string FLAG_CLAIM_WORD = 'claim_word';

    public function getEntityType(): SeoEntityType
    {
        return $this->getAttribute(self::COLUMN_ENTITY_TYPE);
    }

    public function getEntityId(): int
    {
        return (int) $this->getAttribute(self::COLUMN_ENTITY_ID);
    }

    public function getUrl(): string
    {
        return (string) $this->getAttribute(self::COLUMN_URL);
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

    /**
     * @return list<string>
     */
    public function getFlags(): array
    {
        return array_values($this->getAttribute(self::COLUMN_FLAGS) ?? []);
    }

    public function needsYmylReview(): bool
    {
        return in_array(self::FLAG_YMYL_REVIEW, $this->getFlags(), true);
    }

    /**
     * The other pending proposals for the same record and field. Staging no longer refuses a field that already has
     * one (owner, 2026-12-29): both wait side by side, and applying one marks the others stale.
     *
     * @return list<int>
     */
    public function otherPendingIds(): array
    {
        return array_values(self::query()
            ->where(self::COLUMN_ENTITY_TYPE, $this->getEntityType())
            ->where(self::COLUMN_ENTITY_ID, $this->getEntityId())
            ->where(self::COLUMN_FIELD, $this->getField())
            ->where(self::COLUMN_STATUS, SeoProposalStatus::Pending)
            ->whereKeyNot($this->getId())
            ->orderBy(self::COLUMN_ID)
            ->pluck(self::COLUMN_ID)
            ->map(fn (mixed $id): int => (int) $id)
            ->all());
    }

    /**
     * A warning for the agent to show the user when this field has other pending proposals, or null.
     */
    public function pendingWarning(): ?string
    {
        $others = $this->otherPendingIds();

        if ($others === []) {
            return null;
        }

        $ids = implode(', ', array_map(fn (int $id): string => "#{$id}", $others));

        return "{$this->getField()} also has pending proposal {$ids}; show the user both, apply only the one they choose (the others then turn stale), or reject the others in «پیشنهادها».";
    }

    public static function kind(): StagedChangeKind
    {
        return StagedChangeKind::SeoField;
    }

    protected function changeTitle(): string
    {
        return $this->getField().' — '.$this->getEntityType()->label().' #'.$this->getEntityId();
    }

    protected function targetPath(): ?string
    {
        return rawurldecode((string) parse_url($this->getUrl(), PHP_URL_PATH)) ?: null;
    }

    /**
     * @return array<string, string>
     */
    protected function changeCasts(): array
    {
        return [
            self::COLUMN_ENTITY_TYPE => SeoEntityType::class,
            self::COLUMN_ENTITY_ID => 'integer',
        ];
    }
}
