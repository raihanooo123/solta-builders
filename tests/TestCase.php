<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Checked as soon as the app exists, before RefreshDatabase migrates:
     * tests may only ever touch the in-memory SQLite database.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        $connection = (string) $app['config']->get('database.default');
        $database = (string) $app['config']->get("database.connections.{$connection}.database");

        if ($connection !== 'sqlite' || $database !== ':memory:' || $app->configurationIsCached()) {
            throw new RuntimeException(sprintf(
                'REFUSING TO RUN TESTS against [%s: %s]%s. Tests must use the in-memory SQLite database; run them with `composer test`.',
                $connection, $database, $app->configurationIsCached() ? ' with cached config' : '',
            ));
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Tests never reach real services (postcodes.io, Cloudflare): fake them.
        Http::preventStrayRequests();

        // Review-image rejections from tests never touch the real list in storage.
        config(['solta.review_images_rejected_file' => sys_get_temp_dir().'/solta-rejected-'.getmypid().'-'.uniqid().'.json']);
    }
}
