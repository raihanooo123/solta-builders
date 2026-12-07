<?php

namespace App\Support\Launch;

use App\Enums\AnalyticsProvider;
use App\Enums\AreaType;
use App\Enums\CoverageOutcome;
use App\Enums\CoverageRuleType;
use App\Enums\GuaranteeType;
use App\Enums\GuideType;
use App\Enums\InsuranceType;
use App\Enums\PageType;
use App\Enums\ProjectType;
use App\Http\Middleware\PlaceholderPage;
use App\Models\Area;
use App\Models\CoverageRule;
use App\Models\EstimatorRule;
use App\Models\Guarantee;
use App\Models\Guide;
use App\Models\InsurancePolicy;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Project;
use App\Models\Redirect;
use App\Models\Service;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Models\User;
use App\Settings\CompanySettings;
use App\Settings\DraftSettings;
use App\Settings\SiteSettings;
use App\Support\Consent\Consent;
use App\Support\PhoneNumber;
use App\Support\Protection\Protection;
use App\Support\Redirects\RedirectRules;
use App\Support\ReviewImages\ReviewImages;
use App\Support\Seo\ShareImage;
use App\Support\TextSimilarity;
use App\Support\Video\VideoEmbed;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Throwable;

/**
 * Everything that must be true before the site goes live. Blocking issues
 * fail `php artisan solta:launch-check`; warnings are reported only.
 */
class LaunchCheck
{
    public const int AREA_MIN_WORDS = 150;

    public const int RATE_REVIEW_MONTHS = 6;

    /** Days a customer review may wait for moderation before the launch check warns. */
    public const int REVIEW_MODERATION_DAYS = 14;

    /** Share of word 3-gram shingles two area pages may have in common. */
    public const float AREA_MAX_SIMILARITY = 0.60;

    public function __construct(
        private CompanySettings $company,
        private SiteSettings $site,
    ) {}

    /**
     * @return list<LaunchIssue>
     */
    public function run(): array
    {
        return [
            ...$this->environment(),
            ...$this->draftContent(),
            ...$this->companyDetails(),
            ...$this->homeMeta(),
            ...$this->leads(),
            ...$this->estimator(),
            ...$this->servicePages(),
            ...$this->areaPages(),
            ...$this->legalPages(),
            ...$this->aboutPage(),
            ...$this->legalPageMentions(),
            ...$this->searchAndSharing(),
            ...$this->analytics(),
            ...$this->redirects(),
            ...$this->reviewImages(),
            ...$this->reviewModeration(),
            ...$this->protection(),
            ...$this->team(),
            ...$this->caseStudies(),
            ...$this->guides(),
            ...$this->coverageMap(),
            ...$this->videos(),
            ...$this->placeholderRoutes(),
            ...$this->adminAccess(),
            ...$this->serverRendering(),
        ];
    }

    /**
     * @return list<LaunchIssue>
     */
    private function environment(): array
    {
        $issues = [];

        if (! app()->isProduction()) {
            $issues[] = new LaunchIssue('Environment', 'APP_ENV is "'.app()->environment().'", not "production": placeholder pages are reachable.');
        }

        if (config('solta.show_demo_data')) {
            $issues[] = new LaunchIssue('Environment', 'SHOW_DEMO_DATA is on: sample projects, reviews and other demo records are visible.');
        }

        if (config('app.debug')) {
            $issues[] = new LaunchIssue('Environment', 'APP_DEBUG is on: error pages would expose internals.');
        }

        if (! str_starts_with((string) config('app.url'), 'https://')) {
            $issues[] = new LaunchIssue('Environment', 'APP_URL is not https: canonical links and structured data use it.', blocking: false);
        }

        return $issues;
    }

    /**
     * @return list<LaunchIssue>
     */
    private function draftContent(): array
    {
        $issues = [];

        foreach (PageSection::query()->where('is_enabled', true)->orderBy('page')->orderBy('sort_order')->get() as $section) {
            $fields = $section->draftFields();

            if ($fields !== []) {
                $issues[] = new LaunchIssue('Draft content', sprintf(
                    '%s page, "%s" section still has draft text in: %s.',
                    ucfirst($section->page), $section->type->getLabel(), implode(', ', $fields),
                ));
            }

            foreach ($section->draftFaqs() as $faq) {
                $issues[] = new LaunchIssue('Draft content', sprintf(
                    '%s page, FAQ "%s" is still draft text.', ucfirst($section->page), $faq->question,
                ));
            }
        }

        return $issues;
    }

