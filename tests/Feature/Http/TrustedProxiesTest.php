<?php

use App\Providers\AppServiceProvider;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Route;

afterEach(function () {
    TrustProxies::flushState();
});

beforeEach(function () {
    Route::get('_test/ip', fn () => request()->ip());
});

test('forwarded IPs are ignored unless proxies are trusted', function () {
    $this->withServerVariables(['REMOTE_ADDR' => '172.70.1.1'])
        ->withHeaders(['X-Forwarded-For' => '203.0.113.9'])
        ->get('/_test/ip')
        ->assertSee('172.70.1.1');
});

test('with TRUSTED_PROXIES set, the visitor IP from the forwarded header is used', function () {
    config(['solta.trusted_proxies' => '*']);
    (new AppServiceProvider(app()))->boot();

    $this->withServerVariables(['REMOTE_ADDR' => '172.70.1.1'])
        ->withHeaders(['X-Forwarded-For' => '203.0.113.9'])
        ->get('/_test/ip')
        ->assertSee('203.0.113.9');
});
