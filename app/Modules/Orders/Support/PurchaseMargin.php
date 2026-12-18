<?php

declare(strict_types=1);

namespace App\Modules\Orders\Support;

use App\Modules\Orders\Enums\PurchaseStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Shared\Support\PersianDigits;

/**
 * The final margin (roadmap S25, owner 2026-11-16; commission owner 2026-12-17): per SKU and per order, the profit and
 * commission % that PurchaseProgress records from the purchase document's rows (what the customer paid for the
 * counted units less what they cost). Final only once the document covers every unit («ثبت‌شده» or later); until then
 * the order shows the checkout estimate (order_items.unit_cost), which is never overwritten.
 */
final class PurchaseMargin
{
    /**
     * The item's recorded profit, once the document is final; null before.
     */
    public static function itemMargin(Order $order, OrderItem $item): ?int
    {
        return self::isFinal($order) ? $item->getRevenue() : null;
    }

    /**
     * The order's recorded profit, once the document is final; null before.
     */
    public static function orderMargin(Order $order): ?int
    {
        $purchase = $order->getPurchase();

        return self::isFinal($order) && $purchase !== null ? $purchase->getRevenue() : null;
    }

    /**
     * Commission %: profit ÷ cost × 100, to two decimals; null without a cost.
     */
    public static function percent(int $profit, int $cost): ?float
    {
        return $cost > 0 ? round($profit / $cost * 100, 2) : null;
    }

    /**
     * «۱۰٫۹٪ کمیسیون», or «—» without a cost.
     */
    public static function percentLabel(?float $percent): string
    {
        return $percent === null ? '—' : PersianDigits::toPersian(rtrim(rtrim(number_format($percent, 2, '٫', ''), '0'), '٫')).'٪ کمیسیون';
    }

    public static function isFinal(Order $order): bool
    {
        $status = $order->getPurchase()?->getStatus();

        return $status !== null && $status !== PurchaseStatus::Draft;
    }
}
