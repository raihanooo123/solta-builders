<?php

namespace App\Http\Controllers\Site;

use App\Data\BreadcrumbData;
use App\Data\Home\SeoData;
use App\Enums\EstimatorUnit;
use App\Http\Controllers\Controller;
use App\Mail\EstimateEmail;
use App\Models\EstimatorRule;
use App\Rules\Turnstile;
use App\Settings\CompanySettings;
use App\Support\Estimator\BuildEstimator;
use App\Support\Estimator\CalculateEstimate;
use App\Support\Estimator\Estimate;
use App\Support\Estimator\EstimateDetails;
use App\Support\Estimator\EstimateToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * The cost estimator (/estimate) and its calculation endpoint. Both 404 while
 * the estimator is switched off in Site settings (the default).
 */
class EstimateController extends Controller
{
    public function show(Request $request, BuildEstimator $buildEstimator, CompanySettings $company): Response
    {
        abort_unless($buildEstimator->enabled(), 404);

        $estimator = $buildEstimator();
        $seo = new SeoData(
            title: __('site.meta.title', ['page' => __('site.estimate.title'), 'company' => $company->trading_name]),
            description: __('site.estimate.meta_description'),
            canonical: rtrim((string) config('app.url'), '/').'/estimate',
        );
        $selected = collect($estimator->services)->firstWhere('slug', (string) $request->query('service'));

        return Inertia::render('estimate', [
            'estimator' => $estimator->toArray(),
            'selectedServiceId' => $selected?->serviceId,
            'breadcrumbs' => [
                (new BreadcrumbData(__('site.breadcrumbs.home'), route('home', absolute: false)))->toArray(),
                (new BreadcrumbData(__('site.estimate.title'), null))->toArray(),
            ],
            'seo' => $seo->toArray(),
        ])->withViewData(['seo' => $seo]);
    }

    public function calculate(Request $request, BuildEstimator $buildEstimator, CalculateEstimate $calculate): JsonResponse
    {
        abort_unless($buildEstimator->enabled(), 404);

        $rule = $buildEstimator->ruleFor($request->integer('service_id'));

        $validated = $request->validate([
            'service_id' => ['required', 'integer', fn (string $attribute, mixed $value, \Closure $fail) => $rule ? null : $fail(__('site.estimate.no_rule'))],
            'quantity' => $rule && $rule->unit !== EstimatorUnit::Project
                ? ['required', 'numeric', 'min:'.(float) ($rule->min_quantity ?? 1), 'max:'.(float) ($rule->max_quantity ?? 10000)]
                : ['nullable'],
            'finish' => ['required', 'string', Rule::in($rule ? $buildEstimator->finishKeys($rule) : [])],
            'extras' => ['array'],
            'extras.*' => ['string', Rule::in(array_column($rule->extras ?? [], 'key'))],
        ], [], trans('site.estimate.attributes'));

        abort_if($rule === null, 422);

        $estimate = $calculate($rule, isset($validated['quantity']) ? (float) $validated['quantity'] : null, $validated['finish'], array_values($validated['extras'] ?? []));
        $token = EstimateToken::issue($estimate);

        return response()->json([
            'low' => $estimate->low,
            'high' => $estimate->high,
            'display' => $estimate->display(),
            'vatNote' => $estimate->vatNote(),
            'breakdown' => EstimateDetails::breakdown($rule, $estimate->low, $estimate->high),
            'token' => $token,
            'quoteHref' => route('quote.create', ['service' => $rule->service_id, 'estimate' => $token], absolute: false),
        ]);
    }

    /**
     * "Email me this estimate": the shown estimate (from its token) goes to
     * the address given, once. Nothing is stored and no lead is created.
     */
    public function email(Request $request, BuildEstimator $buildEstimator): JsonResponse
    {
        abort_unless($buildEstimator->enabled(), 404);

        $validated = $request->validate([
            'token' => ['required', 'string', 'max:4000'],
            'email' => ['required', 'string', 'email:rfc', 'max:190'],
            'consent' => ['accepted'],
            'turnstile_token' => [new Turnstile($request->ip())],
            'website' => ['prohibited'],
        ], [
            'consent.accepted' => __('site.estimate.email.consent_required'),
            'website.prohibited' => __('site.validation.spam'),
        ], trans('site.estimate.email.attributes'));

        $data = EstimateToken::read($validated['token']);
        $rule = $data === null ? null : EstimatorRule::query()->active()->whereKey((int) ($data['inputs']['rule_id'] ?? 0))->first();
        $service = $rule?->service;

        if ($data === null || $rule === null || $service === null) {
            throw ValidationException::withMessages(['email' => __('site.estimate.email.expired')]);
        }

        try {
            Mail::to($validated['email'])->send(new EstimateEmail(
                serviceName: $service->name,
                display: __('site.estimate.range', ['low' => Estimate::money($data['low']), 'high' => Estimate::money($data['high'])]),
                vatNote: $data['vat_registered'] ? __('site.estimate.vat_registered') : __('site.estimate.vat_not_registered'),
                summary: EstimateDetails::summary($data['inputs'], $rule),
                breakdown: EstimateDetails::breakdown($rule, $data['low'], $data['high']),
                quoteUrl: route('quote.create', ['service' => $service->id, 'estimate' => $validated['token']]),
            ));
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            throw ValidationException::withMessages(['email' => __('site.estimate.email.failed')]);
        }

        return response()->json(['message' => __('site.estimate.email.sent')]);
    }
}
