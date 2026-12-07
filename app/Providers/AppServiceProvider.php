<?php

namespace App\Providers;

use App\Models\Accreditation;
use App\Models\Area;
use App\Models\Brand;
use App\Models\CoverageRule;
use App\Models\EstimatorRule;
use App\Models\Faq;
use App\Models\Guarantee;
use App\Models\Guide;
use App\Models\InsurancePolicy;
use App\Models\Lead;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Project;
use App\Models\ProjectComparison;
use App\Models\ProjectReveal;
use App\Models\ProjectTimelineStep;
use App\Models\Redirect;
use App\Models\SeoMeta;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Models\User;
use App\Policies\ContentPolicy;
use App\Policies\LeadPolicy;
use App\Policies\OwnerPolicy;
use App\Support\Database\DatabaseBackup;
use App\Support\PublicCache;
use App\Support\Seo\SiteSeo;
use App\Support\Ssr\SsrGateway;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\DevCommands;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Inertia\Ssr\Gateway;
use Inertia\Ssr\HttpGateway;
use Spatie\Activitylog\Models\Activity;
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
        // Render errors throw (when configured); an unreachable SSR server falls back.
        $this->app->singleton(SsrGateway::class);
        $this->app->bind(Gateway::class, SsrGateway::class);
        $this->app->bind(HttpGateway::class, SsrGateway::class);

        // `composer run preview`: built assets with the standalone SSR server,
        // instead of the Vite dev server (which renders SSR itself in `dev`).
        if (config('solta.dev_preview')) {
            // Ignore a running Vite dev server's hot file, so preview always serves the build.
            Vite::useHotFile(storage_path('framework/vite-preview.hot'));

            if ($this->app->runningInConsole()) {
                DevCommands::except('vite');
                DevCommands::artisan('inertia:start-ssr', 'ssr');
            }
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $proxies = (string) config('solta.trusted_proxies');
        if ($proxies !== '') {
            TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }

        // Postcode checker: generous, it's cheap. Quote form: precognitive
        // step validation is frequent; real submissions (including ones that
        // fail validation) are limited per IP, 5 an hour by default.
        RateLimiter::for('coverage', fn (Request $request) => Limit::perMinute(30)->by((string) $request->ip()));
        RateLimiter::for('estimate', fn (Request $request) => Limit::perMinute(60)->by((string) $request->ip()));
        RateLimiter::for('callback', fn (Request $request) => Limit::perHour((int) config('solta.quote_rate_limit'))->by('callback:'.$request->ip()));
        // "Email me this estimate": by IP, and by the address so one inbox cannot be flooded.
        RateLimiter::for('estimate-email', fn (Request $request) => [
            Limit::perHour(5)->by('estimate-email:'.$request->ip()),
            Limit::perDay(3)->by('estimate-email-to:'.mb_strtolower(trim((string) $request->input('email')))),
        ]);
        RateLimiter::for('review-link', fn (Request $request) => Limit::perMinute(30)->by('review-link:'.$request->ip()));
        RateLimiter::for('review', fn (Request $request) => Limit::perHour(10)->by('review:'.$request->ip()));
        RateLimiter::for('quote', fn (Request $request) => $request->isPrecognitive()
            ? Limit::perMinute(60)->by('precog:'.$request->ip())
            : Limit::perHour((int) config('solta.quote_rate_limit'))->by('quote:'.$request->ip()));

        $this->configureDefaults();
        $this->configureMorphMap();
        $this->configurePolicies();

        // Local safety net: back up MySQL before migrate, seed, wipe or reset.
        // If the backup fails, the exception stops the command from running.
        Event::listen(CommandStarting::class, function (CommandStarting $event): void {
            $backup = app(DatabaseBackup::class);

            if ($backup->shouldBackUpBefore($event->command) && ! $event->input->hasParameterOption('--pretend')) {
                $path = $backup->run('before '.$event->command);
                $event->output->writeln('<info>Database backed up first:</info> '.str_replace(base_path().'/', '', $path));
            }
        });

        Event::listen(SettingsSaved::class, fn () => PublicCache::flush());
        Event::listen(ConversionHasBeenCompletedEvent::class, fn () => PublicCache::flush());
        Media::saved(fn () => PublicCache::flush());
        Media::deleted(fn () => PublicCache::flush());

        // Sharing defaults and the analytics script for the server-rendered <head>.
        View::composer('app', function (ViewContract $view): void {
            $siteSeo = app(SiteSeo::class);
            $view->with(['siteSeo' => $siteSeo->data(), 'analyticsScript' => $siteSeo->analyticsScript()]);
        });
    }

    /**
     * Every admin-managed model has a policy: content for owners and editors,
     * the rest for owners only (see UserRole).
     */
    protected function configurePolicies(): void
    {
        foreach ([Area::class, Faq::class, NavigationItem::class, Page::class, PageSection::class, Project::class,
            ProjectComparison::class, ProjectReveal::class, ProjectTimelineStep::class, Redirect::class, SeoMeta::class, Service::class, ServiceCategory::class, TeamMember::class, Testimonial::class, Media::class] as $model) {
            Gate::policy($model, ContentPolicy::class);
        }

        foreach ([Accreditation::class, CoverageRule::class, EstimatorRule::class, Guarantee::class, InsurancePolicy::class, User::class, Activity::class] as $model) {
            Gate::policy($model, OwnerPolicy::class);
        }

        Gate::policy(Lead::class, LeadPolicy::class);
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
            'guarantee' => Guarantee::class,
            'guide' => Guide::class,
            'insurance_policy' => InsurancePolicy::class,
            'lead' => Lead::class,
            'navigation_item' => NavigationItem::class,
            'page' => Page::class,
            'page_section' => PageSection::class,
            'project' => Project::class,
            'project_comparison' => ProjectComparison::class,
            'project_reveal' => ProjectReveal::class,
            'project_timeline_step' => ProjectTimelineStep::class,
            'redirect' => Redirect::class,
            'seo_meta' => SeoMeta::class,
            'service' => Service::class,
            'service_category' => ServiceCategory::class,
            'team_member' => TeamMember::class,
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