    /**
     * @return list<LaunchIssue>
     */
    private function companyDetails(): array
    {
        $issues = [];

        if (blank($this->company->registered_office)) {
            $issues[] = new LaunchIssue('Company details', 'Registered office address is missing (required on the website by the trading disclosure rules).');
        }

        if (blank($this->company->phone)) {
            $issues[] = new LaunchIssue('Company details', 'Phone number is missing: the Call buttons are hidden.');
        } elseif (PhoneNumber::toE164($this->company->phone) === null) {
            $issues[] = new LaunchIssue('Company details', 'Phone number "'.$this->company->phone.'" cannot be read, so it is not shown.');
        }

        if ($this->company->vat_registered && blank($this->company->vat_number)) {
            $issues[] = new LaunchIssue('Company details', 'VAT registered is on but there is no VAT number: estimates would say "including VAT at 20%".');
        }

        if (blank($this->company->email)) {
            $issues[] = new LaunchIssue('Company details', 'Email address is missing.');
        } elseif (! filter_var($this->company->email, FILTER_VALIDATE_EMAIL)) {
            $issues[] = new LaunchIssue('Company details', 'Email address "'.$this->company->email.'" is not valid, so it is not shown.');
        }

        return $issues;
    }

    /**
     * @return list<LaunchIssue>
     */
    private function homeMeta(): array
    {
        return blank($this->site->home_description)
            ? [new LaunchIssue('SEO', 'Home page meta description is missing (Site settings).')]
            : [];
    }

    /**
     * Lead handling: recipients, draft wording, spam check and outgoing mail.
     *
     * @return list<LaunchIssue>
     */
    private function leads(): array
    {
        $issues = [];
        $recipients = $this->site->lead_notification_emails;

        if ($recipients === []) {
            $issues[] = new LaunchIssue('Leads', 'No lead notification addresses are set (Site settings): new quote requests would email nobody.');
        }

        foreach ($recipients as $recipient) {
            if (! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
                $issues[] = new LaunchIssue('Leads', "Lead notification address \"{$recipient}\" is not a valid email address.");
            }
        }

        foreach ([...DraftSettings::SITE, ...DraftSettings::REVIEWS, ...DraftSettings::ENQUIRIES] as $property => $draft) {
            if ($this->site->{$property} === $draft) {
                $issues[] = new LaunchIssue('Draft content', "Site setting \"{$property}\" is still the draft text.");
            }
        }

        $siteKey = (string) config('services.turnstile.site_key');
        $secret = (string) config('services.turnstile.secret_key');

        if (! config('services.turnstile.enabled')) {
            $issues[] = new LaunchIssue('Leads', 'Turnstile is switched off (TURNSTILE_ENABLED): the quote form has no spam check.');
        } elseif ($siteKey === '' || $secret === '') {
            $issues[] = new LaunchIssue('Leads', 'Turnstile keys are missing (TURNSTILE_SITE_KEY, TURNSTILE_SECRET_KEY).');
        } elseif (preg_match('/^[123]x0{10,}/', $siteKey) === 1 || preg_match('/^[123]x0{10,}/', $secret) === 1) {
            $issues[] = new LaunchIssue('Leads', 'Turnstile is using Cloudflare\'s test keys: set the production keys.');
        }

        $mailer = (string) config('mail.default');

        if (in_array($mailer, ['log', 'array'], true)) {
            $issues[] = new LaunchIssue('Leads', "MAIL_MAILER is \"{$mailer}\": emails would not be sent.");
        }

        if (str_ends_with((string) config('mail.from.address'), '@example.com') || blank(config('mail.from.address'))) {
            $issues[] = new LaunchIssue('Leads', 'MAIL_FROM_ADDRESS is not set to a real address on the company domain.');
        }

        if (array_filter($this->site->callback_slots, 'filled') === []) {
            $issues[] = new LaunchIssue('Leads', 'No callback times are set (Site settings → Leads): the callback form is hidden.', blocking: false);
        }

        return $issues;
    }

