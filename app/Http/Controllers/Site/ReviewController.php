<?php

namespace App\Http\Controllers\Site;

use App\Actions\Site\BuildPageSections;
use App\Actions\Site\BuildReviewWall;
use App\Actions\Site\SubmitReview;
use App\Data\BreadcrumbData;
use App\Data\Home\HeroSectionData;
use App\Data\Home\SeoData;
use App\Enums\PageSectionType;
use App\Enums\PageType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReviewRequest;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\ReviewInvite;
use App\Models\Service;
use App\Settings\CompanySettings;
use App\Settings\SiteSettings;
use App\Support\PublicCache;
use App\Support\Reviews\ReviewsPage;
use App\Support\Seo\StructuredData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * The review wall (/reviews) and the review form behind a personal invite
 * link (/review/{token}). Invite pages are noindex, never cached, and send no
 * referrer, so the token cannot leak to other sites.
 */
class ReviewController extends Controller
{
    public function index(Request $request, BuildReviewWall $buildWall, BuildPageSections $buildSections, StructuredData $structuredData, CompanySettings $company): Response
    {
        abort_unless(ReviewsPage::available(), 404);

        $service = $request->string('service')->limit(80, '')->toString() ?: null;
        $rating = $request->string('rating')->limit(1, '')->toString() ?: null;
        $source = $request->string('source')->limit(30, '')->toString() ?: null;
        $pageNumber = max(1, $request->integer('page', 1));
        $base = rtrim((string) config('app.url'), '/').'/reviews';

        /** @var array{sections: list<array<string, mixed>>, wall: array<string, mixed>, jsonLd: array<string, mixed>, seo: array{title: string, description: ?string, noindex: bool}} $page */
        $page = PublicCache::remember('reviews.index.'.md5(implode('|', [$service, $rating, $source, $pageNumber])), function () use ($buildWall, $buildSections, $structuredData, $company, $service, $rating, $source, $pageNumber): array {
            $breadcrumbs = [
                new BreadcrumbData(__('site.breadcrumbs.home'), route('home', absolute: false)),
                new BreadcrumbData(__('site.reviews.breadcrumb'), null),
            ];
            $sections = $buildSections('reviews', $breadcrumbs);
            $hero = collect($sections)->first(fn ($section): bool => $section instanceof HeroSectionData);
            $meta = PageSection::query()->where('page', 'reviews')->where('type', PageSectionType::Hero)->first()?->seoMeta;
            $heading = $hero instanceof HeroSectionData ? $hero->heading : __('site.reviews.breadcrumb');
            $description = $meta?->meta_description ?: ($hero instanceof HeroSectionData && $hero->intro ? Str::limit($hero->intro, 155) : null);

            return [
                'sections' => array_map(fn ($section): array => $section->toArray(), $sections),
                'wall' => $buildWall($service, $rating, $source, $pageNumber)->toArray(),
                'jsonLd' => $structuredData->forSectionPage($sections, $breadcrumbs),
                'seo' => [
                    'title' => $meta?->meta_title ?: __('site.meta.title', ['page' => $heading, 'company' => $company->trading_name]),
                    'description' => $description,
                    'noindex' => (bool) $meta?->noindex,
                ],
            ];
        });

        // Unfiltered pages are canonical to themselves; filtered views to /reviews.
        $filtered = $page['wall']['service'] || $page['wall']['rating'] || $page['wall']['source'];
        $canonical = ! $filtered && $page['wall']['page'] > 1 ? $base.'?page='.$page['wall']['page'] : $base;
        $seo = new SeoData($page['seo']['title'], $page['seo']['description'], $canonical, $page['seo']['noindex']);

        return Inertia::render('reviews/index', [
            'sections' => $page['sections'],
            'wall' => $page['wall'],
            'seo' => $seo->toArray(),
        ])->withViewData(['seo' => $seo, 'jsonLd' => $page['jsonLd']])->toResponse($request);
    }

