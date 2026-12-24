{{-- «اصلاح سبد خرید»: the way back to the cart from a checkout message the customer settles there. <x-checkout::cart-link /> --}}
<a href="{{ route('cart') }}" wire:navigate class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-card bg-primary-700 px-4 text-sm font-bold text-white hover:bg-primary-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700" data-test="checkout-cart-link">
    <x-heroicon-s-shopping-cart class="size-4" />
    اصلاح سبد خرید
</a>