    /**
     * Only while the estimator is switched on. Demo rules never count as real
     * pricing, whether or not demo data is visible.
     *
     * @return list<LaunchIssue>
     */
    private function estimator(): array
    {
        if (! $this->site->estimator_enabled) {
            return [];
        }

        $issues = [];
        $active = EstimatorRule::query()->withoutGlobalScopes()->where('is_active', true)->with(['service' => fn ($query) => $query->withoutGlobalScopes()])->get();
        $real = $active->where('is_demo', false);

        foreach ($active->where('is_demo', true) as $rule) {
            $issues[] = new LaunchIssue('Estimator', "Demo pricing \"{$rule->name}\" is active: replace it with real rates or switch it off.");
        }

        if ($real->isEmpty()) {
            $issues[] = new LaunchIssue('Estimator', 'The estimator is on but has no real (non-demo) active pricing rules.');
        }

        $cutoff = now()->subMonths(self::RATE_REVIEW_MONTHS)->startOfDay();

        foreach ($real as $rule) {
            if ($rule->last_reviewed_on === null || $rule->last_reviewed_on->lt($cutoff)) {
                $issues[] = new LaunchIssue('Estimator', sprintf(
                    'Rates for "%s" %s (they must be reviewed at least every %d months).',
                    $rule->name,
                    $rule->last_reviewed_on === null ? 'have never been reviewed' : 'were last reviewed on '.$rule->last_reviewed_on->format('j F Y'),
                    self::RATE_REVIEW_MONTHS,
                ));
            }
        }

        foreach ([...DraftSettings::ESTIMATOR, ...DraftSettings::ESTIMATE_EMAIL] as $property => $draft) {
            if ($this->site->{$property} == $draft) {
                $issues[] = new LaunchIssue('Draft content', "Site setting \"{$property}\" is still the draft text.");
            }
        }

        return $issues;
    }

    /**
     * Published services need their own intro and main text (no thin pages).
     *
     * @return list<LaunchIssue>
     */
    private function servicePages(): array
    {
        $issues = [];

        foreach (Service::query()->published()->orderBy('name')->get() as $service) {
            $missing = array_keys(array_filter(['intro' => blank($service->intro), 'main text' => blank($service->body)]));

            if ($missing !== []) {
                $issues[] = new LaunchIssue('Service pages', sprintf('"%s" is published without %s.', $service->name, implode(' or ', $missing)));
            }
        }

        return $issues;
    }

    /**
     * Area pages (show_page on) need their own intro, at least
     * AREA_MIN_WORDS words of main text, and main text no more than
     * AREA_MAX_SIMILARITY similar to another area page's (no doorway pages).
     *
     * @return list<LaunchIssue>
     */
    private function areaPages(): array
    {
        $issues = [];
        $areas = Area::query()->withPage()->orderBy('name')->get()->values();
        $names = array_values(array_unique(Area::query()->pluck('name')->map(fn ($name): string => (string) $name)->all()));

        foreach ($areas as $area) {
            if (blank($area->intro)) {
                $issues[] = new LaunchIssue('Area pages', "\"{$area->name}\" has a page but no intro.");
            }

            $words = TextSimilarity::wordCount($area->body);

            if ($words < self::AREA_MIN_WORDS) {
                $issues[] = new LaunchIssue('Area pages', sprintf(
                    '"%s" has %d words of main text; area pages need at least %d.',
                    $area->name, $words, self::AREA_MIN_WORDS,
                ));
            }
        }

        foreach ($areas as $i => $area) {
            foreach ($areas->slice($i + 1) as $other) {
                $score = TextSimilarity::similarity($area->body, $other->body, $names);

                if ($score > self::AREA_MAX_SIMILARITY) {
                    $issues[] = new LaunchIssue('Area pages', sprintf(
                        'Main text of "%s" and "%s" is %d%% similar (limit %d%%): write each area page separately.',
                        $area->name, $other->name, (int) round($score * 100), (int) round(self::AREA_MAX_SIMILARITY * 100),
                    ));
                }
            }
        }

        return $issues;
    }

    /**
     * @return list<LaunchIssue>
     */
    private function legalPages(): array
    {
        $issues = [];
        $legal = Page::query()->where('type', PageType::Legal)->get()->keyBy('slug');

        foreach (Page::REQUIRED_LEGAL_SLUGS as $slug) {
            if (! $legal->has($slug)) {
                $issues[] = new LaunchIssue('Legal pages', "Required legal page \"{$slug}\" does not exist.");
            }
        }

        foreach ($legal as $page) {
            if (! $page->is_published) {
                $issues[] = new LaunchIssue('Legal pages', "\"{$page->title}\" is not published.");
            } elseif (blank($page->body)) {
                $issues[] = new LaunchIssue('Legal pages', "\"{$page->title}\" is published with no content.");
            }
        }

        return $issues;
    }

