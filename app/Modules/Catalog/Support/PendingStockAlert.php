<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Support;

/**
 * The product a guest pressed «خبرم کن» for before signing in (owner, 2026-12-02), kept in the session until they sign in.
 */
final class PendingStockAlert
{
    private const string SESSION_KEY = 'stock_alert.pending_product_id';

    public const string SAVED_FLASH = 'stock_alert.pending_saved';

    public static function remember(int $productId): void
    {
        session()->put(self::SESSION_KEY, $productId);
    }

    public static function pull(): ?int
    {
        $productId = session()->pull(self::SESSION_KEY);

        return is_numeric($productId) ? (int) $productId : null;
    }
}
