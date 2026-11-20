<?php

namespace App\Http\Controllers\Site;

use App\Data\BreadcrumbData;
use App\Data\Home\SeoData;
use App\Enums\EstimatorUnit;
use App\Http\Controllers\Controller;
use App\Settings\CompanySettings;
use App\Support\Estimator\BuildEstimator;
use App\Support\Estimator\CalculateEstimate;
use App\Support\Estimator\EstimateToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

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
            'quoteHref' => route('quote.create', ['service' => $rule->service_id, 'estimate' => $token], absolute: false),
        ]);
    }
}
