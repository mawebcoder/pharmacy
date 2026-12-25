<?php

declare(strict_types=1);

namespace App\Modules\Identity\Queries;

use App\Modules\Identity\Models\Customer;

/**
 * Names shown to everyone under a customer's comment (owner, 2026-12-24: the full name). The mobile is never shown, so
 * a customer without a name gets «کاربر هوتانا».
 */
final readonly class CustomerPublicNames
{
    public const string NAMELESS = 'کاربر هوتانا';

    /**
     * @param  list<int>  $customerIds
     * @return array<int, string> customer id => name
     */
    public function for(array $customerIds): array
    {
        if ($customerIds === []) {
            return [];
        }

        $names = [];

        foreach (Customer::query()->whereKey(array_values(array_unique($customerIds)))->get([Customer::COLUMN_ID, Customer::COLUMN_FIRST_NAME, Customer::COLUMN_LAST_NAME]) as $customer) {
            $name = trim(($customer->getFirstName() ?? '').' '.($customer->getLastName() ?? ''));
            $names[$customer->getId()] = $name === '' ? self::NAMELESS : $name;
        }

        return $names;
    }
}
