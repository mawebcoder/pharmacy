<?php

declare(strict_types=1);

namespace App\Modules\Shared\Http\Middleware;

use App\Modules\Shared\Support\TokenBucket;
use Closure;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * «bucket:<limit>» on a route (owner, 2026-11-30): the visitor's token bucket for that limit in config/rate-limits.php
 * (TokenBucket). An empty bucket answers 429 with Retry-After; JSON callers get JSON, pages the 429 error page.
 */
final readonly class ThrottleWithTokenBucket
{
    public function __construct(private TokenBucket $buckets) {}

    public function handle(Request $request, Closure $next, string $limit): Response
    {
        $retryAfter = $this->buckets->hit($limit, $request);

        if ($retryAfter !== null) {
            throw new ThrottleRequestsException('Too Many Attempts.', headers: ['Retry-After' => (string) $retryAfter]);
        }

        return $next($request);
    }
}
