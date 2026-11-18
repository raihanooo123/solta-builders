<?php

namespace App\Providers;

use App\Models\Accreditation;
use App\Models\Area;
use App\Models\Brand;
use App\Models\CoverageRule;
use App\Models\EstimatorRule;
use App\Models\Faq;
use App\Models\InsurancePolicy;
use App\Models\Lead;
use App\Models\Page;
use App\Models\Project;
use App\Models\ProjectComparison;
use App\Models\Redirect;
use App\Models\SeoMeta;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Testimonial;
use App\Models\User;
use App\Support\PublicCache;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Fortify;
use Spatie\LaravelSettings\Events\SettingsSaved;
use Spatie\MediaLibrary\Conversions\Events\ConversionHasBeenCompletedEvent;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // The public site has no user accounts; the admin uses Filament's own login at /admin.
        // Fortify stays installed for the User model's traits but registers no routes
        // (this also disables its passkey routes).
        Fortify::ignoreRoutes();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureMorphMap();

        Event::listen(SettingsSaved::class, fn () => PublicCache::flush());
        Event::listen(ConversionHasBeenCompletedEvent::class, fn () => PublicCache::flush());
        Media::saved(fn () => PublicCache::flush());
        Media::deleted(fn () => PublicCache::flush());
    }

    /**
     * Store short aliases in polymorphic columns (media, FAQs, SEO meta) instead of class names.
     */
    protected function configureMorphMap(): void
    {
        Relation::enforceMorphMap([
            'accreditation' => Accreditation::class,
            'area' => Area::class,
            'brand' => Brand::class,
            'coverage_rule' => CoverageRule::class,
            'estimator_rule' => EstimatorRule::class,
            'faq' => Faq::class,
            'insurance_policy' => InsurancePolicy::class,
            'lead' => Lead::class,
            'page' => Page::class,
            'project' => Project::class,
            'project_comparison' => ProjectComparison::class,
            'redirect' => Redirect::class,
            'seo_meta' => SeoMeta::class,
            'service' => Service::class,
            'service_category' => ServiceCategory::class,
            'testimonial' => Testimonial::class,
            'user' => User::class,
        ]);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
