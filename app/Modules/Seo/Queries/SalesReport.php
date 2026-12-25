<?php

declare(strict_types=1);

namespace App\Modules\Seo\Queries;

use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Enums\PaymentStatus;
use App\Modules\Seo\Support\MarginBand;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The orders of a period as totals for the sales and pricing skills (hutana-sales-growth, hutana-pricing-strategy,
 * hutana-marketing-psychology; owner, 2026-12-26): revenue, paid orders, basket size, new and repeat buyers, the usual
 * days between two orders, unpaid, cancelled and refunded orders, abandoned carts, the best sellers with their margin
 * as a percent, products bought together, customers per RFM segment and back-in-stock requests. Counts and sums only:
 * never a customer, an address, a phone, an order number, a supplier or a cost in toman. Amounts are toman (the
 * database keeps rial). A paid order is one paid in the period that is not refunded.
 */
final readonly class SalesReport
{
    /** A pair of products shows only when at least this many orders hold both. */
    public const int PAIR_MIN_ORDERS = 3;

    private const int TOP = 30;

    /**
     * @return array<string, mixed>
     */
    public function build(int $days): array
    {
        $end = CarbonImmutable::now();
        $start = $end->subDays($days);
        $paid = $this->paidOrders($start, $end);

        return [
            'period' => ['start' => $start->toDateString(), 'end' => $end->toDateString(), 'days' => $days],
            'totals' => $this->totals($paid, $start, $end),
            'basket' => $this->basket($paid),
            'weekly' => $this->weekly($paid),
            'customers' => $this->customers($start, $end),
            'repeat_interval_days' => $this->repeatInterval(),
            'lost_orders' => $this->lostOrders($start, $end),
            'abandoned_carts' => $this->abandonedCarts(),
            'top_products' => $this->topProducts($paid),
            'product_pairs' => $this->pairs($paid),
            'rfm_segments' => $this->segments(),
            'stock_alerts' => $this->stockAlerts(),
        ];
    }

    /**
     * The ids of the orders paid in the period and not refunded.
     *
     * @return list<int>
     */
    private function paidOrders(CarbonImmutable $start, CarbonImmutable $end): array
    {
        return DB::table('orders')
            ->whereBetween('paid_at', [$start, $end])
            ->where('payment_status', PaymentStatus::Paid->value)
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * @param  list<int>  $paid
     * @return array<string, int|float|null>
     */
    private function totals(array $paid, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $orders = DB::table('orders')->whereIn('id', $paid);
        $count = count($paid);
        $revenue = (int) (clone $orders)->sum('total');
        $items = (int) DB::table('order_items')->whereIn('order_id', $paid)->sum('quantity');

        return [
            'paid_orders' => $count,
            'revenue_toman' => intdiv($revenue, 10),
            'aov_toman' => $count === 0 ? null : intdiv(intdiv($revenue, $count), 10),
            'items_per_order' => $count === 0 ? null : round($items / $count, 2),
            'discount_toman' => intdiv((int) (clone $orders)->sum('discount_total'), 10),
            'shipping_subsidy_toman' => intdiv((int) (clone $orders)->sum('shipping_discount'), 10),
            'payment_fees_toman' => intdiv((int) (clone $orders)->sum('payment_fee'), 10),
            'coupon_order_share' => $count === 0 ? null : round((clone $orders)->whereNotNull('coupon_id')->count() / $count, 3),
            'refunded_orders' => DB::table('orders')->whereBetween('paid_at', [$start, $end])->where('payment_status', PaymentStatus::Refunded->value)->count(),
        ];
    }

    /**
     * The spread of order totals: quartiles and median.
     *
     * @param  list<int>  $paid
     * @return array<string, int|null>
     */
    private function basket(array $paid): array
    {
        $totals = DB::table('orders')->whereIn('id', $paid)->orderBy('total')->pluck('total')->map(fn (mixed $total): int => intdiv((int) $total, 10))->values()->all();
        $at = fn (float $share): ?int => $totals === [] ? null : $totals[(int) floor($share * (count($totals) - 1))];

        return ['p25_toman' => $at(0.25), 'median_toman' => $at(0.5), 'p75_toman' => $at(0.75), 'max_toman' => $totals === [] ? null : end($totals)];
    }

    /**
     * @param  list<int>  $paid
     * @return list<array{week: string, orders: int, revenue_toman: int}>
     */
    private function weekly(array $paid): array
    {
        return DB::table('orders')->whereIn('id', $paid)
            ->selectRaw("DATE_FORMAT(DATE_SUB(DATE(paid_at), INTERVAL WEEKDAY(paid_at) DAY), '%Y-%m-%d') AS week, COUNT(*) AS orders, SUM(total) AS revenue")
            ->groupBy('week')->orderBy('week')->get()
            ->map(fn (object $row): array => ['week' => (string) $row->week, 'orders' => (int) $row->orders, 'revenue_toman' => intdiv((int) $row->revenue, 10)])
            ->all();
    }

    /**
     * Buyers of the period: new ones (their first paid order falls in it) and returning ones.
     *
     * @return array<string, int|float|null>
     */
    private function customers(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $firsts = DB::table('orders')->where('payment_status', PaymentStatus::Paid->value)->whereNotNull('paid_at')
            ->groupBy('customer_id')->selectRaw('customer_id, MIN(paid_at) AS first_paid, COUNT(*) AS orders');
        $buyers = DB::table('orders')->where('payment_status', PaymentStatus::Paid->value)->whereBetween('paid_at', [$start, $end])->distinct()->pluck('customer_id');
        $rows = DB::query()->fromSub($firsts, 'f')->whereIn('customer_id', $buyers)->get();
        $new = $rows->filter(fn (object $row): bool => CarbonImmutable::parse($row->first_paid)->greaterThanOrEqualTo($start))->count();
        $everyone = DB::query()->fromSub($firsts, 'f')->get();

        return [
            'buyers' => $rows->count(),
            'new_buyers' => $new,
            'returning_buyers' => $rows->count() - $new,
            'customers_ever' => $everyone->count(),
            'repeat_customer_share' => $everyone->isEmpty() ? null : round($everyone->where('orders', '>=', 2)->count() / $everyone->count(), 3),
        ];
    }

    /**
     * Days between a customer's consecutive paid orders, over all time: median overall and per main category of the
     * later order's products.
     *
     * @return array<string, mixed>
     */
    private function repeatInterval(): array
    {
        $gaps = DB::select(<<<'SQL'
            SELECT id, DATEDIFF(paid_at, LAG(paid_at) OVER (PARTITION BY customer_id ORDER BY paid_at)) AS gap
            FROM orders WHERE payment_status = ? AND paid_at IS NOT NULL
            SQL, [PaymentStatus::Paid->value]);
        $gaps = collect($gaps)->whereNotNull('gap');
        $byCategory = $gaps->isEmpty() ? collect() : DB::table('order_items')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->join('categories', 'categories.id', '=', 'products.primary_category_id')
            ->whereIn('order_items.order_id', $gaps->pluck('id'))
            ->select('order_items.order_id', 'categories.name_fa')->distinct()->get()
            ->groupBy('name_fa')
            ->map(fn ($orders): array => ['orders' => $orders->count(), 'median_days' => self::median($gaps->whereIn('id', $orders->pluck('order_id'))->pluck('gap')->all())]);

        return [
            'second_orders' => $gaps->count(),
            'median_days' => self::median($gaps->pluck('gap')->all()),
            'by_category' => $byCategory->sortByDesc('orders')->map(fn (array $row, string $name): array => ['category' => $name, ...$row])->values()->all(),
        ];
    }

    /**
     * Orders placed in the period that never got paid, were cancelled or refunded, with their value.
     *
     * @return array<string, array{orders: int, value_toman: int}>
     */
    private function lostOrders(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $placed = fn () => DB::table('orders')->whereBetween('placed_at', [$start, $end]);
        $sum = fn ($orders): array => ['orders' => (clone $orders)->count(), 'value_toman' => intdiv((int) (clone $orders)->sum('total'), 10)];

        return [
            'placed' => $sum($placed()),
            'unpaid_waiting' => $sum($placed()->where('payment_status', PaymentStatus::Pending->value)),
            'expired_unpaid' => $sum($placed()->where('status', OrderStatus::Expired->value)),
            'cancelled' => $sum($placed()->where('status', OrderStatus::Cancelled->value)),
        ];
    }

    /**
     * Carts with items not touched for a day whose owner placed no order since: how many, by signed-in or guest, and
     * their value at the prices they were added at.
     *
     * @return array<string, int>
     */
    private function abandonedCarts(): array
    {
        $carts = DB::table('carts')
            ->join('cart_items', 'cart_items.cart_id', '=', 'carts.id')
            ->where('carts.updated_at', '<', CarbonImmutable::now()->subDay())
            ->where(fn ($open) => $open->whereNull('carts.customer_id')->orWhereNotExists(fn ($orders) => $orders->from('orders')
                ->whereColumn('orders.customer_id', 'carts.customer_id')->whereColumn('orders.placed_at', '>=', 'carts.updated_at')))
            ->groupBy('carts.id', 'carts.customer_id')
            ->selectRaw('carts.customer_id IS NOT NULL AS signed_in, SUM(cart_items.quantity * cart_items.unit_price_snapshot) AS value')
            ->get();

        return [
            'carts' => $carts->count(),
            'signed_in_carts' => $carts->where('signed_in', 1)->count(),
            'guest_carts' => $carts->where('signed_in', 0)->count(),
            'value_toman' => intdiv((int) $carts->sum('value'), 10),
        ];
    }

    /**
     * The best sellers of the period by revenue, with units, orders and the margin percent of what was paid.
     *
     * @param  list<int>  $paid
     * @return list<array<string, mixed>>
     */
    private function topProducts(array $paid): array
    {
        return DB::table('order_items')
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->whereIn('order_items.order_id', $paid)
            ->groupBy('order_items.product_id', 'order_items.product_name', 'order_items.brand_name', 'products.slug')
            ->selectRaw('order_items.product_id, order_items.product_name, order_items.brand_name, products.slug, SUM(order_items.quantity) AS units, COUNT(DISTINCT order_items.order_id) AS orders, SUM(order_items.paid_total) AS revenue, SUM(CASE WHEN order_items.unit_cost IS NULL THEN NULL ELSE order_items.paid_total END) AS costed_revenue, SUM(order_items.unit_cost * order_items.quantity) AS cost')
            ->orderByDesc('revenue')->limit(self::TOP)->get()
            ->map(fn (object $row): array => [
                'product_id' => $row->product_id === null ? null : (int) $row->product_id,
                'name' => (string) $row->product_name,
                'brand' => $row->brand_name,
                'url' => $row->slug === null ? null : route('products.show', $row->slug),
                'units' => (int) $row->units,
                'orders' => (int) $row->orders,
                'revenue_toman' => intdiv((int) $row->revenue, 10),
                'margin_percent' => MarginBand::percent((int) $row->costed_revenue, (int) $row->cost),
            ])->all();
    }

    /**
     * Products bought in the same order, with how many orders hold both and the lift (how much more often than chance).
     *
     * @param  list<int>  $paid
     * @return list<array<string, mixed>>
     */
    private function pairs(array $paid): array
    {
        if ($paid === []) {
            return [];
        }

        $lines = DB::table('order_items')->whereIn('order_id', $paid)->whereNotNull('product_id')
            ->select('order_id', 'product_id', 'product_name')->distinct()->get();
        $names = $lines->pluck('product_name', 'product_id');
        $orderCount = count($paid);
        $perProduct = $lines->countBy('product_id');
        $together = [];

        foreach ($lines->groupBy('order_id') as $order) {
            $products = $order->pluck('product_id')->map(fn (mixed $id): int => (int) $id)->sort()->values()->all();

            foreach ($products as $i => $first) {
                foreach (array_slice($products, $i + 1) as $second) {
                    $together["{$first}:{$second}"] = ($together["{$first}:{$second}"] ?? 0) + 1;
                }
            }
        }

        return collect($together)->filter(fn (int $orders): bool => $orders >= self::PAIR_MIN_ORDERS)
            ->map(function (int $orders, string $key) use ($names, $perProduct, $orderCount): array {
                [$first, $second] = array_map('intval', explode(':', $key));

                return [
                    'product_a' => (string) $names[$first],
                    'product_b' => (string) $names[$second],
                    'orders_together' => $orders,
                    'lift' => round(($orders * $orderCount) / ($perProduct[$first] * $perProduct[$second]), 2),
                ];
            })->sortByDesc('orders_together')->take(self::TOP)->values()->all();
    }

    /**
     * Customers per RFM segment (profit-unit-economics): new, active, repeat, at-risk and lost, from their paid orders,
     * with each segment's share of all paid revenue. The usual interval is the median days between two orders.
     *
     * @return list<array{segment: string, customers: int, revenue_share: float}>
     */
    private function segments(): array
    {
        $now = CarbonImmutable::now();
        $interval = max(30, (int) (self::median(collect(DB::select(<<<'SQL'
            SELECT DATEDIFF(paid_at, LAG(paid_at) OVER (PARTITION BY customer_id ORDER BY paid_at)) AS gap
            FROM orders WHERE payment_status = ? AND paid_at IS NOT NULL
            SQL, [PaymentStatus::Paid->value]))->whereNotNull('gap')->pluck('gap')->all()) ?? 30));
        $customers = DB::table('orders')->where('payment_status', PaymentStatus::Paid->value)->whereNotNull('paid_at')
            ->groupBy('customer_id')->selectRaw('COUNT(*) AS orders, MIN(paid_at) AS first_paid, MAX(paid_at) AS last_paid, SUM(total) AS spent')->get();
        $revenue = max(1, (int) $customers->sum('spent'));

        return $customers->groupBy(function (object $customer) use ($now, $interval): string {
            $idle = (int) CarbonImmutable::parse($customer->last_paid)->diffInDays($now);

            return match (true) {
                $idle >= 3 * $interval => 'lost',
                $idle >= (int) (1.5 * $interval) => 'at_risk',
                (int) $customer->orders >= 2 => 'repeat',
                CarbonImmutable::parse($customer->first_paid)->greaterThanOrEqualTo($now->subDays(30)) => 'new',
                default => 'active',
            };
        })->map(fn ($group, string $segment): array => ['segment' => $segment, 'customers' => $group->count(), 'revenue_share' => round((int) $group->sum('spent') / $revenue, 3)])
            ->sortByDesc('customers')->values()->all();
    }

    /**
     * Products shoppers asked to hear about («خبرم کن»), most requests first.
     *
     * @return list<array{product: string, requests: int}>
     */
    private function stockAlerts(): array
    {
        return DB::table('stock_alerts')->join('products', 'products.id', '=', 'stock_alerts.product_id')
            ->groupBy('products.id', 'products.name_fa')->selectRaw('products.name_fa, COUNT(*) AS requests')
            ->orderByDesc('requests')->limit(self::TOP)->get()
            ->map(fn (object $row): array => ['product' => (string) $row->name_fa, 'requests' => (int) $row->requests])->all();
    }

    /**
     * @param  array<int|string, mixed>  $values
     */
    private static function median(array $values): ?int
    {
        $sorted = array_map('intval', array_values($values));
        sort($sorted);

        return $sorted === [] ? null : $sorted[intdiv(count($sorted) - 1, 2)];
    }
}
