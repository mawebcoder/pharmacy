<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Rate limits (owner, 2026-11-30)
|--------------------------------------------------------------------------
|
| Token buckets (App\Modules\Shared\Support\TokenBucket): each visitor has a bucket per limit holding up to «tokens»;
| every request takes one and the bucket refills evenly to full over «seconds». A burst up to «tokens» goes through at
| once, after that one request every seconds/tokens. A visitor is the signed-in customer or admin, else the IP.
| Routes use the «bucket:<name>» middleware; Livewire's update endpoint uses «livewire»; storefront form submits use
| «forms», one bucket per form (ThrottlesForms). Business limits with longer windows (OTP per day, contact messages per
| 10 minutes) stay in their actions.
|
*/

return [
    'limits' => [
        // Every Livewire call, storefront and admin (filters, cart buttons, forms, tables).
        'livewire' => ['tokens' => 120, 'seconds' => 60],
        // Each storefront form: sign-in/sign-up, contact, order tracking, coupon, address, profile, order edit and return.
        'forms' => ['tokens' => 10, 'seconds' => 60],
        'search' => ['tokens' => 60, 'seconds' => 60],
        'cart' => ['tokens' => 120, 'seconds' => 60],
        'payment' => ['tokens' => 30, 'seconds' => 60],
        'account' => ['tokens' => 30, 'seconds' => 60],
        'sitemaps' => ['tokens' => 60, 'seconds' => 60],
        'webhooks' => ['tokens' => 60, 'seconds' => 60],
        // The agent's banner uploads (POST /agent/banners/upload, signed links of content_create_banner).
        'uploads' => ['tokens' => 10, 'seconds' => 60],
        // The apps' /api/v1 (P2), keyed by the Sanctum token's owner, else the IP.
        'api' => ['tokens' => 60, 'seconds' => 60],
    ],
];
