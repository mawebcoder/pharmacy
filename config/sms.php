<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| SMS (roadmap D11.6)
|--------------------------------------------------------------------------
|
| SMS go through the provider named here (App\Modules\Notifications\Enums\SmsProvider): «melipayamak» or «kavenegar»;
| each provider has its own block with credentials and template key => pattern id (Kavenegar: template name). With «pretend» on (the default, for local and testing)
| nothing is sent: the message goes to the application log and sms_logs marks it as a pretend send.
|
*/

return [
    'provider' => env('SMS_PROVIDER', 'melipayamak'),

    'pretend' => (bool) env('SMS_PRETEND', true),

    // Super admins are alerted in the admin panel when the provider's credit falls below this (rial; checked daily at
    // 09:00 Tehran time) or a send is refused for lack of credit, at most once an hour (S37). The provider, credentials,
    // patterns and this threshold can be set in the admin («تنظیمات پیامک»), which wins over .env.
    'low_credit_below' => (int) env('SMS_LOW_CREDIT_BELOW', 1_000_000),

    // «ارسال سفارش» also carries a link to the customer's order page, where the invoice is (owner, 2026-12-19), as its
    // fourth variable. Turn it on only once the provider's pattern has that variable, or the send is refused.
    'order_link_in_shipped' => (bool) env('SMS_ORDER_LINK_IN_SHIPPED', false),

    'providers' => [
        'melipayamak' => [
            'username' => env('MELIPAYAMAK_USERNAME'),
            // The panel's API key, sent as "password" (the plain password is refused with −110).
            'api_key' => env('MELIPAYAMAK_API_KEY'),
            'base_url' => env('MELIPAYAMAK_BASE_URL', 'https://rest.payamak-panel.com'),
            // SendByBaseNumber (pattern SMS on the shared service line).
            'send_pattern_path' => env('MELIPAYAMAK_SEND_PATTERN_PATH', '/api/SendSMS/BaseServiceNumber'),
            // GetCredit2 (the panel's remaining credit in rial, as the panel shows it, for the dashboard and the daily
            // check). GetCredit is not used: it counts SMS, not rial.
            'credit_rial_path' => env('MELIPAYAMAK_CREDIT_RIAL_PATH', '/api/SendSMS/GetCredit2'),
            // The panel's «خرید اعتبار» page, linked from «اعتبار پیامک» and the low-credit alert.
            'charge_url' => env('MELIPAYAMAK_CHARGE_URL', 'https://login.melipayamak.com/?module=BuyCredit'),
            // Seconds to open the connection, then for the whole request. A failed connection or a 5xx answer is
            // tried again «retries» times in all, «retry_sleep_ms» apart; SendSmsJob then retries with its backoff.
            'connect_timeout_seconds' => (int) env('MELIPAYAMAK_CONNECT_TIMEOUT_SECONDS', 3),
            'timeout_seconds' => (int) env('MELIPAYAMAK_TIMEOUT_SECONDS', 8),
            'retries' => (int) env('MELIPAYAMAK_RETRIES', 3),
            'retry_sleep_ms' => (int) env('MELIPAYAMAK_RETRY_SLEEP_MS', 300),

            // Template key => pattern bodyId approved in the Melli Payamak panel. S37 adds the order templates.
            'patterns' => [
                'otp' => env('MELIPAYAMAK_PATTERN_OTP'),
                'order_paid' => env('MELIPAYAMAK_PATTERN_ORDER_PAID'),
                'order_on_the_way' => env('MELIPAYAMAK_PATTERN_ORDER_SHIPPED'),
                'order_cancelled' => env('MELIPAYAMAK_PATTERN_ORDER_CANCELLED'),
                'order_return' => env('MELIPAYAMAK_PATTERN_ORDER_RETURN'),
                'return_requested' => env('MELIPAYAMAK_PATTERN_RETURN_REQUESTED'),
                'new_order' => env('MELIPAYAMAK_PATTERN_NEW_ORDER'),
                'order_payment_link' => env('MELIPAYAMAK_PATTERN_ORDER_PAYMENT_LINK'),
                'refund_paid' => env('MELIPAYAMAK_PATTERN_REFUND_PAID'),
                'stock_back_in_stock' => env('MELIPAYAMAK_PATTERN_STOCK_BACK_IN_STOCK'),
            ],
        ],

        // Kavenegar through its package (kavenegar/php; owner 2026-11-18): template SMS with verify/lookup.
        'kavenegar' => [
            'api_key' => env('KAVENEGAR_API_KEY'),
            // The sender line, for plain messages (template SMS go out on Kavenegar's own service lines).
            'sender' => env('KAVENEGAR_SENDER'),
            'base_url' => env('KAVENEGAR_BASE_URL', 'https://api.kavenegar.com'),

            // Template key => template name approved in the Kavenegar panel; its %token%, %token2%, %token3% take the
            // message's variables in order.
            'patterns' => [
                'otp' => env('KAVENEGAR_TEMPLATE_OTP'),
                'order_paid' => env('KAVENEGAR_TEMPLATE_ORDER_PAID'),
                'order_on_the_way' => env('KAVENEGAR_TEMPLATE_ORDER_ON_THE_WAY'),
                'order_cancelled' => env('KAVENEGAR_TEMPLATE_ORDER_CANCELLED'),
                'order_return' => env('KAVENEGAR_TEMPLATE_ORDER_RETURN'),
                'return_requested' => env('KAVENEGAR_TEMPLATE_RETURN_REQUESTED'),
                'new_order' => env('KAVENEGAR_TEMPLATE_NEW_ORDER'),
                'order_payment_link' => env('KAVENEGAR_TEMPLATE_ORDER_PAYMENT_LINK'),
                'refund_paid' => env('KAVENEGAR_TEMPLATE_REFUND_PAID'),
                'stock_back_in_stock' => env('KAVENEGAR_TEMPLATE_STOCK_BACK_IN_STOCK'),
            ],
        ],
    ],
];
