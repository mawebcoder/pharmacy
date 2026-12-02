<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers;

use App\Modules\Catalog\Models\Product;
use Illuminate\Http\RedirectResponse;

/**
 * The short link shared from a product page, /p/{code} (owner, 2026-12-03): a random code, never the id, sent on to the
 * product page for good. The first short addresses, /p/{slug}, keep working the same way.
 */
final class ShortProductLinkController
{
    public function __invoke(string $code): RedirectResponse
    {
        $slug = Product::query()->where(Product::COLUMN_SHARE_CODE, $code)->value(Product::COLUMN_SLUG) ?? $code;

        return redirect()->route('products.show', $slug, 301);
    }
}
