<?php

declare(strict_types=1);

namespace App\Modules\Identity\Queries;

use App\Modules\Identity\Models\Customer;

/**
 * A customer's name and mobile as an order keeps them (roadmap D3.4 customer_snapshot, S23).
 */
final readonly class CustomerContact
{
    /**
     * @return array{name: string|null, mobile: string}|null
     */
    public function for(int $customerId): ?array
    {
        $customer = Customer::query()->find($customerId);

        if (! $customer instanceof Customer) {
            return null;
        }

        $name = trim(($customer->getFirstName() ?? '').' '.($customer->getLastName() ?? ''));

        return ['name' => $name === '' ? null : $name, 'mobile' => $customer->getMobile()];
    }

    /**
     * Name and mobile of many customers in one query (SMS to many; owner, 2026-12-02), missing ones left out.
     *
     * @param  list<int>  $customerIds
     * @return array<int, array{name: string|null, mobile: string}>
     */
    public function forMany(array $customerIds): array
    {
        if ($customerIds === []) {
            return [];
        }

        $contacts = [];

        foreach (Customer::query()->whereKey($customerIds)->get() as $customer) {
            $name = trim(($customer->getFirstName() ?? '').' '.($customer->getLastName() ?? ''));
            $contacts[$customer->getId()] = ['name' => $name === '' ? null : $name, 'mobile' => $customer->getMobile()];
        }

        return $contacts;
    }
}