    /**
     * The header and footer menus link to the About page; menus hide it while
     * it is unpublished, so launching without it leaves a gap.
     *
     * @return list<LaunchIssue>
     */
    private function aboutPage(): array
    {
        $about = Page::query()->where('slug', Page::ABOUT_SLUG)->first();

        return match (true) {
            $about === null => [new LaunchIssue('About page', 'The About page ("'.Page::ABOUT_SLUG.'") does not exist.')],
            ! $about->is_published => [new LaunchIssue('About page', 'The About page is not published (the header and footer menus link to it).')],
            blank($about->body) => [new LaunchIssue('About page', 'The About page is published with no content.')],
            default => [],
        };
    }

    /**
     * Services the legal pages should name, checked by keyword (warnings: the
     * wording is yours, this only spots an obvious omission).
     *
     * @return list<LaunchIssue>
     */
    private function legalPageMentions(): array
    {
        $provider = $this->site->analyticsProvider();

        /** @var array<string, array<string, string>> $expected slug => [keyword => what it is] */
        $expected = [
            'privacy-notice' => [
                'postcodes.io' => 'postcodes.io (postcode lookups in the quote form)',
                'turnstile' => 'Cloudflare Turnstile (spam check on the quote form)',
                'callback' => 'callback requests (name and phone number, to call the visitor back)',
            ],
            'cookie-policy' => [],
        ];

        if ($provider !== null) {
            $expected['privacy-notice'][strtolower($provider->getLabel())] = $provider->getLabel().' (website analytics)';
            $expected['cookie-policy'][strtolower($provider->getLabel())] = $provider->getLabel().' (cookieless analytics)';
        }

        if ($this->consentBannerShown()) {
            $expected['cookie-policy'][Consent::COOKIE] = Consent::COOKIE.' (stores the cookie choice)';
        }

        if ($this->site->estimator_enabled) {
            $expected['privacy-notice']['estimate'] = 'emailed estimates (the address is used once to send the estimate and not kept)';
        }

        foreach ($this->embeddedVideoProviders() as $provider) {
            $name = $provider === VideoEmbed::YOUTUBE ? 'YouTube' : 'Vimeo';
            $expected['privacy-notice'][$provider] = "{$name} (videos that play from {$name} when pressed)";
        }

        if ($this->site->attribution_consent_enabled) {
            $expected['cookie-policy'][Consent::ATTRIBUTION_COOKIE] = Consent::ATTRIBUTION_COOKIE.' (campaign tracking, with consent)';
        }

        $issues = [];

        foreach ($expected as $slug => $mentions) {
            $page = Page::query()->where('slug', $slug)->where('is_published', true)->first();

            if ($page === null || blank($page->body) || $mentions === []) {
                continue; // unpublished or empty pages are blocked by legalPages()
            }

            $body = strtolower((string) $page->body);
            $missing = [];

            foreach ($mentions as $keyword => $label) {
                if (! str_contains($body, $keyword)) {
                    $missing[] = $label;
                }
            }

            if ($missing !== []) {
                $issues[] = new LaunchIssue('Legal pages', sprintf('"%s" does not mention: %s.', $page->title, implode('; ', $missing)), blocking: false);
            }
        }

        return $issues;
    }

    private function consentBannerShown(): bool
    {
        return app(Consent::class)->categoryKeys() !== [];
    }

    /**
     * @return list<LaunchIssue>
     */
    private function searchAndSharing(): array
    {
        $issues = [];

        if (file_exists(public_path('robots.txt'))) {
            $issues[] = new LaunchIssue('SEO', 'public/robots.txt exists: the web server would serve it instead of the generated robots.txt. Delete it.');
        }

        if (app(ShareImage::class)->current() === null) {
            $issues[] = new LaunchIssue('SEO', 'No social sharing image: upload one, or add a logo so the fallback can be generated (php artisan solta:logo-variants).', blocking: false);
        }

        return $issues;
    }

