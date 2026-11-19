<?php

namespace App\Support\Ssr;

use Inertia\Ssr\HttpGateway;
use Inertia\Ssr\SsrErrorType;

/**
 * With INERTIA_SSR_THROW_ON_ERROR on, render errors in components (browser-only
 * APIs, exceptions) still throw, so they're caught in development and tests.
 * An unreachable SSR server does not: the page falls back to client rendering,
 * as it would in production. The launch check reports a server that is down.
 */
class SsrGateway extends HttpGateway
{
    /**
     * @param  array<string, mixed>  $page
     * @param  array<string, mixed>|null  $error
     */
    protected function handleSsrFailure(array $page, ?array $error): void
    {
        if (SsrErrorType::fromString($error['type'] ?? null) === SsrErrorType::Connection) {
            $throw = config('inertia.ssr.throw_on_error');
            config(['inertia.ssr.throw_on_error' => false]);

            try {
                parent::handleSsrFailure($page, $error);
            } finally {
                config(['inertia.ssr.throw_on_error' => $throw]);
            }

            return;
        }

        parent::handleSsrFailure($page, $error);
    }
}
