<?php

declare(strict_types=1);

namespace App\Modules\Checkout\Livewire;

use App\Modules\Cart\Actions\ApplyCouponAtCheckout;
use App\Modules\Cart\Data\CouponCodeData;
use App\Modules\Cart\Exceptions\CouponRefused;
use App\Modules\Cart\Http\Requests\CouponCodeRequest;
use App\Modules\Cart\Queries\CheckoutCart;
use App\Modules\Checkout\Actions\PlaceOrder;
use App\Modules\Checkout\Data\CheckoutQuoteData;
use App\Modules\Checkout\Data\PlaceOrderData;
use App\Modules\Checkout\Exceptions\CheckoutRefused;
use App\Modules\Checkout\Http\Requests\OfficialInvoiceRequest;
use App\Modules\Checkout\Queries\CheckoutQuote;
use App\Modules\Identity\Data\AddressSnapshotData;
use App\Modules\Orders\Data\OfficialInvoiceData;
use App\Modules\Shared\Livewire\Concerns\SendsAnalyticsEvents;
use App\Modules\Shared\Livewire\Concerns\ThrottlesForms;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Checkout step 2, «بازبینی و پرداخت» (roadmap B9.7, D13.4, S23). Everything is worked out on the fly from the cart
 * now and nothing is written until «پرداخت»: the address (picked, else default; «تغییر» goes back), the estimated
 * shipping price (S34), the items, the coupon (applied codes are only logged), the totals. «پرداخت» runs PlaceOrder,
 * which checks it all again and creates the order; then the customer goes to the gateway. GA4 (owner, 2026-12-11):
 * begin_checkout on opening, apply_coupon when a code is accepted, add_payment_info when the order is placed.
 */
final class CheckoutPage extends Component
{
    use SendsAnalyticsEvents;
    use ThrottlesForms;

    public const string COUPON_SESSION_KEY = 'checkout.coupon_code';

    public string $couponInput = '';

    public string $note = '';

    /** «فاکتور رسمی می‌خواهم» (owner, 2026-12-19): the invoice is digital unless a company asks for an official one. */
    public bool $wantsOfficialInvoice = false;

    /** @var array{legal_name: string, national_id: string, economic_code: string, phone: string} */
    public array $officialInvoice = ['legal_name' => '', 'national_id' => '', 'economic_code' => '', 'phone' => ''];

    /** Why the last «پرداخت» did not go through (prices, stock, coupon or address changed). */
    #[Locked]
    public ?string $notice = null;

    /** Whether that refusal is settled in the cart, so the notice links back to it. */
    #[Locked]
    public bool $noticeNeedsCart = false;

    /** The total shown on this render, which «پرداخت» must still match. */
    #[Locked]
    public int $shownTotal = 0;

    public function mount(CheckoutQuote $quotes): void
    {
        $quote = $quotes->forCustomer($this->customerId(), null);

        // Before launch the cart shows the waiting list instead (payments.checkout_enabled).
        if (! config('payments.checkout_enabled') || ! $quote instanceof CheckoutQuoteData || $quote->cart->isEmpty()) {
            $this->redirectRoute('cart', navigate: true);
        } elseif (! $quote->address instanceof AddressSnapshotData) {
            $this->redirectRoute('checkout.address', navigate: true);
        } else {
            $this->sendAnalyticsEvent('begin_checkout', $quote->analyticsParams());
        }
    }

    public function applyCoupon(ApplyCouponAtCheckout $applyCoupon, CheckoutQuote $quotes): void
    {
        $this->resetErrorBag('couponInput');

        if (! $this->passesFormThrottle('coupon', 'couponInput')) {
            return;
        }

        $this->couponInput = CouponCodeData::normalize($this->couponInput);
        $messages = [];

        foreach (CouponCodeRequest::validationMessages() as $rule => $message) {
            $messages[str_replace('code.', 'couponInput.', $rule)] = $message;
        }

        $this->validate(['couponInput' => CouponCodeRequest::baseRules()['code']], $messages);

        $quote = $quotes->forCustomer($this->customerId(), null);

        if (! $quote instanceof CheckoutQuoteData) {
            return;
        }

        try {
            $applied = $applyCoupon(CouponCodeData::fromArray(['cart_id' => $quote->cartId, 'code' => $this->couponInput, 'customer_id' => $this->customerId()]));
        } catch (CouponRefused $refused) {
            $this->addError('couponInput', $refused->getMessage());

            return;
        }

        session()->put(self::COUPON_SESSION_KEY, $applied->code);
        $this->couponInput = '';
        $this->sendAnalyticsEvent('apply_coupon', ['coupon' => $applied->code]);
    }

