<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Data\TagData;
use App\Modules\Catalog\Events\TagSearchFieldsChanged;
use App\Modules\Catalog\Models\Tag;
use App\Modules\Catalog\Support\CatalogSlug;

/**
 * Creates or updates a tag. The slug comes from the English name, else the Persian name, and only changes when an
 * admin types a new one.
 */
final class SaveTag
{
    #[\NoDiscard]
    public function __invoke(TagData $data, ?Tag $tag = null): Tag
    {
        $slug = $tag instanceof Tag && ($data->slug === null || $data->slug === $tag->getSlug())
            ? $tag->getSlug()
            : CatalogSlug::for(Tag::class, $data->slug, $data->nameFa, $data->nameEn, $tag?->getId());

        $isNew = ! $tag instanceof Tag;
        $tag ??= new Tag;
        $tag->setNameFa($data->nameFa)
            ->setNameEn($data->nameEn)
            ->setSlug($slug)
            ->setType($data->type)
            ->setMenuGroup($data->menuGroup)
            ->setDescription($data->description)
            ->setSeoTitle($data->seoTitle)
            ->setSeoDescription($data->seoDescription)
            ->setIsFeatured($data->isFeatured)
            ->setSort($data->sort)
            ->save();

        // Only the name is in its products' documents.
        if (! $isNew && $tag->wasChanged([Tag::COLUMN_NAME_FA, Tag::COLUMN_NAME_EN])) {
            TagSearchFieldsChanged::dispatch($tag->getId());
        }

        return $tag;
    }
}
