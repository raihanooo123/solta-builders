<?php

namespace App\Exceptions;

use App\Data\Home\SeoData;
use App\Http\Middleware\HandleInertiaRequests;
use App\Settings\CompanySettings;
use App\Support\Redirects\Redirects;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Error responses for the public site:
 *
 * - a 404 whose path is in the redirects table is redirected (or 410) instead;
 * - 403, 404, 410 and 429 render the styled error page inside the site layout;
 * - 500 and 503 use a self-contained Blade page (no database, no JavaScript),
 *   since the failure may be in either; with APP_DEBUG on, Laravel's own
 *   debug page is kept.
 *
 * JSON requests, the admin and Livewire keep the framework's responses.
 */
final class PublicErrorPages
{
    /** Statuses rendered with the site layout. */
    public const array PAGE_STATUSES = [403, 404, 410, 429];

    public const array SERVER_STATUSES = [500, 503];

    public function __construct(private Redirects $redirects) {}

    public function __invoke(Response $response, Throwable $exception, Request $request): Response
    {
        $status = $response->getStatusCode();

        if ($status === 404 && ($redirect = $this->redirects->find($request)) !== null) {
            $this->redirects->recordHit($redirect);

            if (! $redirect->isGone()) {
                return $this->redirects->response($redirect, $request);
            }

            $status = 410;
        }

        if (! $this->isPublicPage($request)) {
            return $response;
        }

        if (in_array($status, self::SERVER_STATUSES, true)) {
            return config('app.debug') ? $response : $this->serverError($status, $response);
        }

        if (! in_array($status, self::PAGE_STATUSES, true)) {
            return $response;
        }

        try {
            return $this->page($status, $request, $response);
        } catch (Throwable $renderFailure) {
            report($renderFailure);

            return $this->serverError(500, $response);
        }
    }

    private function isPublicPage(Request $request): bool
    {
        if ($request->is('admin', 'admin/*', 'livewire/*', 'filament/*')) {
            return false;
        }

        return $request->header('X-Inertia') !== null || ! $request->expectsJson();
    }

    /**
     * Render through the Inertia middleware: for unmatched URLs it has not run,
     * so the layout's shared props (menus, company details) would be missing.
     */
    private function page(int $status, Request $request, Response $original): Response
    {
        $company = app(CompanySettings::class);
        $title = __("site.errors.{$status}.title");
        $seo = new SeoData(
            title: __('site.meta.title', ['page' => $title, 'company' => $company->trading_name]),
            description: null,
            canonical: rtrim((string) config('app.url'), '/').'/'.ltrim($request->path(), '/'),
            noindex: true,
        );

        $rendered = app(HandleInertiaRequests::class)->handle($request, fn (Request $request): Response => Inertia::render('error', [
            'status' => $status,
            'seo' => $seo->toArray(),
        ])->withViewData(['seo' => $seo])->toResponse($request));

        $rendered->setStatusCode($status);

        foreach (['Retry-After', 'X-RateLimit-Limit', 'X-RateLimit-Remaining', 'X-RateLimit-Reset'] as $header) {
            if ($original->headers->has($header)) {
                $rendered->headers->set($header, $original->headers->get($header));
            }
        }

        return $rendered;
    }

    private function serverError(int $status, Response $original): Response
    {
        $response = response()->view('errors.server', ['status' => $status], $status);

        if ($original->headers->has('Retry-After')) {
            $response->headers->set('Retry-After', (string) $original->headers->get('Retry-After'));
        }

        return $response;
    }
}
