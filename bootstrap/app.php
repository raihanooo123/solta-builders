<?php

use App\Exceptions\PublicErrorPages;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\NoIndexOutsideProduction;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Staging and local copies must never be indexed.
        $middleware->append(NoIndexOutsideProduction::class);

        // Set in the browser after consent: plain values, not encrypted by Laravel.
        $middleware->encryptCookies(except: ['solta_consent', 'solta_attribution']);

        // No AddLinkHeadersForPreloadedAssets: its Link headers (and Cloudflare
        // Early Hints built from them) start every script before the browser
        // reads the HTML, ahead of the hero image preload there (LCP). The same
        // preloads are in the HTML, after the image.
        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Redirects for old URLs, and the styled 404/410/500 pages.
        $exceptions->respond(fn (Response $response, Throwable $e, Request $request): Response => app(PublicErrorPages::class)($response, $e, $request));
    })->create();
