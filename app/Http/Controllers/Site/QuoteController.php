<?php

namespace App\Http\Controllers\Site;

use App\Actions\Site\CreateLead;
use App\Data\Home\SeoData;
use App\Enums\BudgetBand;
use App\Enums\CustomerType;
use App\Enums\LeadTimeframe;
use App\Enums\PageType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreQuoteRequest;
use App\Models\Page;
use App\Models\Project;
use App\Models\Service;
use App\Settings\CompanySettings;
use App\Support\Consent\Consent;
use App\Support\Enquiries\NextSteps;
use App\Support\Estimator\Estimate;
use App\Support\Estimator\EstimateDetails;
use App\Support\Estimator\EstimateToken;
use App\Support\Postcodes\Postcode;
use App\Support\Protection\Protection;
use App\Support\PublicCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Inertia\Inertia;
use Inertia\Response;

class QuoteController extends Controller
{
    /**
     * Attribution: UTM parameters on the quote page's own URL; or, with
     * "attribution" consent, those remembered from the landing page.
     */
    public const array UTM_KEYS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'];

    public function create(Request $request, CompanySettings $company, Consent $consent): Response
    {
        $seo = new SeoData(
            title: __('site.meta.title', ['page' => __('site.quote.title'), 'company' => $company->trading_name]),
            description: __('site.quote.meta_description', ['company' => $company->trading_name]),
            canonical: rtrim((string) config('app.url'), '/').'/quote',
        );

        $attribution = $this->attribution($request, $consent);

        $estimateToken = (string) $request->query('estimate', '');
        $estimate = EstimateToken::read($estimateToken);

        // "Planning a similar project?": a published project, by slug; anything else is ignored.
        $similar = Project::query()->published()->where('slug', $request->string('project')->limit(160, '')->toString())->first(['id', 'slug', 'title']);

        return Inertia::render('quote/create', [
            'seo' => $seo->toArray(),
            'initial' => [
                'postcode' => Postcode::parse((string) $request->query('postcode'))->formatted ?? '',
                'service_id' => Service::query()->published()->whereKey($estimate['inputs']['service_id'] ?? $request->integer('service'))->value('id'),
                'utm' => $attribution['utm'],
                'landing_page' => $attribution['landing_page'],
                'referrer' => $attribution['referrer'],
                'similar_project' => $similar?->slug,
            ],
            'similarProject' => $similar === null ? null : ['slug' => $similar->slug, 'title' => $similar->title],
            // Trust panel beside the form; null while there is nothing to show.
            'protection' => PublicCache::remember('quote.protection', fn (): ?array => Protection::isEmpty($summary = Protection::summary()) ? null : $summary->toArray()),
            'formToken' => Crypt::encryptString((string) now()->timestamp),
            'services' => Service::query()->published()->orderBy('name')->get(['id', 'name'])
                ->map(fn (Service $service): array => ['value' => (string) $service->id, 'label' => $service->name])->all(),
            'options' => [
                'customerTypes' => self::options(CustomerType::cases()),
                'timeframes' => self::options(LeadTimeframe::cases()),
                'budgetBands' => self::options(BudgetBand::cases()),
                'contactMethods' => collect(StoreQuoteRequest::CONTACT_METHODS)
                    ->map(fn (string $method): array => ['value' => $method, 'label' => __('site.quote.contact_methods.'.$method)])->all(),
            ],
            'uploads' => [
                'maxFiles' => StoreQuoteRequest::MAX_FILES,
                'maxFileMb' => StoreQuoteRequest::MAX_FILE_KB / 1024,
                'maxTotalMb' => StoreQuoteRequest::MAX_TOTAL_KB / 1024,
                'accept' => '.jpg,.jpeg,.png,.webp,.heic,.heif,.pdf,'.implode(',', StoreQuoteRequest::FILE_TYPES),
            ],
            'turnstile' => [
                'enabled' => (bool) config('services.turnstile.enabled'),
                'siteKey' => (string) config('services.turnstile.site_key'),
            ],
            'privacyHref' => self::privacyHref(),
            'nextSteps' => NextSteps::toArray(),
            'estimate' => $estimate === null ? null : [
                'token' => $estimateToken,
                'display' => __('site.estimate.range', ['low' => Estimate::money($estimate['low']), 'high' => Estimate::money($estimate['high'])]),
                'vatNote' => $estimate['vat_registered'] ? __('site.estimate.vat_registered') : __('site.estimate.vat_not_registered'),
                // "28 m², standard finish, roof lights": shown with the estimate, and the
                // starting point for an empty description.
                'summary' => EstimateDetails::summary($estimate['inputs']),
            ],
        ])->withViewData(['seo' => $seo]);
    }

