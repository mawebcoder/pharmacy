<?php

declare(strict_types=1);

namespace App\Modules\Seo\Exceptions;

use App\Modules\Seo\Enums\SeoEntityType;
use App\Modules\Seo\Support\SeoFieldAllowlist;
use RuntimeException;

/**
 * Why an SEO proposal cannot be staged, approved or rejected (hutana-seo-mcp): a stable code for the agent (see the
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
        return new self('entity_not_allowed', "«{$type}» SEO fields cannot be changed. Writable types: product, category, subcategory, brand, page.");
    }

    public static function fieldNotAllowed(string $field, ?SeoEntityType $type = null): self
    {
        $hint = $field === 'meta_description' ? ' Use seo_description.' : '';
        $allowed = $type === null ? 'seo_title, seo_description' : implode(', ', SeoFieldAllowlist::fieldsFor($type));

        return new self('field_not_allowed', "Field «{$field}» is not allowed. Writable fields here: {$allowed}.{$hint}");
    }

    public static function linkInvalid(string $href, string $why): self
    {
        return new self('link_invalid', "Link «{$href}» {$why}. Internal links must be site paths like /categories/x to pages that open and are indexable.");
    }

    public static function unverifiedFact(string $field, string $number): self
    {
        return new self('unverified_fact', "{$field} states «{$number}», which is not in the record's own text; use only facts from seo_get_entity_snapshot.");
    }

    public static function duplicateContent(string $field, string $where, int $percent): self
    {
        return new self('duplicate_content', "{$field} is {$percent}% the same as {$where}; write text for this record.");
    }

    public static function stale(string $message): self
    {
        return new self('stale', $message);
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

    public static function reviewNoteRequired(): self
    {
        return new self('review_note_required', 'این پیشنهاد به محتوای سلامت مربوط است؛ برای تأیید، یادداشت بازبین (داروساز) لازم است.');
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
        return new self('product_not_sellable', 'Products '.implode(', ', $productIds).' do not exist or are not for sale; collections and tags list only products shoppers can buy (catalog_list_products with sellable_only).');
    }

    /**
     * @param  list<int>  $productIds
     */
    public static function alreadyInCollection(int $collectionId, array $productIds): self
    {
        return new self('already_in_collection', 'Products '.implode(', ', $productIds)." are already in collection #{$collectionId}; leave them out.");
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
