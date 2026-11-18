<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards routes that render a temporary placeholder until their real page is built.
 * They 404 in production, and elsewhere tell search engines not to index them.
 * The sitemap must leave out every route using this middleware.
 */
class PlaceholderPage
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if(app()->isProduction(), Response::HTTP_NOT_FOUND);

        $response = $next($request);
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
