<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    | Cloudflare Turnstile (quote form spam check). Locally, Cloudflare's test
    | keys always pass; production needs real keys (the launch check blocks
    | missing or test keys). TURNSTILE_ENABLED=false only for automated
    | browser tests.
    */
    'turnstile' => [
        'enabled' => (bool) env('TURNSTILE_ENABLED', true),
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
        'verify_url' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
    ],

    // Local review images only (php artisan solta:review-images); never set in production.
    'unsplash' => [
        'access_key' => env('UNSPLASH_ACCESS_KEY'),
    ],

    'pexels' => [
        'api_key' => env('PEXELS_API_KEY'),
    ],

    /*
    | postcodes.io: confirms a postcode exists and gives its coordinates for
    | radius coverage rules. Results are cached; if the service is slow or down,
    | coverage falls back to postcode area and district rules. (Named in the
    | privacy notice, build step 9.)
    */
    'postcodes_io' => [
        'enabled' => (bool) env('POSTCODES_IO_ENABLED', true),
        // Overridden only by the Playwright server (tests/e2e/postcodes-stub.php).
        'url' => env('POSTCODES_IO_URL', 'https://api.postcodes.io'),
        'timeout' => 3,
        'cache_days' => 30,
    ],

];
