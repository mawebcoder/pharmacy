<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Payments (roadmap D7, S23, S36)
|--------------------------------------------------------------------------
|
| «gateway» picks the PaymentGateway: «zarinpal» (S36), or «fake» (local and staging) which offers pay / fail buttons
| and works only while «fake_enabled» is on, so production can never take fake payments. An order waits for its
| payment «pending_expiry_minutes»; its payment link and coupon reservation last as long.
|
| Zarinpal (D7, owner 2026-11-18): the sandbox locally (any callback domain, no real money), the real gateway on the
| hutana.ir server, whose callback domain is the one registered with Zarinpal (else error −14). The merchant id and
| every address live only in .env.
|
| Zibal (owner, 2026-12-18) replaces Zarinpal, in lazy mode: Zibal holds the money until we verify it and returns it
| to the card when we do not within 20 minutes. Locally the merchant «zibal» is Zibal's test account; production must
| set its own (ZIBAL_MERCHANT), and its callback domain is the one registered in the Zibal panel (else result 106).
|
*/

return [
    // Before launch (owner, 2026-12-12): false closes the storefront checkout (/checkout/address, /checkout and placing
    // an order); the cart offers the waiting list instead. Orders staff place in the panel and their payment links
    // still work. Closed unless CHECKOUT_ENABLED=true is set (owner, 2026-12-12).
    'checkout_enabled' => (bool) env('CHECKOUT_ENABLED', false),

    // «zibal», «zarinpal» or «fake».
    'gateway' => env('PAYMENT_GATEWAY', 'fake'),

    'fake_enabled' => (bool) env('PAYMENT_FAKE_ENABLED', false),

    // 15 minutes (owner, 2026-12-18), for site orders and orders staff place in the panel alike; not set from .env.
    // Zibal takes no expiry with a request, so a payment finished after it is never verified and Zibal returns the money.
    'pending_expiry_minutes' => 15,

    // The unpaid-order reminder SMS (owner, 2026-12-29): a site order still unpaid «after_minutes» after it was placed
    // gets its payment link once, while at least «min_left_minutes» of its window remain. A customer who went to the
    // gateway less than «gateway_minutes» ago and has not come back is taken to be on the bank's page, so they get
    // no SMS until then.
    'reminder' => [
        'after_minutes' => 5,
        'gateway_minutes' => 8,
        'min_left_minutes' => 3,
    ],

    'zarinpal' => [
        'merchant_id' => env('ZARINPAL_MERCHANT_ID'),
        'sandbox' => (bool) env('ZARINPAL_SANDBOX', true),
        'base_url' => env('ZARINPAL_BASE_URL', 'https://payment.zarinpal.com'),
        'sandbox_base_url' => env('ZARINPAL_SANDBOX_BASE_URL', 'https://sandbox.zarinpal.com'),
        // Where Zarinpal sends the customer back; null means this site's «payments.callback» route.
        'callback_url' => env('ZARINPAL_CALLBACK_URL'),
        // Rial, always sent explicitly (D7.2).
        'currency' => env('ZARINPAL_CURRENCY', 'IRR'),
        'timeout_seconds' => (int) env('ZARINPAL_TIMEOUT_SECONDS', 15),
        // Pending payments Zarinpal took money for but nobody verified (the customer closed the browser), asked for
        // every this many minutes.
        'reconcile_every_minutes' => 10,
    ],

    'zibal' => [
        'merchant' => env('ZIBAL_MERCHANT', 'zibal'),
        'base_url' => env('ZIBAL_BASE_URL', 'https://gateway.zibal.ir'),
        // Where Zibal sends the customer back (GET) and posts its lazy webhook (POST); null means this site's
        // «payments.callback» route.
        'callback_url' => env('ZIBAL_CALLBACK_URL'),
        'timeout_seconds' => (int) env('ZIBAL_TIMEOUT_SECONDS', 15),
        // Zibal's platform API (help.zibal.ir/platform), for refunds: a payment Zibal verified that the order must not
        // keep (a second payment, or one past its window) is sent back by the system (owner, 2026-12-25). Needs an
        // API token with refund access, the server's IP registered in Zibal's panel and the connected corporate
        // banking account («بانکداری شرکتی») the refund is paid from.
        // Off until Zibal's refund API is set up (owner, 2026-12-25): a verified payment the order must not keep is
        // then only logged and closed, not refunded.
        'refund_enabled' => (bool) env('ZIBAL_REFUND_ENABLED', false),
        'api_base_url' => env('ZIBAL_API_BASE_URL', 'https://api.zibal.ir'),
        'api_token' => env('ZIBAL_API_TOKEN'),
        'refund_account_id' => env('ZIBAL_REFUND_ACCOUNT_ID'),
    ],
];
