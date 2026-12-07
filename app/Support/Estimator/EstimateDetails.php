<?php

namespace App\Support\Estimator;

use App\Enums\EstimatorUnit;
use App\Models\EstimatorRule;
use App\Settings\SiteSettings;

/**
 * Words and figures derived from an estimate's inputs: the one-line summary
 * carried into the quote form ("28 m², standard finish, roof lights") and
 * the rule's typical cost breakdown applied to the range.
 */
final class EstimateDetails
{
    /** Parts of the breakdown are rounded to this many pounds. */
    public const int BREAKDOWN_STEP = 50;

    /**
     * @param  array<string, mixed>  $inputs  an Estimate's inputs
     */
    public static function summary(array $inputs, ?EstimatorRule $rule = null): ?string
    {
        $rule ??= EstimatorRule::query()->find($inputs['rule_id'] ?? null);

        if (! $rule instanceof EstimatorRule) {
            return null;
        }

        $parts = [];

        if ($rule->unit !== EstimatorUnit::Project && isset($inputs['quantity'])) {
            $unit = __('site.estimate.units.'.$rule->unit->value);
            $quantity = rtrim(rtrim(number_format((float) $inputs['quantity'], 2, '.', ','), '0'), '.');
            $parts[] = trim($quantity.' '.(is_string($unit) ? $unit : ''));
        }

        $finish = collect(app(SiteSettings::class)->estimator_finishes)->firstWhere('key', $inputs['finish'] ?? null);

        if (is_array($finish)) {
            $parts[] = __('site.estimate.summary_finish', ['finish' => mb_strtolower((string) $finish['label'])]);
        }

        $chosen = is_array($inputs['extras'] ?? null) ? $inputs['extras'] : [];

        foreach ($rule->extras ?? [] as $extra) {
            if (in_array($extra['key'], $chosen, true)) {
                $parts[] = mb_strtolower((string) $extra['label']);
            }
        }

        return $parts === [] ? null : implode(', ', $parts);
    }

    /**
     * The rule's breakdown as parts of the range; empty unless the
     * percentages add up to 100.
     *
     * @return list<array{label: string, percent: int, low: int, high: int, display: string}>
     */
    public static function breakdown(EstimatorRule $rule, int $low, int $high): array
    {
        $rows = array_values(array_filter(
            $rule->cost_breakdown ?? [],
            fn (array $row): bool => filled($row['label']) && (int) $row['percent'] > 0,
        ));

        if ($rows === [] || array_sum(array_map(fn (array $row): int => (int) $row['percent'], $rows)) !== 100) {
            return [];
        }

        return array_map(function (array $row) use ($low, $high): array {
            $percent = (int) $row['percent'];
            $partLow = self::round($low * $percent / 100);
            $partHigh = max($partLow, self::round($high * $percent / 100));

            return [
                'label' => (string) $row['label'],
                'percent' => $percent,
                'low' => $partLow,
                'high' => $partHigh,
                'display' => __('site.estimate.range', ['low' => Estimate::money($partLow), 'high' => Estimate::money($partHigh)]),
            ];
        }, $rows);
    }

    private static function round(float $pounds): int
    {
        return (int) (round($pounds / self::BREAKDOWN_STEP) * self::BREAKDOWN_STEP);
    }
}