    /**
     * @return list<LaunchIssue>
     */
    private function analytics(): array
    {
        $provider = trim((string) $this->site->analytics_provider);
        $siteId = trim((string) $this->site->analytics_site_id);

        if ($provider === '' && $siteId === '') {
            return [];
        }

        $known = AnalyticsProvider::tryFrom($provider);

        if ($known === null) {
            return [new LaunchIssue('Analytics', $provider === ''
                ? 'An analytics site ID is set but no provider: choose Plausible or Fathom, or clear the ID.'
                : "Unknown analytics provider \"{$provider}\": use Plausible or Fathom.")];
        }

        if (! $known->isValidSiteId($siteId)) {
            return [new LaunchIssue('Analytics', sprintf('%s is selected but the %s is %s.', $known->getLabel(), $known->siteIdLabel(), $siteId === '' ? 'missing' : "not valid (\"{$siteId}\")"))];
        }

        return [];
    }

    /**
     * Redirect rules are enforced on save; this catches rows written some
     * other way (imports, direct SQL).
     *
     * @return list<LaunchIssue>
     */
    private function redirects(): array
    {
        $issues = [];
        $active = Redirect::query()->active()->get()->keyBy('from_path');

        foreach ($active as $redirect) {
            if ($redirect->isGone() || $redirect->to_path === null || RedirectRules::isExternal($redirect->to_path)) {
                continue;
            }

            $target = Redirect::normalisePath($redirect->to_path);

            if ($target === $redirect->from_path) {
                $issues[] = new LaunchIssue('Redirects', "{$redirect->from_path} redirects to itself.");
            } elseif ($active->has($target)) {
                $issues[] = new LaunchIssue('Redirects', "{$redirect->from_path} → {$target} is a chain ({$target} is redirected too): point it to the final page.");
            }
        }

        return $issues;
    }

    /**
     * Stock photos added for local review (solta:review-images) must never go live.
     *
     * @return list<LaunchIssue>
     */
    private function reviewImages(): array
    {
        $count = ReviewImages::existing()->count();

        return $count === 0 ? [] : [new LaunchIssue('Review images', sprintf(
            '%d review-only stock %s still attached: run php artisan solta:review-images --remove.',
            $count, $count === 1 ? 'image is' : 'images are',
        ))];
    }

    /**
     * Customer reviews left waiting: every genuine review must be published
     * (or turned down for an objective reason) without undue delay.
     *
     * @return list<LaunchIssue>
     */
    private function reviewModeration(): array
    {
        $waiting = Testimonial::query()->pending()->whereNotNull('verified_at')
            ->where('created_at', '<=', now()->subDays(self::REVIEW_MODERATION_DAYS))
            ->count();

        return $waiting === 0 ? [] : [new LaunchIssue('Reviews', sprintf(
            '%d customer %s been waiting more than %d days for moderation (Testimonials → Awaiting review).',
            $waiting, $waiting === 1 ? 'review has' : 'reviews have', self::REVIEW_MODERATION_DAYS,
        ), blocking: false)];
    }

    /**
     * Guarantees, insurance and memberships behind /your-protection and the
     * trust panels. Nothing here is required, but a builder working in homes
     * should show public liability cover.
     *
     * @return list<LaunchIssue>
     */
    private function protection(): array
    {
        $issues = [];
        $shown = InsurancePolicy::query()->visibleOnSite()->get();

        if (! $shown->contains(fn (InsurancePolicy $policy): bool => $policy->type === InsuranceType::PublicLiability)) {
            $issues[] = new LaunchIssue('Protection', 'No current public liability policy is shown on the site (Insurance policies).', blocking: false);
        }

        foreach ($shown as $policy) {
            if ($policy->certificate_public && $policy->getFirstMedia(InsurancePolicy::CERTIFICATE) === null) {
                $issues[] = new LaunchIssue('Protection', sprintf(
                    '%s policy: visitors may view the certificate, but none is uploaded.', $policy->type->getLabel(),
                ), blocking: false);
            }
        }

        $unverifiable = Guarantee::query()->visibleOnSite()
            ->whereIn('type', [GuaranteeType::InsuranceBacked, GuaranteeType::DepositProtection])
            ->where(fn (Builder $query) => $query->whereNull('provider')->orWhere('provider', ''))
            ->pluck('name');

        foreach ($unverifiable as $name) {
            $issues[] = new LaunchIssue('Protection', "Guarantee \"{$name}\" is a third-party scheme with no provider named, so visitors cannot check it.");
        }

        if (! Protection::available()) {
            $issues[] = new LaunchIssue('Protection', 'No guarantee, insurance or membership is shown, so the “Your protection” page and its links are hidden.', blocking: false);
        }

        return $issues;
    }

