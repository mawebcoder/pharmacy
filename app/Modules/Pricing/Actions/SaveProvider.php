<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Actions;

use App\Modules\Pricing\Data\ProviderData;
use App\Modules\Pricing\Models\Provider;

/**
 * Creates or updates a supplier (who we buy from; chosen on purchase documents only, owner 2026-12-17).
 */
final readonly class SaveProvider
{
    #[\NoDiscard]
    public function __invoke(ProviderData $data, ?Provider $provider = null, ?int $adminId = null): Provider
    {
        $provider ??= new Provider;

        $provider->setName($data->name)
            ->setContactName($data->contactName)
            ->setPhone($data->phone)
            ->setAddress($data->address)
            ->setCityId($data->cityId)
            ->setPaymentTerms($data->paymentTerms)
            ->setIsActive($data->isActive)
            ->setNotes($data->notes)
            ->save();

        return $provider;
    }
}
