<?php

declare(strict_types=1);

namespace App\Modules\Seo\Exceptions;

use RuntimeException;

/**
 * Why a marketing analysis, suggestion or analytics event proposal cannot be saved or change status
 * (hutana-marketing-analysis, hutana-analytics-events): a stable code, a message, and a hint the agent can act on.
 */
final class MarketingRecordRefused extends RuntimeException
{
    public function __construct(public readonly string $reason, string $message, public readonly string $hint)
    {
        parent::__construct($message);
    }

    public static function notFound(string $what, int|string $id): self
    {
        return new self('not_found', "No {$what} with id {$id}.", 'List them first (marketing_list_analyses or marketing_list_suggestions) and use an id from the answer.');
    }

    public static function keyReused(string $key): self
    {
        return new self('duplicate_key_mismatch', "The idempotency_key «{$key}» was already used with different content.", 'Resending the same content returns the saved record; for new content use a new idempotency_key.');
    }

    public static function unknownFindingRef(string $ref): self
    {
        return new self('unknown_finding_ref', "The analysis has no finding with id «{$ref}».", 'Use finding ids from marketing_get_analysis, or leave finding_refs out.');
    }

    public static function duplicateFindingId(string $id): self
    {
        return new self('duplicate_finding_id', "Two findings share the id «{$id}».", 'Give every finding in the analysis its own id, for example search-1, search-2.');
    }

    public static function snapshotNotReady(int $id): self
    {
        return new self('not_found', "No ready Search Console snapshot with id {$id}.", 'Use search_console_snapshot_id from marketing_get_context, or leave it out.');
    }

    public static function personalData(string $field): self
    {
        return new self('personal_data', "{$field} looks like it holds an email address or a phone number.", 'Remove personal data; report counts and aggregates only.');
    }

    public static function batchTooLarge(int $count, int $max): self
    {
        return new self('batch_too_large', "{$count} items; at most {$max} per call.", "Split them into calls of {$max} or fewer.");
    }

    public static function invalidTransition(int $id, string $from, string $to, string $what = 'Suggestion'): self
    {
        return new self('invalid_transition', "{$what} {$id} is {$from} and cannot become {$to}.", 'Allowed: proposed → approved or dismissed; approved → applied or dismissed. Nothing was changed.');
    }

    public static function stagedChange(int $id): self
    {
        return new self('staged_change', "Suggestion #{$id} is a staged change; it moves only by being applied or rejected.", 'Apply it with its own apply tool after the user\'s yes (seo_apply_proposals, search_apply_synonym_proposals, catalog_apply_tag_proposals, catalog_apply_category_moves), or an admin uses «اعمال» or «رد» on «پیشنهادها». Nothing was changed.');
    }

    public static function confirmationRequired(string $to): self
    {
        return new self('confirmation_required', "Setting {$to} needs user_confirmed: true.", 'Show the user the suggestions and ask; send user_confirmed: true only after their yes in chat. Nothing was changed.');
    }

    public static function adminInactive(int $id): self
    {
        return new self('admin_inactive', "Admin {$id} is not active.", 'Pick an active admin from marketing_list_admins.');
    }

    public static function notYourSuggestion(int $id, string $fixer, string $skill): self
    {
        return new self('wrong_fixer', "Suggestion {$id} is for {$fixer}, not {$skill}.", "Tell the user to give it to {$fixer}, or ask them whether to reassign it (marketing_assign_suggestions with fixer).");
    }

    public static function notAuthorized(string $permission = 'Approve:MarketingSuggestion'): self
    {
        return new self('not_authorized', "This admin may not review these proposals ({$permission}).", 'Ask a super admin.');
    }

    /**
     * @param  list<string>  $events
     */
    public static function eventsAlreadyProposed(array $events): self
    {
        return new self('already_proposed', 'Already proposed, approved or live: '.implode(', ', $events).'.', 'Leave these events out (analytics_list_event_proposals shows them), or dismiss the old proposal first.');
    }

    public static function invalidDataset(string $key, string $problem): self
    {
        return new self('invalid_dataset', "Dataset «{$key}»: {$problem}.", 'Charts (bar, line, pie) need a text or date first column and number columns after it; stat rows need label and value columns; row keys must be column keys.');
    }

    public static function gtmChangeRefused(string $why): self
    {
        return new self('gtm_change_refused', $why, 'Fix the change and stage the set again with a new idempotency_key; nothing was staged.');
    }
}
