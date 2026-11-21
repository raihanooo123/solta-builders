<?php

/*
| Test bootstrap. A cached config (php artisan optimize / config:cache) makes
| Laravel ignore phpunit.xml's environment, so the tests would run against the
| local MySQL database and RefreshDatabase would wipe it. Refuse to start.
*/

$cachedConfig = dirname(__DIR__).'/bootstrap/cache/config.php';

if (file_exists($cachedConfig)) {
    fwrite(STDERR, PHP_EOL.'REFUSING TO RUN TESTS: bootstrap/cache/config.php exists (config is cached).'.PHP_EOL
        .'Tests would ignore phpunit.xml and could wipe the local database.'.PHP_EOL
        .'Run `php artisan optimize:clear`, then `composer test`. Never cache config locally.'.PHP_EOL.PHP_EOL);
    exit(1);
}

require dirname(__DIR__).'/vendor/autoload.php';