    /**
     * Published team members should have a real photo (initials are shown
     * until then; never a stock photo).
     *
     * @return list<LaunchIssue>
     */
    private function team(): array
    {
        $issues = [];
        $names = TeamMember::query()->visibleOnSite()
            ->whereDoesntHave('media', fn (Builder $query) => $query->where('collection_name', TeamMember::PHOTO))
            ->pluck('name');

        foreach ($names as $name) {
            $issues[] = new LaunchIssue('Team', "Team member \"{$name}\" has no photo: their initials are shown instead.", blocking: false);
        }

        return $issues;
    }

    /**
     * Our own completed projects read best as full case studies: the client's
     * brief and the build timeline (warnings only).
     *
     * @return list<LaunchIssue>
     */
    private function caseStudies(): array
    {
        $issues = [];
        $projects = Project::query()->published()->ofType(ProjectType::Completed)->withCount('timelineSteps')->orderBy('title')->get();

        foreach ($projects as $project) {
            $missing = array_keys(array_filter([
                'the client’s brief' => blank($project->brief),
                'a build timeline' => (int) $project->getAttribute('timeline_steps_count') === 0,
            ]));

            if ($missing !== []) {
                $issues[] = new LaunchIssue('Case studies', sprintf('Project "%s" is missing %s.', $project->title, implode(' and ', $missing)), blocking: false);
            }
        }

        return $issues;
    }

    /**
     * Published guides: never demo guides or empty ones; the planning
     * disclaimer replaced once a planning guide is live; reviewed within
     * Guide::REVIEW_MONTHS (a warning).
     *
     * @return list<LaunchIssue>
     */
    private function guides(): array
    {
        $issues = [];
        $published = Guide::query()->withoutGlobalScopes()->where('is_published', true)->orderBy('title')->get();

        foreach ($published->where('is_demo', true) as $guide) {
            $issues[] = new LaunchIssue('Guides', "Guide \"{$guide->title}\" is demo content and is published: delete it.");
        }

        $real = $published->where('is_demo', false);

        foreach ($real as $guide) {
            if (blank($guide->body)) {
                $issues[] = new LaunchIssue('Guides', "Guide \"{$guide->title}\" is published with no text.");
            } elseif ($guide->needsReview()) {
                $issues[] = new LaunchIssue('Guides', sprintf(
                    'Guide "%s" has not been reviewed for over %d months: check the facts and set "Last reviewed".',
                    $guide->title, Guide::REVIEW_MONTHS,
                ), blocking: false);
            }
        }

        if ($real->contains('type', GuideType::Planning)) {
            foreach (DraftSettings::GUIDES as $property => $draft) {
                if ($this->site->{$property} === $draft) {
                    $issues[] = new LaunchIssue('Draft content', "Site setting \"{$property}\" is still the draft text (shown on planning guides).");
                }
            }
        }

        return $issues;
    }

    /**
     * Places the coverage map cannot show (warnings): active rules and towns
     * with their own page whose position was not found when saved.
     *
     * @return list<LaunchIssue>
     */
    private function coverageMap(): array
    {
        $issues = [];
        $rules = CoverageRule::query()->active()
            ->whereIn('outcome', [CoverageOutcome::Covered, CoverageOutcome::OnRequest])
            ->where('type', '!=', CoverageRuleType::Radius)
            ->whereNull('map_latitude')
            ->orderBy('value')->pluck('value');

        if ($rules->isNotEmpty()) {
            $issues[] = new LaunchIssue('Coverage map', 'These coverage rules have no map position (open and save them again to look it up): '.$rules->implode(', ').'.', blocking: false);
        }

        $towns = Area::query()->where('show_page', true)->where('type', AreaType::Town)
            ->where(fn (Builder $query) => $query->whereNull('latitude')->orWhereNull('longitude'))
            ->orderBy('name')->pluck('name');

        if ($towns->isNotEmpty()) {
            $issues[] = new LaunchIssue('Coverage map', 'These area pages are not on the map (set a map postcode): '.$towns->implode(', ').'.', blocking: false);
        }

        return $issues;
    }

