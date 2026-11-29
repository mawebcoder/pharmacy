<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Livewire;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Queries\ProductNeighbours;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Component;

/**
 * «بازدیدهای اخیر» under the product page (roadmap B9.5, S13). The browser keeps the viewed product ids (the
 * `recentlyViewed` Alpine store, so guests have it too) and sends them once the rail comes near the screen. Shows the 6
 * latest that the related and brand rails above it do not (ProductNeighbours).
 */
final class RecentlyViewed extends Component
{
    public int $productId = 0;

    /** @var list<int> */
    public array $productIds = [];

    /**
     * @param  array<mixed>  $productIds
     */
    public function show(array $productIds): void
    {
        $this->productIds = array_values(array_map(
            fn (mixed $id): int => is_numeric($id) ? (int) $id : 0,
            array_slice($productIds, 0, ProductNeighbours::RECENT_CANDIDATES + 1),
        ));
    }

    public function render(ProductNeighbours $neighbours): View
    {
        $product = $this->productIds === [] ? null : Product::query()->active()->find($this->productId);

        return view('catalog::livewire.recently-viewed', [
            'products' => $product === null ? new Collection : $neighbours->for($product, $this->productIds)['recent'],
        ]);
    }
}
