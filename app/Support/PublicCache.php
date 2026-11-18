<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Cache for public-facing content queries.
 *
 * Keys are namespaced by a version number; flushing bumps the version so every
 * entry is invalidated at once without needing a taggable cache store.
 */
class PublicCache
{
    private const string VERSION_KEY = 'public-content:version';

    /**
     * @template TValue
     *
     * @param  Closure(): TValue  $callback
     * @return TValue
     */
    public static function remember(string $key, Closure $callback, ?int $ttlSeconds = null): mixed
    {
        return Cache::remember(
            self::key($key),
            $ttlSeconds ?? (int) config('solta.public_cache_ttl'),
            $callback,
        );
    }

    public static function flush(): void
    {
        Cache::forever(self::VERSION_KEY, self::version() + 1);
    }

    public static function key(string $key): string
    {
        return 'public-content:v'.self::version().':'.$key;
    }

    private static function version(): int
    {
        return (int) Cache::rememberForever(self::VERSION_KEY, fn (): int => 1);
    }
}
