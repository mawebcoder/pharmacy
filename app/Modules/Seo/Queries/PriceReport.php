<?php

declare(strict_types=1);

namespace App\Modules\Seo\Queries;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Orders\Enums\PaymentStatus;
use App\Modules\Pricing\Models\VariantPrice;
use App\Modules\Seo\Support\MarginBand;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Every SKU for sale with what the pricing skill needs (hutana-pricing-strategy; owner, 2026-12-26): box price
 * (قیمت مصرف‌کننده), selling price, haraj and flash deal price, discount from the box price, near expiry, stock, its
 * margin as a whole percent and a band, units and revenue of the last 90 days, and its price history (changes, the
 * biggest move, how long the current price and the current discount have held). The cost behind the margin is the
 * latest purchase document's unit cost for that SKU, else the latest order line's; it never leaves this class in toman,
 * nor the supplier or commission. Amounts are toman (the database keeps rial).
 */
final readonly class PriceReport
{
    public const int PER_PAGE = 100;

    public const int SALES_DAYS = 90;

    /**
     * @param  array{category_id?: int, brand_id?: int, near_expiry_only?: bool, discounted_only?: bool, page?: int}  $filters
     * @return array{items: list<array<string, mixed>>, page: int, has_more: bool}
     */
    public function build(array $filters): array
    {
        $page = (int) ($filters['page'] ?? 1);
        $sellable = Product::query()->sellable()
            ->when(isset($filters['category_id']), fn (Builder $products) => $products->inCategory((int) $filters['category_id']))
            ->when(isset($filters['brand_id']), fn (Builder $products) => $products->where(Product::COLUMN_BRAND_ID, (int) $filters['brand_id']))
            ->select(Product::COLUMN_ID);
        $variants = ProductVariant::query()
            ->with(['product.brand', 'product.primaryCategory'])
            ->where(ProductVariant::COLUMN_IS_ACTIVE, true)
            ->whereIn(ProductVariant::COLUMN_PRODUCT_ID, $sellable)
            ->when($filters['near_expiry_only'] ?? false, fn (Builder $near) => $near->where(ProductVariant::COLUMN_IS_NEAR_EXPIRY, true))
            ->when($filters['discounted_only'] ?? false, fn (Builder $discounted) => $discounted->whereColumn(ProductVariant::COLUMN_PRICE, '<', ProductVariant::COLUMN_OFFICIAL_PRICE))
            ->orderBy(ProductVariant::COLUMN_PRODUCT_ID)->orderBy(ProductVariant::COLUMN_ID)
            ->forPage($page, self::PER_PAGE + 1)
            ->get();
        $shown = $variants->take(self::PER_PAGE);
        $ids = $shown->map(fn (ProductVariant $variant): int => $variant->getId())->all();
        $costs = $this->costs($ids);
        $sales = $this->sales($ids);
        $history = $this->history($ids);

        return [
            'items' => $shown->map(fn (ProductVariant $variant): array => $this->row($variant, $costs[$variant->getId()] ?? null, $sales->get($variant->getId()), $history->get($variant->getId(), collect())))->values()->all(),
            'page' => $page,
            'has_more' => $variants->count() > self::PER_PAGE,
        ];
    }

    /**
     * @param  Collection<int, object>  $history
     * @return array<string, mixed>
     */
    private function row(ProductVariant $variant, ?int $unitCost, ?object $sales, Collection $history): array
    {
        $product = $variant->getProduct();
        $box = $variant->getOfficialPrice();
        $price = $variant->getPrice();
        $charged = $variant->currentPrice();
        $margin = $unitCost === null ? null : MarginBand::percent($charged, $unitCost);
        $since = CarbonImmutable::now()->subDays(self::SALES_DAYS);
        $recent = $history->filter(fn (object $record): bool => CarbonImmutable::parse($record->created_at)->greaterThanOrEqualTo($since))->values();

        return [
            'product_id' => $product->getId(),
            'product' => $product->getNameFa(),
            'variant' => $variant->getTitleFa(),
            'sku' => $variant->getSku(),
            'url' => route('products.show', $product->getSlug()),
            'brand' => $product->getBrand()?->getNameFa(),
            'category' => $product->getPrimaryCategory()?->getNameFa(),
            'box_price_toman' => $box === null ? null : intdiv($box, 10),
            'price_toman' => intdiv($price, 10),
            'haraj_price_toman' => $variant->getSalePrice() === null ? null : intdiv((int) $variant->getSalePrice(), 10),
            'flash_deal_price_toman' => $variant->getFlashDealPrice() === null ? null : intdiv((int) $variant->getFlashDealPrice(), 10),
            'charged_toman' => intdiv($charged, 10),
            'discount_from_box_percent' => $box === null || $box <= 0 ? null : (int) round(($box - $charged) / $box * 100),
            'near_expiry' => $variant->isNearExpiry(),
            'expiry_date' => $variant->getExpiryDate()?->toDateString(),
            'stock_status' => $variant->getStockStatus()->value,
            'margin_percent' => $margin,
            'margin_band' => MarginBand::band($margin),
            'units_90d' => (int) ($sales->units ?? 0),
            'revenue_90d_toman' => intdiv((int) ($sales->revenue ?? 0), 10),
            'price_changes_90d' => max(0, $recent->count() - 1),
            'biggest_move_90d_percent' => $this->biggestMove($recent),
            'current_price_since' => $this->heldSince($history, fn (object $record): bool => (int) $record->price === $price),
            'discounted_since' => $box !== null && $price < $box ? $this->heldSince($history, fn (object $record): bool => $record->official_price !== null && (int) $record->price < (int) $record->official_price) : null,
        ];
    }

    /**
     * The latest known unit cost (rial) of each SKU: its newest purchase document line, else its newest order line.
     *
     * @param  list<int>  $ids
     * @return array<int, int>
     */
    private function costs(array $ids): array
    {
        $purchased = DB::table('order_purchase_items')
            ->join('order_items', 'order_items.id', '=', 'order_purchase_items.order_item_id')
            ->whereIn('order_items.variant_id', $ids)->where('order_purchase_items.unit_cost', '>', 0)
            ->orderBy('order_purchase_items.id')
            ->pluck('order_purchase_items.unit_cost', 'order_items.variant_id');
        $ordered = DB::table('order_items')->whereIn('variant_id', $ids)->where('unit_cost', '>', 0)
            ->orderBy('id')->pluck('unit_cost', 'variant_id');

        return $ordered->replace($purchased)->map(fn (mixed $cost): int => (int) $cost)->all();
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, object>
     */
    private function sales(array $ids): Collection
    {
        return DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('order_items.variant_id', $ids)
            ->where('orders.payment_status', PaymentStatus::Paid->value)
            ->where('orders.paid_at', '>=', CarbonImmutable::now()->subDays(self::SALES_DAYS))
            ->groupBy('order_items.variant_id')
            ->selectRaw('order_items.variant_id, SUM(order_items.quantity) AS units, SUM(order_items.paid_total) AS revenue')
            ->get()->keyBy('variant_id');
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, Collection<int, object>>
     */
    private function history(array $ids): Collection
    {
        return VariantPrice::query()->toBase()->whereIn(VariantPrice::COLUMN_VARIANT_ID, $ids)
            ->orderBy(VariantPrice::COLUMN_ID)
            ->get([VariantPrice::COLUMN_VARIANT_ID.' as variant_id', VariantPrice::COLUMN_COMPARE_AT_PRICE.' as official_price', VariantPrice::COLUMN_PRICE.' as price', VariantPrice::COLUMN_CREATED_AT.' as created_at'])
            ->groupBy('variant_id');
    }

    /**
     * @param  Collection<int, object>  $records  oldest first
     */
    private function biggestMove(Collection $records): ?int
    {
        $moves = $records->sliding(2)->map(function (Collection $pair): ?int {
            [$before, $after] = $pair->values()->all();

            return (int) $before->price <= 0 ? null : (int) round(((int) $after->price - (int) $before->price) / (int) $before->price * 100);
        })->filter(fn (?int $move): bool => $move !== null);

        return $moves->isEmpty() ? null : (int) $moves->sortByDesc(fn (int $move): int => abs($move))->first();
    }

    /**
     * The date from which the newest records all match, oldest first; null when the newest doesn't.
     *
     * @param  Collection<int, object>  $records
     */
    private function heldSince(Collection $records, callable $matches): ?string
    {
        $since = null;

        foreach ($records->reverse() as $record) {
            if (! $matches($record)) {
                break;
            }

            $since = CarbonImmutable::parse($record->created_at)->toDateString();
        }

        return $since;
    }
}
