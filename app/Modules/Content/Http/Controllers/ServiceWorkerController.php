<?php

declare(strict_types=1);

namespace App\Modules\Content\Http\Controllers;

use App\Modules\Content\Support\ServiceWorker;
use Illuminate\Http\Response;

/**
 * /sw.js, the storefront's service worker. Browsers check it for a new version on their own, so it is never cached.
 */
final class ServiceWorkerController
{
    public function __invoke(): Response
    {
        return response(ServiceWorker::script(), 200, [
            'Content-Type' => 'text/javascript; charset=UTF-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }
}
