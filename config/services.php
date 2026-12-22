<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    /*
    | Google reCAPTCHA v3 (owner, 2026-11-30): an invisible, score-based check on the public forms bots abuse — the
    | sign-in code request and its resend (paid SMS), «تماس با ما» and «پیگیری سفارش» (App\Modules\Shared\Support\Recaptcha).
    | On only when the admin switches it on in «تنظیمات فروشگاه» and both keys are set. The browser loads the script from
    | www.recaptcha.net, reachable from Iran more often than www.google.com. A score below the threshold is refused; if
    | the server cannot reach Google the form goes through and a warning is logged; a form without a token (the script
    | was blocked) goes through at most «no_token_hourly» times an hour per IP and form.
    */
    'recaptcha' => [
        'site_key' => env('GOOGLE_RECAPTCHA_SITE_KEY'),
        'secret_key' => env('GOOGLE_RECAPTCHA_SECRET_KEY'),
        // 0.0 is surely a bot, 1.0 surely a person; Google suggests 0.5.
        'threshold' => (float) env('GOOGLE_RECAPTCHA_THRESHOLD', 0.5),
        // Hostnames a token may come from; empty means APP_URL's host (with and without «www.»).
        'hostnames' => [],
        'script_url' => 'https://www.recaptcha.net/recaptcha/api.js',
        'verify_url' => 'https://www.google.com/recaptcha/api/siteverify',
        // Seconds to open the connection, then for the whole call; past that the form goes through (fail open).
        'connect_timeout_seconds' => 2,
        'timeout_seconds' => 3,
        'no_token_hourly' => 3,
    ],

    /*
    | Google Search Console (owner, 2026-12-07): read-only search performance, URL inspection and sitemaps for the SEO
    | MCP server's gsc_* tools (hutana-seo-mcp, phase 3). A service account is added as a user of the property; its JSON
    | key stays on the server, given as a file path or as the JSON itself, never in the repo. Without it the tools answer
    | phase_not_enabled. «proxy» is optional, for a server whose own address Google refuses.
    */
    'search_console' => [
        'credentials' => env('GSC_CREDENTIALS'),
        'property' => env('GSC_PROPERTY', 'sc-domain:hutana.ir'),
        'proxy' => env('GSC_PROXY'),
        'cache_minutes' => (int) env('GSC_CACHE_MINUTES', 60),
        // The marketing panel's saved refreshes («بازاریابی»): kept this many days, then pruned.
        'snapshot_retention_days' => (int) env('GSC_SNAPSHOT_RETENTION_DAYS', 90),
        // Pages a refresh asks Google's URL Inspection about (Google allows about 2,000 a day per property).
        'inspection_limit' => (int) env('GSC_INSPECTION_LIMIT', 100),
        'timeout_seconds' => 20,
    ],

    /*
    | Google Analytics 4 (owner, 2026-12-10): read-only reports, the purchase funnel, the events received and the last
    | 30 minutes for the SEO MCP server's ga4_* tools (hutana-seo-mcp, phase 3), on the property G-QKEX48M80L streams
    | into. «property_id» is the property's number (Admin → Property details), not the G- measurement id. The service
    | account is Search Console's unless GA4_CREDENTIALS names another; it is added as a Viewer of the property. Without
    | a property id and a key the tools answer phase_not_enabled. Amounts are toman, sent labelled USD (no rial in GA4).
    */
    /*
    | Google Tag Manager (owner, 2026-12-11): the storefront loads the container (GTM-MSTTDHZP) and pushes each approved
    | GA4 event to its dataLayer (resources/js/components/analytics.js); GA4 (G-QKEX48M80L) is loaded by the container's
    | Google tag, never by a hard-coded gtag. Empty: no snippet, no events. Amounts are toman, sent labelled USD.
    */
    'google_tag_manager' => [
        'container_id' => env('GOOGLE_TAG_MANAGER_ID'),
        // The SEO MCP server's gtm_* tools (Tag Manager API v2): the ids in the container's GTM address
        // (accounts/<account>/containers/<container>/workspaces/<workspace>), and the service account, Search Console's
        // unless GTM_CREDENTIALS names another. It needs Publish on the container. Without the ids the tools answer
        // phase_not_enabled; nothing is created or published without the user's confirmation.
        'account_id' => env('GTM_ACCOUNT_ID'),
        'api_container_id' => env('GTM_CONTAINER_ID'),
        'workspace_id' => env('GTM_WORKSPACE_ID'),
        'credentials' => env('GTM_CREDENTIALS'),
        'proxy' => env('GTM_PROXY'),
        'timeout_seconds' => 20,
        // «کانتینر زنده» in the marketing panel: saved reads of the container are kept this many days (TagManagerSnapshot).
        'snapshot_retention_days' => (int) env('GTM_SNAPSHOT_RETENTION_DAYS', 90),
    ],

    /*
    | PageSpeed Insights and the Chrome UX Report (owner, 2026-12-11): real Chrome users' Core Web Vitals (CrUX, with
    | its weekly history) and Lighthouse lab tests (PageSpeed Insights) for the SEO MCP server's speed_* tools
    | (hutana-page-speed). One free API key from the Google Cloud project, with both APIs enabled. Only hutana.ir's own
    | pages are measured. Without the key the tools answer phase_not_enabled.
    */
    'pagespeed' => [
        'api_key' => env('PAGESPEED_API_KEY'),
        'proxy' => env('PAGESPEED_PROXY'),
        'cache_minutes' => (int) env('PAGESPEED_CACHE_MINUTES', 360),
        'timeout_seconds' => 60,
    ],

    'google_analytics' => [
        'property_id' => env('GA4_PROPERTY_ID'),
        'credentials' => env('GA4_CREDENTIALS'),
        'proxy' => env('GA4_PROXY'),
        'cache_minutes' => (int) env('GA4_CACHE_MINUTES', 60),
        'timeout_seconds' => 20,
        // The marketing panel's GA4 pages: saved refreshes are kept this many days (AnalyticsSnapshot).
        'snapshot_retention_days' => (int) env('GA4_SNAPSHOT_RETENTION_DAYS', 90),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
