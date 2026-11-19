<?php

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Vite;

beforeEach(function () {
    config([
        'inertia.ssr.enabled' => true,
        'inertia.ssr.throw_on_error' => true,
        'inertia.ssr.ensure_bundle_exists' => false,
    ]);
    Vite::useHotFile(storage_path('framework/testing-no-vite.hot'));
});

test('an unreachable SSR server falls back to client rendering, even with throw_on_error', function () {
    Http::fake(fn () => throw new ConnectionException('Connection refused'));

    $this->get('/')->assertOk()->assertSee('data-page', escape: false);
});

test('a component render error still fails loudly with throw_on_error', function () {
    Http::fake(['*/render' => Http::response(['error' => 'window is not defined', 'type' => 'browser-api'], 500)]);

    $this->get('/')->assertServerError();
});

test('render errors fall back quietly when throw_on_error is off (production)', function () {
    config(['inertia.ssr.throw_on_error' => false]);
    Http::fake(['*/render' => Http::response(['error' => 'window is not defined', 'type' => 'browser-api'], 500)]);

    $this->get('/')->assertOk();
});
