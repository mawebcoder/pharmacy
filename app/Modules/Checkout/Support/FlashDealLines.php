<?php

declare(strict_types=1);

namespace App\Modules\Checkout\Support;

use App\Modules\Cart\Data\CartLineData;

/**
 * The lines of an order that count against a flash deal, in deal id order (owner, 2026-12-25). Counting a line's units
 * locks its deal row, so every order that touches several deals locks them in the same order and two orders with the
 * same deals wait for each other instead of deadlocking.
 */
final class FlashDealLines
{
    /**
     * @param  list<CartLineData>  $lines
     * @return list<CartLineData>
     */
    public static function inLockOrder(array $lines): array
    {
        $dealLines = array_values(array_filter($lines, fn (CartLineData $line): bool => $line->variant->flashDealId !== null));
        usort($dealLines, fn (CartLineData $a, CartLineData $b): int => $a->variant->flashDealId <=> $b->variant->flashDealId);

        return $dealLines;
    }
}
