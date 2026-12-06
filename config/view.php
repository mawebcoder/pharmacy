<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Re-check compiled views against their templates
    |--------------------------------------------------------------------------
    |
    | Off in production. Each release lives in its own directory, so its views compile to new files and an old
    | compiled view can never be served for a changed template. With the check on, Blade re-touched compiled views
    | that the deploy user had written, PHP-FPM (www-data) was not allowed to, and every page answered 500
    | (2026-12-06). Local development keeps the check so template edits show at once.
    |
    */

    'check_cache_timestamps' => (bool) env('VIEW_CHECK_CACHE_TIMESTAMPS', env('APP_ENV', 'production') !== 'production'),

];
