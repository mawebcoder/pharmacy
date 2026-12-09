<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Data\CollectionData;
use App\Modules\Catalog\Enums\CollectionKind;
use App\Modules\Catalog\Models\ProductCollection;
use App\Modules\Catalog\Rules\CollectionSlugFitsKind;
use App\Modules\Catalog\Support\CatalogSlug;

/**
 * Creates or updates a collection. The slug of the system collection («محصولات محبوب») never changes, because the
 * empty search box finds it by slug. A new temporary collection with no slug given gets one starting with «promo-».
 */
final class SaveCollection
{
    #[\NoDiscard]
    public function __invoke(CollectionData $data, ?ProductCollection $collection = null): ProductCollection
    {
        $keepsSlug = $collection instanceof ProductCollection
            && ($collection->isSystem() || $data->slug === null || $data->slug === $collection->getSlug());
        $requestedSlug = $data->slug === null && $data->kind === CollectionKind::Temporary
            ? CollectionSlugFitsKind::TEMPORARY_PREFIX.(filled($data->nameEn) ? $data->nameEn : $data->nameFa)
            : $data->slug;
        $slug = $keepsSlug
            ? $collection->getSlug()
            : CatalogSlug::for(ProductCollection::class, $requestedSlug, $data->nameFa, $data->nameEn, $collection?->getId());

        $collection ??= new ProductCollection;
        $collection->setNameFa($data->nameFa)
            ->setNameEn($data->nameEn)
            ->setSlug($slug)
            ->setDescription($data->description)
            ->setSeoTitle($data->seoTitle)
            ->setSeoDescription($data->seoDescription)
            ->setKind($data->kind)
            ->setNoindex($data->noindex)
            ->setRedirectTo($data->redirectTo)
            ->setIsActive($data->isActive)
            ->setStartsAt($data->startsAt)
            ->setEndsAt($data->endsAt)
            ->setSort($data->sort)
            ->save();

        return $collection;
    }
}