    public function removeCoupon(): void
    {
        session()->forget(self::COUPON_SESSION_KEY);
    }

    /**
     * Places the order and sends the customer to the gateway (or the result page). Returns whether it redirected, so
     * the «پرداخت» button (payButton) stays disabled until the next page opens and is freed after a refusal.
     */
    public function pay(PlaceOrder $placeOrder, CheckoutQuote $quotes): bool
    {
        $this->notice = null;
        $this->noticeNeedsCart = false;
        $this->validate(['note' => ['nullable', 'string', 'max:500']]);
        $officialInvoice = $this->validatedOfficialInvoice();
        $quote = $quotes->forCustomer($this->customerId(), $this->couponCode());

        try {
            $placed = $placeOrder(new PlaceOrderData(
                customerId: $this->customerId(),
                couponCode: $this->couponCode(),
                shownTotal: $this->shownTotal,
                customerNote: trim($this->note) === '' ? null : trim($this->note),
                officialInvoice: $officialInvoice,
            ));
        } catch (CheckoutRefused $refused) {
            $this->notice = $refused->getMessage();
            $this->noticeNeedsCart = $refused->needsCartUpdate();
            // The notice sits at the top of the page, often far above «پرداخت».
            $this->dispatch('reveal-alert');

            return false;
        }

        session()->forget(self::COUPON_SESSION_KEY);
        $this->dispatch('cart-updated', items: [], limits: [], count: 0, total: 0);

        if ($quote instanceof CheckoutQuoteData) {
            $this->sendAnalyticsEvent('add_payment_info', [...$quote->analyticsParams(), 'payment_type' => $placed->paymentUrl === null ? 'none' : 'gateway']);
        }

        if ($placed->paymentUrl !== null) {
            $this->redirect($placed->paymentUrl);

            return true;
        }

        $this->redirectRoute('checkout.result', $placed->orderId);

        return true;
    }

    /**
     * With no coupon applied, the coupons assigned to the customer are offered too; a tap only fills the field
     * (owner, 2026-12-02).
     */
    public function render(CheckoutQuote $quotes, CheckoutCart $carts): View
    {
        $quote = $quotes->forCustomer($this->customerId(), $this->couponCode());
        $this->shownTotal = $quote?->total() ?? 0;

        return view('checkout::livewire.checkout-page', [
            'quote' => $quote,
            'assignedCoupons' => $quote?->coupon === null ? $carts->assignedCoupons($this->customerId()) : [],
        ])->title('بازبینی و پرداخت');
    }

    /**
     * The official invoice's details when asked for, checked with the same rules as OfficialInvoiceRequest.
     */
    private function validatedOfficialInvoice(): ?OfficialInvoiceData
    {
        if (! $this->wantsOfficialInvoice) {
            return null;
        }

        $this->officialInvoice = array_map(fn (?string $value): string => (string) $value, OfficialInvoiceRequest::normalized($this->officialInvoice));
        $rules = [];
        $messages = [];

        foreach (OfficialInvoiceRequest::baseRules() as $field => $fieldRules) {
            $rules['officialInvoice.'.$field] = $fieldRules;
        }

        foreach (OfficialInvoiceRequest::validationMessages() as $rule => $message) {
            $messages['officialInvoice.'.$rule] = $message;
        }

        $this->validate($rules, $messages);

        return OfficialInvoiceData::fromArray($this->officialInvoice);
    }

    private function couponCode(): ?string
    {
        $code = session(self::COUPON_SESSION_KEY);

        return is_string($code) && $code !== '' ? $code : null;
    }

    private function customerId(): int
    {
        return (int) auth('customer')->user()?->getAuthIdentifier();
    }
}
