<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Demo data
    |--------------------------------------------------------------------------
    |
    | Seeded sample content is flagged with `is_demo = true` and hidden by a
    | global scope unless this is enabled. Never enable it in production.
    |
    */

    'show_demo_data' => (bool) env('SHOW_DEMO_DATA', false),

    /*
    |--------------------------------------------------------------------------
    | Public content cache
    |--------------------------------------------------------------------------
    |
    | Lifetime (seconds) of cached public queries. The cache is invalidated
    | whenever a content model or setting is saved.
    |
    */

    'public_cache_ttl' => (int) env('PUBLIC_CACHE_TTL', 86400),

    /*
    |--------------------------------------------------------------------------
    | Admin access
    |--------------------------------------------------------------------------
    |
    | Users may open the Filament admin if they are flagged `is_admin`, or if
    | their email address is at one of these domains (exact match, so
    | subdomains and look-alike domains are refused). Comma-separated, e.g.
    | ADMIN_EMAIL_DOMAINS=soltabuilders.co.uk. Empty means flagged admins only;
    | the launch check requires it to be set.
    |
    */

    'admin_email_domains' => array_values(array_filter(array_map(
        fn (string $domain): string => strtolower(trim($domain)),
        explode(',', (string) env('ADMIN_EMAIL_DOMAINS', '')),
    ))),

    /*
    |--------------------------------------------------------------------------
    | Local preview
    |--------------------------------------------------------------------------
    |
    | Set by `composer run preview`: `php artisan dev` runs the standalone SSR
    | server with built assets instead of the Vite dev server.
    |
    */

    'dev_preview' => (bool) env('SOLTA_DEV_PREVIEW', false),

    /*
    |--------------------------------------------------------------------------
    | Trusted proxies
    |--------------------------------------------------------------------------
    |
    | Behind Cloudflare (and nginx) the visitor's IP arrives in forwarded
    | headers. Trust them only once the origin accepts traffic from the proxies
    | alone (DEPLOYMENT.md); otherwise rate limits and lead records would use the
    | proxy's address. "*" or a comma-separated list of IPs/ranges; empty = none.
    |
    */

    'trusted_proxies' => (string) env('TRUSTED_PROXIES', ''),

    /*
    |--------------------------------------------------------------------------
    | Quote form rate limit
    |--------------------------------------------------------------------------
    |
    | Submissions per hour per IP address (attempts that fail validation count
    | too). Raised only for the browser tests, which share one IP.
    |
    */

    'quote_rate_limit' => (int) env('QUOTE_RATE_LIMIT', 5),

    /*
    |--------------------------------------------------------------------------
    | Local database backups
    |--------------------------------------------------------------------------
    |
    | `composer db:backup` (and, automatically, any migrate / seed / wipe /
    | reset on a local MySQL database) dumps to this folder, keeping the
    | newest ten. MYSQLDUMP_PATH overrides where mysqldump is found.
    |
    */

    'db_backup_path' => storage_path('backups'),

    'mysqldump_path' => (string) env('MYSQLDUMP_PATH', ''),

];
