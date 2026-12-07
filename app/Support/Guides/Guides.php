<?php

namespace App\Support\Guides;

use App\Data\Guides\GuideCardData;
use App\Data\Guides\GuideCostData;
use App\Data\Home\ImageData;
use App\Enums\EstimatorUnit;
use App\Models\Guide;
use App\Models\Service;
use App\Settings\CompanySettings;
use App\Support\Estimator\BuildEstimator;
use App\Support\Estimator\CalculateEstimate;
use App\Support\Estimator\Estimate;
use Illuminate\Database\Eloquent\Builder;

/**
 * Shared guide helpers: whether /guides has anything to show, cards, reading
 * time and the live "Typical cost" figures for cost guides.
 */
final class Guides
{
    /** Words read per minute, for "5 min read". */
    public const int WORDS_PER_MINUTE = 200;

    /** Guides in a strip on a service or area page. */
    public const int STRIP_LIMIT = 3;

    public static function available(): bool
    {
        return Guide::query()->published()->exists();
    }

    public static function href(): ?string
    {
        return self::available() ? route('guides.index', absolute: false) : null;
    }

    public static function card(Guide $guide): GuideCardData
    {
        $media = $guide->heroImage();

        return new GuideCardData(
            title: $guide->title,
            summary: $guide->summary,
            href: route('guides.show', $guide->slug, absolute: false),
            type: $guide->type->value,
            typeLabel: $guide->type->publicLabel(),
            readingTime: self::readingTime($guide->body),
            // Decorative on cards: the title says what the guide is.
            image: $media ? ImageData::card($media, alt: '') : null,
        );
    }

    public static function readingTime(?string $markdown): string
    {
        $words = str_word_count(strip_tags((string) $markdown));
        $minutes = max(1, (int) ceil($words / self::WORDS_PER_MINUTE));

        return trans_choice('site.guides.reading_time', $minutes, ['count' => $minutes]);
    }

    /**
     * Published guides linked to a service, newest reviewed first.
     *
     * @param  callable(Builder<Guide>): mixed  $link
     * @return list<GuideCardData>
     */
    public static function linked(callable $link, int $limit = self::STRIP_LIMIT): array
    {
        $query = Guide::query()->published()->with('media');
        $link($query);

        return array_values($query->orderBy('sort_order')->orderByDesc('last_reviewed_on')->limit($limit)->get()
            ->map(fn (Guide $guide): GuideCardData => self::card($guide))
            ->all());
    }

    /**
     * Live rates for a cost guide's services, while the estimator is on and
     * the service has an active rule. Rates are shown as entered (plus VAT
     * when the company charges it on top); whole-project rules show the
     * rounded range for the standard finish.
     *
     * @return list<GuideCostData>
     */
    public static function costs(Guide $guide): array
    {
        $estimator = app(BuildEstimator::class);

        if (! $estimator->enabled()) {
            return [];
        }

        $company = app(CompanySettings::class);
        $costs = [];

        foreach ($guide->services->filter(fn (Service $service): bool => $service->is_published) as $service) {
            $rule = $estimator->ruleFor($service->id);

            if ($rule === null) {
                continue;
            }

            $addVat = $company->vat_registered && ! $rule->prices_include_vat;
            $vat = $addVat ? 1 + CalculateEstimate::VAT_PERCENT / 100 : 1;

            if ($rule->unit === EstimatorUnit::Project) {
                $finish = $estimator->finishKeys($rule)[0] ?? 'standard';
                $estimate = app(CalculateEstimate::class)($rule, null, $finish);
                $display = $estimate->display();
            } else {
                $display = __('site.guides.cost.per_unit', [
                    'low' => Estimate::money((int) round((float) $rule->rate_low * $vat)),
                    'high' => Estimate::money((int) round((float) $rule->rate_high * $vat)),
                    'unit' => __('site.guides.cost.units.'.$rule->unit->value),
                ]);
            }

            $notes = array_filter([
                $rule->unit !== EstimatorUnit::Project && (float) $rule->minimum_charge > 0
                    ? __('site.guides.cost.minimum', ['amount' => Estimate::money((int) round((float) $rule->minimum_charge * $vat))])
                    : null,
                $company->vat_registered ? __('site.estimate.vat_registered') : __('site.estimate.vat_not_registered'),
            ]);

            $costs[] = new GuideCostData(
                service: $service->name,
                display: $display,
                note: $notes === [] ? null : implode(' ', $notes),
                estimateHref: route('estimate.show', ['service' => $service->slug], absolute: false),
            );
        }

        return $costs;
    }
}