    public function create(Request $request, string $token, CompanySettings $company, SiteSettings $site): Response
    {
        $invite = ReviewInvite::findByToken($token);

        if ($invite === null || ! $invite->isOpen()) {
            return $this->unavailable($request, $invite, $company);
        }

        if ($invite->opened_at === null) {
            $invite->forceFill(['opened_at' => now()])->save();
        }

        $lead = $invite->lead;
        $privacy = Page::query()->where('type', PageType::Legal)->where('slug', 'privacy-notice')->where('is_published', true)->first();

        return $this->private(Inertia::render('reviews/create', [
            'seo' => $this->formSeo($company)->toArray(),
            'intro' => $site->review_form_intro,
            'firstName' => Str::before(trim((string) $lead->name), ' '),
            'nameOptions' => array_map(fn (string $format): array => [
                'value' => $format,
                'label' => SubmitReview::displayName((string) $lead->name, $format),
            ], StoreReviewRequest::NAME_FORMATS),
            'serviceId' => $lead->service_id !== null && Service::query()->published()->whereKey($lead->service_id)->exists() ? $lead->service_id : null,
            'services' => Service::query()->published()->orderBy('name')->get(['id', 'name'])
                ->map(fn (Service $service): array => ['value' => (string) $service->id, 'label' => $service->name])->all(),
            'formToken' => Crypt::encryptString((string) now()->timestamp),
            'uploads' => [
                'maxFiles' => StoreReviewRequest::MAX_PHOTOS,
                'maxFileMb' => StoreReviewRequest::MAX_PHOTO_KB / 1024,
                'maxTotalMb' => StoreReviewRequest::MAX_TOTAL_KB / 1024,
                'accept' => '.jpg,.jpeg,.png,.webp,'.implode(',', StoreReviewRequest::PHOTO_TYPES),
            ],
            'turnstile' => [
                'enabled' => (bool) config('services.turnstile.enabled'),
                'siteKey' => (string) config('services.turnstile.site_key'),
            ],
            'privacyHref' => $privacy ? route('pages.show', $privacy->slug, absolute: false) : null,
            'action' => route('reviews.store', $token, absolute: false),
        ])->withViewData(['seo' => $this->formSeo($company)])->toResponse($request));
    }

    public function store(StoreReviewRequest $request, string $token, SubmitReview $submitReview): RedirectResponse
    {
        $invite = ReviewInvite::findByToken($token);

        if ($invite === null || $submitReview($invite, $request) === null) {
            return to_route('reviews.create', $token);
        }

        return to_route('reviews.thanks')->with('review_submitted', true);
    }

    public function thanks(Request $request, CompanySettings $company, SiteSettings $site): Response|RedirectResponse
    {
        if ($request->session()->get('review_submitted') !== true) {
            return to_route('home');
        }

        $seo = new SeoData(
            title: __('site.meta.title', ['page' => __('site.reviews.thanks.title'), 'company' => $company->trading_name]),
            description: null,
            canonical: rtrim((string) config('app.url'), '/').'/review/thanks',
            noindex: true,
        );

        return Inertia::render('reviews/thanks', [
            'seo' => $seo->toArray(),
            'message' => $site->review_thanks_message,
            'reviewsHref' => ReviewsPage::href(),
        ])->withViewData(['seo' => $seo])->toResponse($request);
    }

    /**
     * Unknown links get 404; used, cancelled and expired ones 410, each with its own explanation.
     */
    private function unavailable(Request $request, ?ReviewInvite $invite, CompanySettings $company): Response
    {
        $reason = $invite?->closedReason() ?? 'unknown';
        $seo = $this->formSeo($company);

        $response = Inertia::render('reviews/unavailable', ['seo' => $seo->toArray(), 'reason' => $reason])
            ->withViewData(['seo' => $seo])
            ->toResponse($request);

        return $this->private($response->setStatusCode($reason === 'unknown' ? 404 : 410));
    }

    private function formSeo(CompanySettings $company): SeoData
    {
        return new SeoData(
            title: __('site.meta.title', ['page' => __('site.reviews.form.title'), 'company' => $company->trading_name]),
            description: null,
            canonical: rtrim((string) config('app.url'), '/').'/reviews',
            noindex: true,
        );
    }

    private function private(Response $response): Response
    {
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