    /**
     * Uploaded videos on published pages need captions (a warning).
     *
     * @return list<LaunchIssue>
     */
    private function videos(): array
    {
        $issues = [];

        foreach ($this->publishedVideoOwners() as $owner) {
            if ($owner->getFirstMedia($owner::VIDEO) !== null && $owner->getFirstMedia($owner::VIDEO_CAPTIONS) === null) {
                $name = $owner instanceof Service ? "Service \"{$owner->name}\"" : "Project \"{$owner->title}\"";
                $issues[] = new LaunchIssue('Video', "{$name} has an uploaded video without captions (.vtt).", blocking: false);
            }
        }

        return $issues;
    }

    /**
     * YouTube and Vimeo, when a published page plays a video from them.
     *
     * @return list<string>
     */
    private function embeddedVideoProviders(): array
    {
        return array_values(array_unique(array_filter(array_map(
            fn (Project|Service $owner): ?string => $owner->getFirstMedia($owner::VIDEO) === null ? VideoEmbed::parse($owner->video_url)?->provider : null,
            $this->publishedVideoOwners(),
        ))));
    }

    /**
     * @return list<Project|Service>
     */
    private function publishedVideoOwners(): array
    {
        $hasVideo = fn (Builder $query) => $query->whereNotNull('video_url')
            ->orWhereHas('media', fn (Builder $media) => $media->where('collection_name', Project::VIDEO));

        return [
            ...Service::query()->published()->where($hasVideo)->with('media')->orderBy('name')->get()->all(),
            ...Project::query()->published()->where($hasVideo)->with('media')->orderBy('title')->get()->all(),
        ];
    }

    /**
     * @return list<LaunchIssue>
     */
    private function placeholderRoutes(): array
    {
        $issues = [];

        foreach (Route::getRoutes()->getRoutes() as $route) {
            /** @var RoutingRoute $route */
            if (in_array(PlaceholderPage::class, $route->gatherMiddleware(), true)) {
                $issues[] = new LaunchIssue('Placeholder routes', sprintf(
                    '%s (/%s) is still a placeholder: menus link to it, and it returns 404 in production.',
                    $route->getName() ?? 'unnamed route', ltrim($route->uri(), '/'),
                ));
            }
        }

        return $issues;
    }

    /**
     * @return list<LaunchIssue>
     */
    private function adminAccess(): array
    {
        $issues = [];

        if (config('solta.admin_email_domains', []) === []) {
            $issues[] = new LaunchIssue('Admin access', 'ADMIN_EMAIL_DOMAINS is not set.');
        }

        $panel = Filament::getPanel('admin');
        $admins = User::query()->get()->filter(fn (User $user): bool => $user->canAccessPanel($panel));

        if ($admins->isEmpty()) {
            $issues[] = new LaunchIssue('Admin access', 'No user can sign in to the admin (needs is_admin, or an email at an allowed domain).');
        } elseif (! $admins->contains(fn (User $user): bool => $user->isOwner())) {
            $issues[] = new LaunchIssue('Admin access', 'No admin has the owner role: nobody could see leads or settings.');
        }

        foreach ($admins->reject(fn (User $user): bool => $user->hasTwoFactorEnabled()) as $user) {
            $issues[] = new LaunchIssue('Admin access', "{$user->email} has not set up two-factor sign-in (required for every admin).");
        }

        return $issues;
    }

    /**
     * @return list<LaunchIssue>
     */
    private function serverRendering(): array
    {
        if (! config('inertia.ssr.enabled')) {
            return [new LaunchIssue('SSR', 'Server-side rendering is disabled (INERTIA_SSR_ENABLED).')];
        }

        if (Vite::isRunningHot()) {
            return [];
        }

        try {
            $healthy = Http::timeout(2)->get(rtrim((string) config('inertia.ssr.url'), '/').'/health')->successful();
        } catch (Throwable) {
            $healthy = false;
        }

        return $healthy ? [] : [new LaunchIssue(
            'SSR',
            'The SSR server is not responding at '.config('inertia.ssr.url').' (php artisan inertia:start-ssr, under Supervisor). Pages fall back to client rendering.',
            blocking: false,
        )];
    }
}
