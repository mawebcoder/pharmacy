<?php

declare(strict_types=1);

namespace App\Modules\Cart\Queries;

use App\Modules\Cart\Actions\ValidateCoupon;
use App\Modules\Cart\Data\AppliedCouponData;
use App\Modules\Cart\Data\AssignedCouponData;
use App\Modules\Cart\Data\CartLineData;
use App\Modules\Cart\Data\CartOwnerData;
use App\Modules\Cart\Data\CartSummaryData;
use App\Modules\Cart\Data\CheckoutCartData;
use App\Modules\Cart\Exceptions\CouponRefused;
use App\Modules\Cart\Models\Cart;
use App\Modules\Cart\Models\Coupon;
use App\Modules\Catalog\Queries\CouponCatalog;
use Illuminate\Support\Facades\DB;

/**
 * What the Checkout module reads from Cart (roadmap S23, D3.4): the customer's cart now, a coupon code checked against
 * its lines (nothing is written), the coupons assigned to the customer, and a coupon's rules as an order keeps them.
 */
final readonly class CheckoutCart
{
    public function __construct(
        private CurrentCart $carts,
        private ValidateCoupon $validateCoupon,
        private CouponCatalog $catalog,
    ) {}

    public function forCustomer(int $customerId): ?CheckoutCartData
    {
        $cart = $this->carts->find(new CartOwnerData($customerId, null));

        return $cart instanceof Cart
            ? new CheckoutCartData($cart->getId(), $cart->getAddressId(), $this->carts->summaryOf($cart))
            : null;
    }

    /**
     * How many of each SKU the shopper (customer or guest) has, and the address picked on the address step, for the
     * shipping estimate on the product page (owner, 2026-12-25).
     *
     * @return array{quantities: array<int, int>, pickedAddressId: int|null}
     */
    public function quantitiesOf(CartOwnerData $owner): array
    {
        return [
            'quantities' => $this->carts->quantities($owner),
            'pickedAddressId' => $this->carts->find($owner)?->getAddressId(),
        ];
    }

    /**
     * SKUs and quantities priced now, without a cart (owner, 2026-11-19: panel orders and unpaid orders being edited).
     *
     * @param  array<int, int>  $quantities  variant id => quantity
     */
    public function summaryFor(array $quantities): CartSummaryData
    {
        return $this->carts->summaryForQuantities($quantities);
    }

    /**
     * @param  list<CartLineData>  $lines
     *
     * @throws CouponRefused when the code is unknown or does not apply
     */
    public function coupon(string $code, array $lines, int $customerId): AppliedCouponData
    {
        $coupon = Coupon::query()->where(Coupon::COLUMN_CODE, Coupon::normalizeCode($code))->first() ?? throw CouponRefused::notFound();

        return ($this->validateCoupon)($coupon, $lines, $customerId);
    }

    /**
     * Coupons assigned to the customer (owner, 2026-12-02) that are valid for them now, by the rules that do not depend
     * on the cart: active, dates, first order, then the coupon's total limit and the customer's own limit (used and
     * reserved uses count); newest first. Whether the cart's items qualify is checked when the customer applies one.
     *
     * @return list<AssignedCouponData>
     */
    public function assignedCoupons(int $customerId): array
    {
        $coupons = Coupon::query()
            ->whereIn(Coupon::COLUMN_ID, DB::table(Coupon::CUSTOMERS_TABLE)->where('customer_id', $customerId)->select('coupon_id'))
            ->orderByDesc(Coupon::COLUMN_ID)
            ->get();
        $offered = [];

        foreach ($this->validateCoupon->validForCustomer($coupons, $customerId) as $coupon) {
            $offered[] = new AssignedCouponData(
                code: $coupon->getCode(),
                type: $coupon->getType(),
                value: $coupon->getValue(),
                maxDiscount: $coupon->getMaxDiscount(),
                minOrderAmount: $coupon->getMinOrderAmount(),
                endsAt: $coupon->getEndsAt(),
            );
        }

        return $offered;
    }

    /**
     * The coupon's rules as an order keeps them (D3.4 coupon_snapshot), so later edits never change the order, with the
     * names of the categories, brands and products it covered (owner, 2026-12-18) for the admin's order page.
     *
     * @return array<string, mixed>|null
     */
    public function couponSnapshot(int $couponId): ?array
    {
        $coupon = Coupon::query()->withTrashed()->find($couponId);

        if (! $coupon instanceof Coupon) {
            return null;
        }

        $categoryIds = $coupon->includedIds('coupon_categories');
        $brandIds = $coupon->includedIds('coupon_brands');
        $productIds = $coupon->includedIds('coupon_products');
        $names = $this->catalog->names($categoryIds, $brandIds, $productIds);

        return [
            'code' => $coupon->getCode(),
            'type' => $coupon->getType()->value,
            'value' => $coupon->getValue(),
            'max_discount' => $coupon->getMaxDiscount(),
            'min_order_amount' => $coupon->getMinOrderAmount(),
            'applies_to_sale_items' => $coupon->appliesToSaleItems(),
            'first_order_only' => $coupon->isFirstOrderOnly(),
            'category_ids' => $categoryIds,
            'brand_ids' => $brandIds,
            'product_ids' => $productIds,
            'category_names' => $names['categories'],
            'brand_names' => $names['brands'],
            'product_names' => $names['products'],
        ];
    }
}