    public function store(StoreQuoteRequest $request, CreateLead $createLead): RedirectResponse
    {
        $lead = $createLead($request);

        return to_route('quote.thanks')->with('lead_reference', $lead->reference);
    }

    public function thanks(Request $request, CompanySettings $company): Response|RedirectResponse
    {
        $reference = $request->session()->get('lead_reference');

        if (! is_string($reference)) {
            return to_route('quote.create');
        }

        $seo = new SeoData(
            title: __('site.meta.title', ['page' => __('site.quote.thanks.title'), 'company' => $company->trading_name]),
            description: null,
            canonical: rtrim((string) config('app.url'), '/').'/quote/thanks',
            noindex: true,
        );

        return Inertia::render('quote/thanks', ['reference' => $reference, 'nextSteps' => NextSteps::toArray(), 'seo' => $seo->toArray()])->withViewData(['seo' => $seo]);
    }

    /**
     * The published privacy notice, linked from the consent boxes.
     */
    public static function privacyHref(): ?string
    {
        $privacy = Page::query()->where('type', PageType::Legal)->where('slug', 'privacy-notice')->where('is_published', true)->first();

        return $privacy ? route('pages.show', $privacy->slug, absolute: false) : null;
    }

    /**
     * @return array{utm: array<string, string>, landing_page: string|null, referrer: string|null}
     */
    private function attribution(Request $request, Consent $consent): array
    {
        $clean = fn (mixed $value, int $max): string => mb_substr(trim(is_string($value) ? $value : ''), 0, $max);

        $utm = collect(self::UTM_KEYS)
            ->mapWithKeys(fn (string $key): array => [$key => $clean($request->query($key), 255)])
            ->filter()
            ->all();

        if ($utm !== [] || ! $consent->granted($request, Consent::ATTRIBUTION)) {
            return ['utm' => $utm, 'landing_page' => null, 'referrer' => null];
        }

        $cookie = $request->cookie(Consent::ATTRIBUTION_COOKIE);
        $stored = is_string($cookie) ? json_decode($cookie, true) : null;

        if (! is_array($stored)) {
            return ['utm' => [], 'landing_page' => null, 'referrer' => null];
        }

        $landing = $clean($stored['landing_page'] ?? null, 500);
        $referrer = $clean($stored['referrer'] ?? null, 500);

        return [
            'utm' => collect(self::UTM_KEYS)->mapWithKeys(fn (string $key): array => [$key => $clean($stored[$key] ?? null, 255)])->filter()->all(),
            'landing_page' => str_starts_with($landing, '/') ? $landing : null,
            'referrer' => str_starts_with($referrer, 'https://') || str_starts_with($referrer, 'http://') ? $referrer : null,
        ];
    }

    /**
     * @param  list<CustomerType|LeadTimeframe|BudgetBand>  $cases
     * @return list<array{value: string, label: string}>
     */
    private static function options(array $cases): array
    {
        return array_map(fn (CustomerType|LeadTimeframe|BudgetBand $case): array => ['value' => $case->value, 'label' => $case->getLabel()], $cases);
    }
}
