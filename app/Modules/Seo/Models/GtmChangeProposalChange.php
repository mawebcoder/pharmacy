<?php

declare(strict_types=1);

namespace App\Modules\Seo\Models;

use App\Modules\Identity\Models\AdminUser;
use App\Modules\Seo\Enums\MarketingSuggestionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * One status change of a Google Tag Manager change proposal, by the agent after the user's yes in chat or by an admin in the
 * panel. The audit log (table gtm_change_proposal_events): rows are written once and never updated or deleted.
 */
final class GtmChangeProposalChange extends Model
{
    protected $table = 'gtm_change_proposal_events';

    public const string COLUMN_ID = 'id';

    public const string COLUMN_GTM_CHANGE_PROPOSAL_ID = 'gtm_change_proposal_id';

    public const string COLUMN_FROM_STATUS = 'from_status';

    public const string COLUMN_TO_STATUS = 'to_status';

    public const string COLUMN_ACTOR = 'actor';

    public const string COLUMN_ADMIN_USER_ID = 'admin_user_id';

    public const string COLUMN_USER_CONFIRMED = 'user_confirmed';

    public const string COLUMN_NOTE = 'note';

    public const string COLUMN_CREATED_AT = 'created_at';

    public const null UPDATED_AT = null;

    protected $guarded = [self::COLUMN_ID];

    protected static function booted(): void
    {
        self::updating(fn (): never => throw new LogicException('GTM change proposal changes are never changed.'));
        self::deleting(fn (): never => throw new LogicException('GTM change proposal changes are never deleted.'));
    }

    public function getId(): int
    {
        return (int) $this->getAttribute(self::COLUMN_ID);
    }

    public function getGtmChangeProposalId(): int
    {
        return (int) $this->getAttribute(self::COLUMN_GTM_CHANGE_PROPOSAL_ID);
    }

    public function getFromStatus(): MarketingSuggestionStatus
    {
        return $this->getAttribute(self::COLUMN_FROM_STATUS);
    }

    public function getToStatus(): MarketingSuggestionStatus
    {
        return $this->getAttribute(self::COLUMN_TO_STATUS);
    }

    public function getActor(): string
    {
        return (string) $this->getAttribute(self::COLUMN_ACTOR);
    }

    public function getAdminUserId(): ?int
    {
        $value = $this->getAttribute(self::COLUMN_ADMIN_USER_ID);

        return $value === null ? null : (int) $value;
    }

    public function getUserConfirmed(): bool
    {
        return (bool) $this->getAttribute(self::COLUMN_USER_CONFIRMED);
    }

    public function getNote(): string
    {
        return (string) $this->getAttribute(self::COLUMN_NOTE);
    }

    public function getCreatedAt(): ?Carbon
    {
        return $this->getAttribute(self::COLUMN_CREATED_AT);
    }

    /**
     * @return BelongsTo<AdminUser, $this>
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, self::COLUMN_ADMIN_USER_ID);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            self::COLUMN_GTM_CHANGE_PROPOSAL_ID => 'integer',
            self::COLUMN_FROM_STATUS => MarketingSuggestionStatus::class,
            self::COLUMN_TO_STATUS => MarketingSuggestionStatus::class,
            self::COLUMN_ADMIN_USER_ID => 'integer',
            self::COLUMN_USER_CONFIRMED => 'boolean',
            self::COLUMN_CREATED_AT => 'datetime',
        ];
    }
}
