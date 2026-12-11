<?php

declare(strict_types=1);

namespace App\Modules\Seo\Support;

use App\Modules\Catalog\Support\DescriptionHtml;
use App\Modules\Content\Support\PageHtml;
use App\Modules\Media\Models\Media;
use App\Modules\Seo\Enums\SeoEntityType;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Shared\Support\PersianNormalizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;

/**
 * The one place that decides what the SEO MCP agent may change (hutana-seo-mcp): SEO titles and meta descriptions,
 * the descriptions of products, categories, subcategories and brands, static page bodies, the Persian alt text of
 * images, and the names, English names and slugs of products, categories, subcategories and brands (user decision,
 * 2026-12-06; a new slug redirects the old address, RecordSlugRedirects), on existing records only. A collection's SEO
 * title and meta description may change (2026-12-07), never its name, slug or text: the hutana-collections flow owns those. A static page's
 * title may change but not its slug: the seeders recreate the system pages by slug. Staging (StageSeoProposals) and
 * applying (ApplySeoProposal) both go through it, and rich text is cleaned with the same sanitizers the admin forms
 * use. Restored 2026-12-11 (owner): the optimizer stages, the user confirms, then it applies. Tags (SEO fields since
 * 2026-12-10) take their SEO title, meta description and intro only: they are never renamed or re-slugged here.
 */
final class SeoFieldAllowlist
{
    public const string FIELD_TITLE = 'seo_title';

    public const string FIELD_DESCRIPTION = 'seo_description';

    public const string FIELD_SHORT_DESCRIPTION = 'short_description';

    public const string FIELD_CONTENT = 'description';

    public const string FIELD_BODY = 'body';

    public const string FIELD_IMAGE_ALT = 'image_alt';

    public const string FIELD_NAME = 'name_fa';

    public const string FIELD_NAME_EN = 'name_en';

    public const string FIELD_SLUG = 'slug';

    /** A static page's name (its H1). */
    public const string FIELD_PAGE_TITLE = 'title';

    /** What a record is called and where it lives: never cleared, unique per type, checked for length. */
    public const array IDENTITY_FIELDS = [self::FIELD_NAME, self::FIELD_NAME_EN, self::FIELD_SLUG, self::FIELD_PAGE_TITLE];

    /** The SEO title and meta description, writable on every page type. */
    public const array FIELDS = [self::FIELD_TITLE, self::FIELD_DESCRIPTION];

    /** Fields of long text: checked for copied content instead of exact duplicates. */
    public const array CONTENT_FIELDS = [self::FIELD_SHORT_DESCRIPTION, self::FIELD_CONTENT, self::FIELD_BODY];

    /** Rich text that may hold internal links. */
    public const array RICH_FIELDS = [self::FIELD_CONTENT, self::FIELD_BODY];

    /**
     * @return list<string>
     */
    public static function fieldsFor(SeoEntityType $type): array
    {
        return match ($type) {
            SeoEntityType::Product => [...self::FIELDS, self::FIELD_SHORT_DESCRIPTION, self::FIELD_CONTENT, self::FIELD_NAME, self::FIELD_NAME_EN, self::FIELD_SLUG],
            SeoEntityType::Category, SeoEntityType::Subcategory, SeoEntityType::Brand, SeoEntityType::Tag => [...self::FIELDS, self::FIELD_CONTENT, self::FIELD_NAME, self::FIELD_NAME_EN, self::FIELD_SLUG],
            SeoEntityType::Page => [...self::FIELDS, self::FIELD_BODY, self::FIELD_PAGE_TITLE],
            SeoEntityType::Media => [self::FIELD_IMAGE_ALT],
            SeoEntityType::Collection => self::FIELDS,
        };
    }

    /**
     * @throws SeoProposalRefused
     */
    public static function writableType(string $type): SeoEntityType
    {
        $entityType = SeoEntityType::tryFrom($type);

        if ($entityType === null || ! $entityType->isWritable()) {
            throw SeoProposalRefused::entityNotAllowed($type);
        }

        return $entityType;
    }

    /**
     * @throws SeoProposalRefused
     */
    public static function assertField(SeoEntityType $type, string $field): void
    {
        if (! in_array($field, self::fieldsFor($type), true) || ($type === SeoEntityType::Tag && in_array($field, self::IDENTITY_FIELDS, true))) {
            throw SeoProposalRefused::fieldNotAllowed($field, $type);
        }
    }

    /**
     * An existing record of the type (soft-deleted ones are not found), locked for the transaction when asked.
     *
     * @throws SeoProposalRefused
     */
    public static function find(SeoEntityType $type, int $id, bool $lock = false): Model
    {
        $query = $type->modelClass()::query()->whereKey($id);
        $record = ($lock ? $query->lockForUpdate() : $query)->first();

        if ($record === null) {
            throw SeoProposalRefused::notFound($type->value, $id);
        }

        return $record;
    }

    public static function value(Model $record, string $field): ?string
    {
        $value = $record instanceof Media && $field === self::FIELD_IMAGE_ALT ? $record->getAltFa() : $record->getAttribute($field);

        return $value === null ? null : (string) $value;
    }

    /**
     * Sets the field on the record (not saved). Only that field's column changes.
     */
    public static function write(Model $record, string $field, ?string $value): void
    {
        if ($record instanceof Media && $field === self::FIELD_IMAGE_ALT) {
            $record->setAltFa($value);

            return;
        }

        $record->forceFill([$field => $value]);
    }

    /**
     * The database column the field lives in, for the one-column guard.
     */
    public static function column(string $field): string
    {
        return $field === self::FIELD_IMAGE_ALT ? 'custom_properties' : $field;
    }

    /**
     * The value as the admin would save it: rich text through the form's sanitizer, plain fields without tags, and
     * Persian names with Persian letters (ی, ک), as the admin form normalizes them.
     */
    public static function clean(SeoEntityType $type, string $field, ?string $value): ?string
    {
        $value = $value === null ? null : trim($value);

        if ($value === null || $value === '') {
            return null;
        }

        $clean = match (true) {
            $field === self::FIELD_BODY => PageHtml::clean($value),
            $field === self::FIELD_CONTENT => DescriptionHtml::toHtml($value),
            in_array($field, [self::FIELD_NAME, self::FIELD_PAGE_TITLE], true) => PersianNormalizer::letters(trim((string) preg_replace('/\s+/u', ' ', strip_tags($value)))),
            default => trim((string) preg_replace('/\s+/u', ' ', strip_tags($value))),
        };

        return $clean === null || trim(strip_tags($clean)) === '' && ! str_contains($clean, '<img') ? null : $clean;
    }

    /**
     * Checks a value against the admin form's own rule for the column.
     *
     * @throws SeoProposalRefused
     */
    public static function validate(SeoEntityType $type, int $id, string $field, ?string $value): void
    {
        self::assertField($type, $field);
        $validator = Validator::make([$field => $value], [$field => $type->rules($id)[$field] ?? ['nullable', 'string']]);

        if ($validator->fails()) {
            throw SeoProposalRefused::validationFailed($field, (string) $validator->errors()->first($field));
        }
    }
}
