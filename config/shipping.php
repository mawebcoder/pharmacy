<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Shipping (roadmap D6, D11.3)
|--------------------------------------------------------------------------
|
| Tipax: the OM API (v4; sign-in is only in v3). TIPAX_BASE_URL is the test API (https://omtestapi.tipax.ir) until go-live. Provinces and
| cities come from Tipax (`php artisan tipax:sync-cities`, run on deploy and weekly; decided 2026-11-14 in S20).
| Credentials live only in .env.
|
| Prices (S34, owner 2026-11-18): Tipax direct, priced from our own packing; the codes sent with every package are below. The ids for
| packing, contents and pack type come from Tipax's PackingType endpoints ([CONFIRM] with a test call, roadmap D6 note).
|
*/

use App\Modules\Shipping\Enums\TipaxDistributionType;
use App\Modules\Shipping\Enums\TipaxPaymentType;
use App\Modules\Shipping\Enums\TipaxPickupType;
use App\Modules\Shipping\Enums\TipaxPriceUnit;

return [
    'tipax' => [
        'enabled' => (bool) env('TIPAX_ENABLED', true),
        // Sent as a query parameter on the callback addresses Tipax calls after a registration (S35).
        'webhook_secret' => env('TIPAX_WEBHOOK_SECRET'),
        'base_url' => env('TIPAX_BASE_URL', 'https://omtestapi.tipax.ir'),
        'username' => env('TIPAX_USERNAME'),
        'password' => env('TIPAX_PASSWORD'),
        'api_key' => env('TIPAX_API_KEY'),
        'connect_timeout_seconds' => 5,
        'timeout_seconds' => (int) env('TIPAX_TIMEOUT_SECONDS', 10),
        'retries' => 2,
        'retry_sleep_ms' => 500,
        // Checkout waits on prices, so they get a shorter timeout and no retry; the flat rate stands in on failure.
        'pricing_timeout_seconds' => (int) env('TIPAX_PRICING_TIMEOUT_SECONDS', 5),
        'paths' => [
            'token' => env('TIPAX_PATH_TOKEN', '/api/OM/v3/Account/token'),
            'cities' => env('TIPAX_PATH_CITIES', '/api/OM/v4/Cities/plusstate'),
            'branch_cities' => env('TIPAX_PATH_BRANCH_CITIES', '/api/OM/v4/Cities/BranchCities'),
            'pricing' => env('TIPAX_PATH_PRICING', '/api/OM/v4/Pricing'),
            'services_between_cities' => env('TIPAX_PATH_SERVICES_BETWEEN_CITIES', '/api/OM/v4/Pricing/GetServicesBetweenCities'),
            'customer' => env('TIPAX_PATH_CUSTOMER', '/api/OM/v4/Customers'),
            'wallet' => env('TIPAX_PATH_WALLET', '/api/OM/v4/Customers/Wallet'),
            'services' => env('TIPAX_PATH_SERVICES', '/api/OM/v4/Pricing/GetServicesList'),
            'pack_types' => env('TIPAX_PATH_PACK_TYPES', '/api/OM/v4/PackingType/GetPackTypes'),
            'packing_types' => env('TIPAX_PATH_PACKING_TYPES', '/api/OM/v4/PackingType/GetPackingTypes'),
            'packaging_contents' => env('TIPAX_PATH_PACKAGING_CONTENTS', '/api/OM/v4/PackingType/GetPackagingContents'),
            // The tracking code goes at the end.
            'brief_tracking' => env('TIPAX_PATH_BRIEF_TRACKING', '/api/OM/v4/Tracking/BriefTracking'),
            'register_order' => env('TIPAX_PATH_REGISTER_ORDER', '/api/OM/v4/OmOrder'),
            // The tracking code goes at the end (S27: cancelling a return's pickup).
            'cancel_parcel' => env('TIPAX_PATH_CANCEL_PARCEL', '/api/OM/v4/Parcels/Cancel'),
            'track_by_codes' => env('TIPAX_PATH_TRACK_BY_CODES', '/api/OM/v4/Tracking/ByTrackingCode'),
            // The account's balance and latest financial documents, for the admin dashboard.
            'remain' => env('TIPAX_PATH_REMAIN', '/api/OM/v4/Customers/Remain'),
            'financial_documents' => env('TIPAX_PATH_FINANCIAL_DOCUMENTS', '/api/OM/v4/Financial/GetDocuments'),
            'sum_total_amount' => env('TIPAX_PATH_SUM_TOTAL_AMOUNT', '/api/OM/v4/Parcels/GetSumTotalAmountByTrackingCodes'),
            // The tracking code goes at the end.
            'price_detail' => env('TIPAX_PATH_PRICE_DETAIL', '/api/OM/v4/Parcels/GetPriceDetailByTrackingCode'),
            'tickets' => env('TIPAX_PATH_TICKETS', '/api/OM/v4/Ticketing'),
            'orders_full_list' => env('TIPAX_PATH_ORDERS_FULL_LIST', '/api/OM/v4/OmOrder/OmGetFullList'),
            'ready_for_pickup' => env('TIPAX_PATH_READY_FOR_PICKUP', '/api/OM/v4/Parcels/GetReadyForPickupList'),
        ],
        // The admin dashboard (owner, 2026-12-12): super admins are alerted when the Tipax wallet is below this (rial),
        // and «کیف پول تیپاکس» links to the panel page that charges it when set.
        'dashboard' => [
            'low_wallet_below' => (int) env('TIPAX_LOW_WALLET_BELOW', 5_000_000),
            'wallet_charge_url' => env('TIPAX_WALLET_CHARGE_URL'),
            // A parcel waiting for pickup, or on the way, longer than this many days is marked stuck.
            'stuck_pickup_days' => (int) env('TIPAX_STUCK_PICKUP_DAYS', 2),
            'stuck_transit_days' => (int) env('TIPAX_STUCK_TRANSIT_DAYS', 7),
        ],
        'pricing' => [
            // A TipaxPaymentType value: 10 prepaid by the sender (D6.6).
            'payment_type' => (int) env('TIPAX_DEFAULT_PAYMENT_TYPE', TipaxPaymentType::SenderPrepaid->value),
            // A TipaxPickupType value: 20 we drop parcels at a Tipax branch (owner, 2026-11-18); 10 Tipax collects from us.
            'pickup_type' => (int) env('TIPAX_DEFAULT_PICKUP_TYPE', TipaxPickupType::DroppedAtBranch->value),
            // A TipaxDistributionType value: 10 delivered to the receiver's address; 20 collected at a branch.
            'distribution_type' => (int) env('TIPAX_DEFAULT_DISTRIBUTION_TYPE', TipaxDistributionType::ToReceiverAddress->value),
            // Ids from Tipax's PackingType endpoints (read 2026-11-18); contents and packings belong to a pack type.
            // 504 «نیاز به بسته‌بندی ندارد» of pack type 20 «بسته» (1–30 kg): we pack in our own boxes.
            'packing_id' => (int) env('TIPAX_PACKING_ID', 504),
            'pack_type' => (int) env('TIPAX_PACK_TYPE', 20),
            // 9 «عمومی» and 1 «مایعات-شکستنی» of pack type 20 (it has no «آرایشی، بهداشتی» content).
            'content_general_id' => (int) env('TIPAX_CONTENT_GENERAL_ID', 9),
            'content_liquid_id' => (int) env('TIPAX_CONTENT_LIQUID_ID', 1),
            // Tipax prices a package from this weight up (kg); lighter parcels are sent as this.
            'min_weight_kg' => 1.0,
            // A TipaxPriceUnit value: what `finalPrice` is in, 'rial' or 'toman'.
            'price_unit' => env('TIPAX_PRICE_UNIT', TipaxPriceUnit::Rial->value),
            // Sizes sent for a parcel no box takes (staff pack it by hand); its price is marked an estimate.
            'unboxed_size_cm' => 30,
        ],
    ],

    'pricing' => [
        // How long a route and packing keeps its prices (minutes).
        'cache_minutes' => (int) env('TIPAX_QUOTE_TTL_MINUTES', 20),
        // The services on a route and their delivery times change rarely (hours).
        'services_cache_hours' => 24,
        // Shown prices are rounded up to this many rial (1,000 toman).
        'round_up_to_rial' => 10_000,
        // A parcel's status on the order page is asked from Tipax at most this often (minutes; owner, 2026-11-19).
        'tracking_refresh_minutes' => 60,
    ],
];
