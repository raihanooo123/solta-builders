<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Cache for public-facing content queries.
 *
 * Keys are namespaced by a version number; flushing bumps the version so every
 * entry is invalidated at once without needing a taggable cache store. They
 * also carry the front-end build's fingerprint, so a deploy never serves page
 * data built by the previous release's code to the new components.
 */
class PublicCache
{
    private const string VERSION_KEY = 'public-content:version';

    private static ?string $build = null;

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
        return 'public-content:v'.self::version().':'.self::build().':'.$key;
    }

    /**
     * The Vite manifest's fingerprint (it changes with every front-end build), or "dev".
     */
    private static function build(): string
    {
        if (self::$build === null) {
            $manifest = public_path('build/manifest.json');
            self::$build = is_file($manifest) ? substr((string) md5_file($manifest), 0, 12) : 'dev';
        }

        return self::$build;
    }

    private static function version(): int
    {
        return (int) Cache::rememberForever(self::VERSION_KEY, fn (): int => 1);
    }
}
