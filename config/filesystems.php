<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    | Spreadsheet imports (prices, synonyms) stay on the server's own disk while images may go to S3 (owner,
    | 2026-11-28). App\Modules\Shared\Support\ImportFiles.
    */
    'imports_disk' => env('IMPORTS_DISK', 'local'),

    /*
    | Price import files (owner, 2026-12-18): every uploaded price CSV is kept for the record on PRICE_IMPORTS_DISK, or
    | else the default disk (the object storage in production); written private, since the bucket itself is public.
    | App\Modules\Pricing\Actions\KeepPriceImportFile.
    */
    'price_imports_disk' => env('PRICE_IMPORTS_DISK') ?: env('FILESYSTEM_DISK', 'local'),

    /*
    | «فضای ذخیره‌سازی» in the admin panel's «محتوا» (owner, 2026-12-13): the image disk's size and object count, measured
    | hourly, and the ArvanCloud panel page of the bucket the card opens when set. App\Modules\Media\Queries\ObjectStorageUsage.
    */
    'object_storage_panel_url' => env('ARVAN_STORAGE_PANEL_URL'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => rtrim((string) env('APP_URL', 'http://localhost'), '/').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // Generated image sizes (roadmap D8, D14): public, cached forever (content hash in the path).
        // Served by nginx under /storage/media locally; production uses the "cdn" disk instead.
        'media' => [
            'driver' => 'local',
            'root' => storage_path('app/public/media'),
            'url' => rtrim((string) env('APP_URL', 'http://localhost'), '/').'/storage/media',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // ArvanCloud Object Storage (S3-compatible) behind the ArvanCloud CDN (AWS_URL), the default disk in production:
        // image originals, generated sizes and page images. Public, so visitors load images straight from the CDN
        // (owner, 2026-11-28: the whole bucket is public).
        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'visibility' => 'public',
            'throw' => true,
            'report' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
