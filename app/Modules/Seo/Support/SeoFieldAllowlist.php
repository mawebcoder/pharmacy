<?php

declare(strict_types=1);

namespace App\Modules\Seo\Support;

use App\Modules\Media\Models\Media;
use App\Modules\Seo\Enums\SeoEntityType;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use Illuminate\Database\Eloquent\Model;

/**
 * The SEO fields of each page type the SEO MCP agent reads and reports on (hutana-seo-mcp): SEO titles and meta
 * descriptions, the descriptions of products, categories, subcategories and brands, static page bodies, the Persian alt
 * text of images, and the names, English names and slugs. The agent never changes them (user decision, 2026-12-08): it
 * suggests new values in its report and an admin edits them in the panel.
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

    /** The SEO title and meta description, on every page type. */
    public const array FIELDS = [self::FIELD_TITLE, self::FIELD_DESCRIPTION];

    /**
     * @return list<string>
     */
    public static function fieldsFor(SeoEntityType $type): array
    {
        return match ($type) {
            SeoEntityType::Product => [...self::FIELDS, self::FIELD_SHORT_DESCRIPTION, self::FIELD_CONTENT, self::FIELD_NAME, self::FIELD_NAME_EN, self::FIELD_SLUG],
            SeoEntityType::Category, SeoEntityType::Subcategory, SeoEntityType::Brand => [...self::FIELDS, self::FIELD_CONTENT, self::FIELD_NAME, self::FIELD_NAME_EN, self::FIELD_SLUG],
            SeoEntityType::Page => [...self::FIELDS, self::FIELD_BODY, self::FIELD_PAGE_TITLE],
            SeoEntityType::Media => [self::FIELD_IMAGE_ALT],
            SeoEntityType::Collection => self::FIELDS,
            SeoEntityType::Tag => [],
        };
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
}
