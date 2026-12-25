<?php

declare(strict_types=1);

namespace App\Modules\Checkout\Livewire;

use App\Modules\Cart\Data\CartOwnerData;
use App\Modules\Cart\Data\CartSummaryData;
use App\Modules\Cart\Queries\CheckoutCart;
use App\Modules\Identity\Queries\CustomerAddresses;
use App\Modules\Locations\Queries\DeliveryLocations;
use App\Modules\Settings\Queries\StoreSettings;
use App\Modules\Shipping\Support\DeliveryTime;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * «ارسال و تحویل» in the product page's buy box (owner, 2026-12-25), so shipping is no surprise at checkout. The city is
 * the one the shopper picked here (kept in the session, guests too), else the city of the address checkout would use.
 * With a city: its delivery time and approximate shipping price. Without one: both, for Tehran and Karaj and for other
 * cities. The prices are the approximate ones in «تنظیمات فروشگاه», never Tipax's (checkout prices the order); free
 * when the cart with this SKU reaches the free-shipping threshold.
 *
 * @property-read CartSummaryData $cartWithItem
 */
final class ProductDelivery extends Component
{
    public const string CITY_SESSION_KEY = 'delivery.city_id';

    #[Locked]
    public int $variantId;

    #[Locked]
    public ?int $cityId = null;

    public bool $picking = false;

    public ?int $pickProvinceId = null;

    public ?int $pickCityId = null;

    public function mount(CheckoutCart $carts, CustomerAddresses $addresses, DeliveryLocations $locations): void
    {
        $picked = session()->get(self::CITY_SESSION_KEY);
        $owner = CartOwnerData::current();

        if (is_int($picked) && ($locations->place($picked)['is_delivery_enabled'] ?? false) === true) {
            $this->cityId = $picked;
        } elseif ($owner->customerId !== null) {
            $addressId = $addresses->chosenId($owner->customerId, $carts->quantitiesOf($owner)['pickedAddressId']);
            $this->cityId = $addressId === null ? null : $addresses->snapshot($owner->customerId, $addressId)?->cityId;
        }
    }

    #[On('cart-updated')]
    public function refresh(): void
    {
        unset($this->cartWithItem);
    }

    public function startPicking(): void
    {
        $this->picking = true;
        $this->pickProvinceId = null;
        $this->pickCityId = null;
    }

    public function cancelPicking(): void
    {
        $this->picking = false;
    }

    public function updatedPickProvinceId(): void
    {
        $this->pickCityId = null;
    }

    public function updatedPickCityId(DeliveryLocations $locations): void
    {
        if ($this->pickProvinceId === null || $this->pickCityId === null || ! $locations->isDeliveryCity($this->pickProvinceId, $this->pickCityId)) {
            return;
        }

        session()->put(self::CITY_SESSION_KEY, $this->pickCityId);
        $this->cityId = $this->pickCityId;
        $this->picking = false;
    }

    /**
     * The shopper's cart with this SKU (one more when it is not in the cart yet), priced now.
     */
    #[Computed]
    public function cartWithItem(): CartSummaryData
    {
        $carts = app(CheckoutCart::class);
        $quantities = $carts->quantitiesOf(CartOwnerData::current())['quantities'];
        $quantities[$this->variantId] = max(1, $quantities[$this->variantId] ?? 0);

        return $carts->summaryFor($quantities);
    }

    public function render(DeliveryLocations $locations, StoreSettings $settings): View
    {
        $cart = $this->cartWithItem;

        return view('checkout::livewire.product-delivery', [
            'cityName' => $this->cityId === null ? null : $locations->place($this->cityId)['city'] ?? null,
            'cityPrice' => $this->cityId === null ? 0 : (DeliveryTime::isTehranOrKaraj($this->cityId) ? $settings->shippingEstimateTehranKaraj() : $settings->shippingEstimateOtherCities()),
            'tehranKarajPrice' => $settings->shippingEstimateTehranKaraj(),
            'otherCitiesPrice' => $settings->shippingEstimateOtherCities(),
            'freeShipping' => $cart->hasFreeShipping(),
            'freeShippingThreshold' => $cart->freeShippingThreshold,
            'remainingForFreeShipping' => $cart->remainingForFreeShipping(),
            'provinces' => $this->picking ? $locations->provinces() : [],
            'cities' => $this->picking ? $locations->cities($this->pickProvinceId) : [],
        ]);
    }
}
