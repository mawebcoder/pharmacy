<?php

declare(strict_types=1);

namespace App\Modules\Seo\Exceptions;

use RuntimeException;

/**
 * Why a tag or synonym proposal cannot be staged, approved or rejected, or a read tool cannot answer (hutana-seo-mcp): a stable code for the agent (see the
 * skill's references/tools.md) and a message in the admin's words.
 */
final class SeoProposalRefused extends RuntimeException
{
    public function __construct(public readonly string $reason, string $message)
    {
        parent::__construct($message);
    }

    public static function entityNotAllowed(string $type): self
    {
        return new self('entity_not_allowed', "«{$type}» is not a page type. Types: product, category, subcategory, brand, collection, page.");
    }

    public static function notFound(string $type, int|string $id): self
    {
        return new self('not_found', "No {$type} with id «{$id}» (or it is deleted).");
    }

    public static function validationFailed(string $field, string $message): self
    {
        return new self('validation_failed', "{$field}: {$message}");
    }

    public static function lengthOutOfRange(string $field, int $length, int $min, int $max): self
    {
        return new self('length_out_of_range', "{$field} has {$length} characters; it must have {$min}–{$max}.");
    }

    public static function duplicateValue(string $field, string $where): self
    {
        return new self('duplicate_value', "{$field} repeats {$where}; every record needs its own.");
    }

    public static function ymylClaim(string $field, string $word): self
    {
        return new self('ymyl_claim', "{$field} contains the health-claim word «{$word}»; use cosmetic or usage wording.");
    }

    public static function pendingExists(string $field, int $proposalId): self
    {
        return new self('pending_exists', "{$field} already has pending proposal #{$proposalId}; it must be approved or rejected first.");
    }

    public static function noChange(string $field): self
    {
        return new self('no_change', "{$field} already has this value.");
    }

    public static function batchTooLarge(int $max): self
    {
        return new self('batch_too_large', "At most {$max} items per call.");
    }

    public static function notPending(): self
    {
        return new self('not_pending', 'این پیشنهاد دیگر در انتظار بررسی نیست.');
    }

    public static function rejectNoteRequired(): self
    {
        return new self('review_note_required', 'برای رد پیشنهاد، دلیل را بنویسید.');
    }

    public static function notAuthorized(): self
    {
        return new self('not_authorized', 'اجازه تأیید پیشنهادهای سئو را ندارید.');
    }

    /**
     * @param  list<int>  $productIds
     */
    public static function productsNotSellable(array $productIds): self
    {
        return new self('product_not_sellable', 'Products '.implode(', ', $productIds).' do not exist or are not for sale; tags list only products shoppers can buy (catalog_list_products with sellable_only).');
    }

    /**
     * @param  list<int>  $productIds
     */
    public static function alreadyTagged(int $tagId, array $productIds): self
    {
        return new self('already_tagged', 'Products '.implode(', ', $productIds)." already carry tag #{$tagId}; leave them out.");
    }

    /**
     * @param  list<string>  $phrases
     */
    public static function alreadyEqual(array $phrases, string $normalized): self
    {
        return new self('already_equal', '«'.implode('» and «', $phrases)."» are the same to the search after normalization («{$normalized}»); keep one, no synonym is needed.");
    }
}
