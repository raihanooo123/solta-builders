<?php

namespace App\Support\Estimator;

use App\Data\Home\EstimatorData;
use App\Data\Home\EstimatorOptionData;
use App\Data\Home\EstimatorServiceData;
use App\Enums\EstimatorUnit;
use App\Models\EstimatorRule;
use App\Models\Service;
use App\Settings\CompanySettings;
use App\Settings\SiteSettings;
use App\Support\Markdown;

/**
 * Estimator inputs for published services that have an active rule. Demo
 * rules are hidden by the demo scope (and never count in the launch check).
 */
class BuildEstimator
{
    public function __construct(
        private SiteSettings $site,
        private CompanySettings $company,
    ) {}

    public function enabled(): bool
    {
        return $this->site->estimator_enabled;
    }

    /**
     * The active rule for a published service, if any.
     */
    public function ruleFor(int $serviceId): ?EstimatorRule
    {
        return EstimatorRule::query()
            ->active()
            ->where('service_id', $serviceId)
            ->whereHas('service', fn ($query) => $query->published())
            ->orderBy('sort_order')
            ->orderBy('id')
            ->first();
    }

    /**
     * Finish keys a rule offers: the site-wide levels it has a multiplier for.
     *
     * @return list<string>
     */
    public function finishKeys(EstimatorRule $rule): array
    {
        return array_values(array_filter(
            array_column($this->site->estimator_finishes, 'key'),
            fn (string $key): bool => isset($rule->finish_multipliers[$key]),
        ));
    }

    public function __invoke(?int $onlyServiceId = null): EstimatorData
    {
        $rules = EstimatorRule::query()
            ->active()
            ->with('service')
            ->whereHas('service', fn ($query) => $query->published())
            ->when($onlyServiceId, fn ($query) => $query->where('service_id', $onlyServiceId))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->unique('service_id');

        $services = [];

        foreach ($rules as $rule) {
            /** @var Service $service */
            $service = $rule->service;
            $perProject = $rule->unit === EstimatorUnit::Project;

            $services[] = new EstimatorServiceData(
                serviceId: $service->id,
                name: $service->name,
                slug: $service->slug,
                quantityLabel: $perProject ? null : ($rule->quantity_label ?: self::text('site.estimate.quantity')),
                quantityUnit: $perProject ? null : self::text('site.estimate.units.'.$rule->unit->value),
                unit: $rule->unit->value,
                minQuantity: $perProject ? null : (float) ($rule->min_quantity ?? 1),
                maxQuantity: $perProject ? null : (float) ($rule->max_quantity ?? 10000),
                finishes: array_values(array_map(
                    fn (array $finish): EstimatorOptionData => new EstimatorOptionData($finish['key'], $finish['label'], $finish['description']),
                    array_filter($this->site->estimator_finishes, fn (array $finish): bool => isset($rule->finish_multipliers[$finish['key']])),
                )),
                extras: array_map(fn (array $extra): EstimatorOptionData => new EstimatorOptionData($extra['key'], $extra['label']), $rule->extras ?? []),
                notesHtml: Markdown::toHtml($rule->notes),
            );
        }

        return new EstimatorData(
            services: $services,
            vatNote: $this->company->vat_registered ? __('site.estimate.vat_registered') : __('site.estimate.vat_not_registered'),
            disclaimer: $this->site->estimator_disclaimer,
            endpoint: route('estimate.calculate', absolute: false),
            emailEndpoint: route('estimate.email', absolute: false),
            turnstileSiteKey: config('services.turnstile.enabled') ? (string) config('services.turnstile.site_key') : null,
        );
    }

    private static function text(string $key): string
    {
        $text = __($key);

        return is_string($text) ? $text : '';
    }
}
