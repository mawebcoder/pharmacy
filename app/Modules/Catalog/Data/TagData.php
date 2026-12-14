<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Data;

use App\Modules\Catalog\Enums\TagMenuGroup;
use App\Modules\Catalog\Enums\TagType;
use App\Modules\Catalog\Models\Tag;
use App\Modules\Shared\Support\PersianNormalizer;

/**
 * Input for creating or updating a tag. A null slug is generated from the names; only a need tag keeps a menu group.
 */
final readonly class TagData
{
    public function __construct(
        public string $nameFa,
        public ?string $nameEn,
        public ?string $slug,
        public TagType $type,
        public bool $isFeatured,
        public int $sort,
        public ?string $description = null,
        public ?string $seoTitle = null,
        public ?string $seoDescription = null,
        public ?TagMenuGroup $menuGroup = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data  keys are the tags columns (Tag::COLUMN_*)
     */
    public static function fromArray(array $data): self
    {
        $type = $data[Tag::COLUMN_TYPE] ?? TagType::General;
        $nameEn = trim((string) ($data[Tag::COLUMN_NAME_EN] ?? ''));
        $slug = trim((string) ($data[Tag::COLUMN_SLUG] ?? ''));
        $type = $type instanceof TagType ? $type : TagType::from((string) $type);
        $menuGroup = $data[Tag::COLUMN_MENU_GROUP] ?? null;

        return new self(
            nameFa: PersianNormalizer::letters(trim((string) ($data[Tag::COLUMN_NAME_FA] ?? ''))),
            nameEn: $nameEn === '' ? null : $nameEn,
            slug: $slug === '' ? null : $slug,
            type: $type,
            isFeatured: (bool) ($data[Tag::COLUMN_IS_FEATURED] ?? false),
            sort: (int) ($data[Tag::COLUMN_SORT] ?? 0),
            description: self::text($data[Tag::COLUMN_DESCRIPTION] ?? null),
            seoTitle: self::text($data[Tag::COLUMN_SEO_TITLE] ?? null),
            seoDescription: self::text($data[Tag::COLUMN_SEO_DESCRIPTION] ?? null),
            menuGroup: $type === TagType::Need && $menuGroup !== null && $menuGroup !== ''
                ? ($menuGroup instanceof TagMenuGroup ? $menuGroup : TagMenuGroup::from((string) $menuGroup))
                : null,
        );
    }

    private static function text(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
