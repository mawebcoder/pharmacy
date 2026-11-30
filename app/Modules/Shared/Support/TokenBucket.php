<?php

declare(strict_types=1);

namespace App\Modules\Shared\Support;

use Illuminate\Cache\RedisStore;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Request;
use Illuminate\Redis\Connections\PhpRedisConnection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

/**
 * Token-bucket rate limiting (config/rate-limits.php; owner, 2026-11-30): a bucket holds up to «tokens», each request
 * takes one, and it refills evenly to full over «seconds», so a short burst goes through and the average stays capped.
 * On Redis (production) one Lua script reads, refills and takes atomically; other cache stores (array in tests) do the
 * same under a cache lock. A bucket is kept for one full refill after its last use. No state on the object (Octane-safe).
 */
final class TokenBucket
{
    private const string LUA = <<<'LUA'
        local bucket = redis.call('HMGET', KEYS[1], 'tokens', 'at')
        local capacity = tonumber(ARGV[1])
        local per_ms = tonumber(ARGV[2])
        local now = tonumber(ARGV[3])
        local tokens = tonumber(bucket[1]) or capacity
        local at = tonumber(bucket[2]) or now
        tokens = math.min(capacity, tokens + math.max(0, now - at) * per_ms)
        local allowed = 0
        if tokens >= 1 then
            tokens = tokens - 1
            allowed = 1
        end
        redis.call('HSET', KEYS[1], 'tokens', tostring(tokens), 'at', tostring(now))
        redis.call('PEXPIRE', KEYS[1], ARGV[4])
        return {allowed, tostring(tokens)}
        LUA;

    /**
     * Takes a token from the request's visitor bucket for limit $name ($scope separates buckets under one limit, e.g.
     * one per form). Returns null when allowed, else the seconds until the next token.
     */
    public function hit(string $name, Request $request, string $scope = ''): ?int
    {
        /** @var array{tokens: int, seconds: int}|null $limit */
        $limit = config('rate-limits.limits.'.$name);

        if ($limit === null) {
            throw new InvalidArgumentException('Unknown rate limit «'.$name.'».');
        }

        return $this->take('bucket:'.$name.($scope === '' ? '' : ':'.$scope).':'.$this->visitor($request), $limit['tokens'], $limit['seconds']);
    }

    /**
     * Takes a token from bucket $key ($capacity tokens, full again after $seconds). Null when allowed, else the
     * seconds until the next token.
     */
    public function take(string $key, int $capacity, int $seconds): ?int
    {
        $perMs = $capacity / ($seconds * 1_000);
        $now = (int) now()->getTimestampMs();
        $store = Cache::store();

        [$allowed, $tokens] = $store->getStore() instanceof RedisStore
            ? $this->takeOnRedis($store->getStore(), $key, $capacity, $perMs, $now, $seconds)
            : $this->takeUnderLock($store, $key, $capacity, $perMs, $now, $seconds);

        return $allowed ? null : max(1, (int) ceil((1 - $tokens) / $perMs / 1_000));
    }

    /**
     * The signed-in customer or admin, else the IP (the visitor's own, through trustProxies).
     */
    private function visitor(Request $request): string
    {
        foreach (['customer', 'admin'] as $guard) {
            $id = Auth::guard($guard)->id();

            if ($id !== null) {
                return $guard.':'.$id;
            }
        }

        return 'ip:'.($request->ip() ?? 'unknown');
    }

    /**
     * @return array{bool, float}
     */
    private function takeOnRedis(RedisStore $store, string $key, int $capacity, float $perMs, int $now, int $seconds): array
    {
        /** @var PhpRedisConnection $redis production runs phpredis (REDIS_CLIENT) */
        $redis = $store->connection();
        /** @var array{int, string} $result */
        $result = $redis->eval(self::LUA, 1, $store->getPrefix().$key, $capacity, $perMs, $now, $seconds * 1_000);

        return [(int) $result[0] === 1, (float) $result[1]];
    }

    /**
     * @return array{bool, float}
     */
    private function takeUnderLock(Repository $store, string $key, int $capacity, float $perMs, int $now, int $seconds): array
    {
        /** @var LockProvider $locks */
        $locks = $store->getStore();

        return $locks->lock($key.':lock', 5)->block(2, function () use ($store, $key, $capacity, $perMs, $now, $seconds): array {
            /** @var array{tokens: float, at: int}|null $bucket */
            $bucket = $store->get($key);
            $tokens = $bucket === null ? (float) $capacity : min($capacity, $bucket['tokens'] + max(0, $now - $bucket['at']) * $perMs);
            $allowed = $tokens >= 1;
            $tokens = $allowed ? $tokens - 1 : $tokens;
            $store->put($key, ['tokens' => $tokens, 'at' => $now], $seconds);

            return [$allowed, $tokens];
        });
    }
}
