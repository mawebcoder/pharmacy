<?php

declare(strict_types=1);

namespace App\Modules\Cart\Contracts;

/**
 * Whether a customer has ordered before, for «first order only» coupons (roadmap D3.4). Orders arrive with S23,
 * which binds its own implementation; until then nobody has an order (NoOrdersYet).
 */
interface CustomerOrderHistory
{
    public function hasPlacedOrder(int $customerId): bool;

    /**
     * The ones of these customers that have ordered, in one query (coupon SMS and checkout lists; owner, 2026-12-02).
     *
     * @param  list<int>  $customerIds
     * @return list<int>
     */
    public function customersWithPlacedOrders(array $customerIds): array;
}
