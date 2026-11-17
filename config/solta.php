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

];
