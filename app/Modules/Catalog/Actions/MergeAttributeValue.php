<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Events\ProductsSearchFieldsChanged;
use App\Modules\Catalog\Exceptions\AttributeChangeRefused;
use App\Modules\Catalog\Models\AttributeValue;
use Illuminate\Support\Facades\DB;

/**
 * Merges a value into another value of the same attribute: its products (deleted ones too) get the target value, and
 * the merged value is deleted. Used to clean up near-duplicate filter options (suggestion #91: «آبرسان» and
 * «مرطوب‌کننده» as one option), so a filter shows every matching product under one name.
 */
final class MergeAttributeValue
{
    /**
     * @return int how many products had the merged value
     *
     * @throws AttributeChangeRefused
     */
    public function __invoke(AttributeValue $value, AttributeValue $target): int
    {
        if ($value->getId() === $target->getId()) {
            throw AttributeChangeRefused::mergeIntoItself($value->getValueFa());
        }

        if ($value->getAttributeId() !== $target->getAttributeId()) {
            throw AttributeChangeRefused::mergeAcrossAttributes();
        }

        return DB::transaction(function () use ($value, $target): int {
            /** @var list<int> $productIds */
            $productIds = array_values(array_map(intval(...), $value->products()->allRelatedIds()->all()));

            $target->products()->syncWithoutDetaching($productIds);
            $value->products()->detach();
            $value->delete();

            if ($productIds !== []) {
                ProductsSearchFieldsChanged::dispatch($productIds);
            }

            return count($productIds);
        });
    }
}
