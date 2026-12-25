<?php

declare(strict_types=1);

use Illuminate\Support\Str;

return [

    /*
    |--------------------------------------------------------------------------
    | Horizon Name
    |--------------------------------------------------------------------------
    |
    | This name appears in notifications and in the Horizon UI. Unique names
    | can be useful while running multiple instances of Horizon within an
    | application, allowing you to identify the Horizon you're viewing.
    |
    */

    'name' => env('HORIZON_NAME'),

    /*
    |--------------------------------------------------------------------------
    | Horizon Domain
    |--------------------------------------------------------------------------
    |
    | This is the subdomain where Horizon will be accessible from. If this
    | setting is null, Horizon will reside under the same domain as the
    | application. Otherwise, this value will serve as the subdomain.
    |
    */

    'domain' => env('HORIZON_DOMAIN'),

    /*
    |--------------------------------------------------------------------------
    | Horizon Path
    |--------------------------------------------------------------------------
    |
    | This is the URI path where Horizon will be accessible from. Feel free
    | to change this path to anything you like. Note that the URI will not
    | affect the paths of its internal API that aren't exposed to users.
    |
    */

    'path' => env('HORIZON_PATH', 'horizon'),

    /*
    |--------------------------------------------------------------------------
    | Horizon Redis Connection
    |--------------------------------------------------------------------------
    |
    | This is the name of the Redis connection where Horizon will store the
    | meta information required for it to function. It includes the list
    | of supervisors, failed jobs, job metrics, and other information.
    |
    */

    'use' => 'default',

    /*
    |--------------------------------------------------------------------------
    | Horizon Redis Prefix
    |--------------------------------------------------------------------------
    |
    | This prefix will be used when storing all Horizon data in Redis. You
    | may modify the prefix when you are running multiple installations
    | of Horizon on the same server so that they don't have problems.
    |
    */

    'prefix' => env(
        'HORIZON_PREFIX',
        Str::slug((string) env('APP_NAME', 'laravel'), '_').'_horizon:'
    ),

    /*
    |--------------------------------------------------------------------------
    | Horizon Route Middleware
    |--------------------------------------------------------------------------
    |
    | These middleware will get attached onto each Horizon route, giving you
    | the chance to add your own middleware to this list or change any of
    | the existing middleware. Or, you can simply stick with this list.
    |
    */

    'middleware' => ['web'],

    /*
    |--------------------------------------------------------------------------
    | Queue Wait Time Thresholds
    |--------------------------------------------------------------------------
    |
    | This option allows you to configure when the LongWaitDetected event
    | will be fired. Every connection / queue combination may have its
    | own, unique threshold (in seconds) before this event is fired.
    |
    */

    'waits' => [
        'redis:sms' => 30,
        'redis:default' => 60,
    ],

    /*
    |--------------------------------------------------------------------------
    | Job Trimming Times
    |--------------------------------------------------------------------------
    |
    | Here you can configure for how long (in minutes) you desire Horizon to
    | persist the recent and failed jobs. Typically, recent jobs are kept
    | for one hour while all failed jobs are stored for an entire week.
    |
    */

    'trim' => [
        'recent' => 60,
        'pending' => 60,
        'completed' => 60,
        'recent_failed' => 10080,
        'failed' => 10080,
        'monitored' => 10080,
    ],

    /*
    |--------------------------------------------------------------------------
    | Silenced Jobs
    |--------------------------------------------------------------------------
    |
    | Silencing a job will instruct Horizon to not place the job in the list
    | of completed jobs within the Horizon dashboard. This setting may be
    | used to fully remove any noisy jobs from the completed jobs list.
    |
    */

    'silenced' => [
        // App\Jobs\ExampleJob::class,
    ],

    'silenced_tags' => [
        // 'notifications',
    ],

    /*
    |--------------------------------------------------------------------------
    | Metrics
    |--------------------------------------------------------------------------
    |
    | Here you can configure how many snapshots should be kept to display in
    | the metrics graph. This will get used in combination with Horizon's
    | `horizon:snapshot` schedule to define how long to retain metrics.
    |
    */

    'metrics' => [
        'trim_snapshots' => [
            'job' => 24,
            'queue' => 24,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Fast Termination
    |--------------------------------------------------------------------------
    |
    | When this option is enabled, Horizon's "terminate" command will not
    | wait on all of the workers to terminate unless the --wait option
    | is provided. Fast termination can shorten deployment delay by
    | allowing a new instance of Horizon to start while the last
    | instance will continue to terminate each of its workers.
    |
    */

    'fast_termination' => false,

    /*
    |--------------------------------------------------------------------------
    | Memory Limit (MB)
    |--------------------------------------------------------------------------
    |
    | This value describes the maximum amount of memory the Horizon master
    | supervisor may consume before it is terminated and restarted. For
    | configuring these limits on your workers, see the next section.
    |
    */

    // The master process boots the whole app (~66 MB by 2026-11-19); at 64 it exited at once and nothing was processed.
    'memory_limit' => (int) env('HORIZON_MEMORY_LIMIT', 256),

    /*
    |--------------------------------------------------------------------------
    | Queue Worker Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may define the queue worker settings used by your application
    | in all environments. These supervisors and settings handle all your
    | queued jobs and will be provisioned by Horizon during deployment.
    |
    */

    // Two workers, one process each, sized for the server (2 GB RAM, 2 cores, ~450 MB free on 2026-12-25): each
    // supervisor adds two PHP processes of about 80 MB (the supervisor and its worker), so a third is not worth it. A
    // worker takes its queues in the order listed but never stops a running job for a higher one, so anything slow
    // goes to the heavy worker. Jobs that set their own tries keep them. "memory" is when a worker restarts after a job
    // (PHP's own memory_limit is 256 MB), so a big job does not leave its memory held; maxJobs and maxTime restart them
    // now and then to clear slow growth. A job's timeout stays under its worker's and under its connection's
    // retry_after ("redis" 330 s, "redis-long" 3660 s, config/queue.php).
    'defaults' => [
        // Short jobs, up to 5 minutes. "sms" first, so sign-in codes wait at most for the short job already running
        // (roadmap D11.6, S19). One process, so a SKU's price records are written in order ("pricing", D3.2, D9) and a
        // product's updates reach Meilisearch in order ("search", S12): parallel workers let an older snapshot
        // overwrite a newer one (S14). Never give it more processes or balancing.
        'supervisor-1' => [
            'connection' => 'redis',
            'queue' => ['sms', 'default', 'pricing', 'search'],
            'balance' => false,
            'maxProcesses' => 1,
            'maxTime' => 3600,
            'maxJobs' => 1000,
            'memory' => 128,
            'tries' => 3,
            'timeout' => 300,
            'nice' => 0,
            // Keep working in maintenance mode (owner, 2026-11-28): sign-in codes, payments and search updates go on.
            'force' => true,
        ],

        // Slow jobs, one at a time, up to 30 minutes: image processing (AVIF encoding, S09), catalog imports (reading
        // the file, then chunks of about 100 rows with their image downloads; one process, so chunks never create the
        // same brand or category twice), supplier price imports (D9, S18), the marketing panel's Search Console
        // refreshes ("reports": one URL Inspection request per page), exports (the chunks and the file built from
        // them: an exporter's getJobQueue() returns "exports") and the nightly Tipax checks and storage measuring
        // ("maintenance"). On "redis-long", so a job past 330 s is not handed out again.
        'supervisor-heavy' => [
            'connection' => 'redis-long',
            'queue' => ['media', 'catalog-import', 'price-import', 'exports', 'reports', 'maintenance'],
            'balance' => false,
            'maxProcesses' => 1,
            'maxTime' => 3600,
            'maxJobs' => 1000,
            'memory' => 192,
            'tries' => 1,
            'timeout' => 1800,
            // Lower CPU priority: on one core, page loads and the short jobs come first.
            'nice' => 10,
            'force' => true,
        ],
    ],

    'environments' => [
        'production' => [],

        'local' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | File Watcher Configuration
    |--------------------------------------------------------------------------
    |
    | The following list of directories and files will be watched when using
    | the `horizon:listen` command. Whenever any directories or files are
    | changed, Horizon will automatically restart to apply all changes.
    |
    */

    'watch' => [
        'app',
        'bootstrap',
        'config/**/*.php',
        'database/**/*.php',
        'public/**/*.php',
        'resources/**/*.php',
        'routes',
        'composer.lock',
        'composer.json',
        '.env',
    ],
];
