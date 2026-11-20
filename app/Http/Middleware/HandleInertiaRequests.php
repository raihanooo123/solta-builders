<?php

namespace App\Http\Middleware;

use App\Actions\Site\BuildNavigation;
use App\Data\BrandData;
use App\Data\CompanyData;
use App\Settings\CompanySettings;
use App\Settings\SiteSettings;
use App\Support\Consent\Consent;
use App\Support\PublicCache;
use App\Support\Seo\SiteSeo;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return parent::share($request);
    }

    /**
     * Site-wide data the client keeps across visits: the logo, company details,
     * menus, interface wording, sharing defaults and cookie consent set-up. Cached server-side; the cache is cleared when
     * content or settings change.
     *
     * @return array<string, mixed>
     */
    public function shareOnce(Request $request): array
    {
        return [
            ...parent::shareOnce($request),
            'brand' => fn (): array => PublicCache::remember('shared.brand', function (): array {
                $company = app(CompanySettings::class);

                return BrandData::fromBrand($company->brand(), $company->trading_name)->toArray();
            }),
            'company' => fn (): array => PublicCache::remember('shared.company', fn (): array => CompanyData::fromSettings(
                app(CompanySettings::class),
                app(SiteSettings::class),
            )->toArray()),
            'navigation' => fn (): array => PublicCache::remember('shared.navigation', fn (): array => app(BuildNavigation::class)()->toArray()),
            'translations' => fn (): array => Arr::dot(['site' => (array) trans('site')]),
            'site' => fn (): array => app(SiteSeo::class)->data()->toArray(),
            'consent' => fn (): array => PublicCache::remember('shared.consent', fn (): array => app(Consent::class)->data()->toArray()),
        ];
    }
}
