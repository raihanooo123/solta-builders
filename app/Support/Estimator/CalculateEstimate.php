<?php

namespace App\Support\Estimator;

use App\Enums\EstimatorUnit;
use App\Models\EstimatorRule;
use App\Settings\CompanySettings;

/**
 * Turns a rule and the visitor's choices into a rounded price range:
 *
 *   max(minimum charge, rate × quantity) × finish multiplier + selected extras
 *
 * calculated for the low and high rates. VAT at 20% is added only when the
 * company is VAT-registered and the rule's rates were entered without VAT.
 * The low figure is rounded down and the high figure up, to £250 below
 * £5,000, £500 up to £20,000 and £1,000 above (no false precision).
 */
class CalculateEstimate
{
    public const int VAT_PERCENT = 20;

    public function __construct(private CompanySettings $company) {}

    /**
     * @param  list<string>  $extras  keys of the rule's extras
     */
    public function __invoke(EstimatorRule $rule, ?float $quantity, string $finish, array $extras = []): Estimate
    {
        $units = $rule->unit === EstimatorUnit::Project ? 1.0 : (float) $quantity;
        $minimum = (float) ($rule->minimum_charge ?? 0);
        $multiplier = (float) ($rule->finish_multipliers[$finish] ?? 1);

        $low = max($minimum, (float) $rule->rate_low * $units) * $multiplier;
        $high = max($minimum, (float) $rule->rate_high * $units) * $multiplier;

        foreach ($rule->extras ?? [] as $extra) {
            if (in_array($extra['key'], $extras, true)) {
                $low += (float) $extra['low'];
                $high += (float) $extra['high'];
            }
        }

        if ($this->company->vat_registered && ! $rule->prices_include_vat) {
            $low *= 1 + self::VAT_PERCENT / 100;
            $high *= 1 + self::VAT_PERCENT / 100;
        }

        $roundedLow = self::roundDown($low);
        $roundedHigh = max($roundedLow, self::roundUp($high));

        return new Estimate(
            low: $roundedLow,
            high: $roundedHigh,
            inputs: [
                'rule_id' => $rule->id,
                'service_id' => $rule->service_id,
                'quantity' => $rule->unit === EstimatorUnit::Project ? null : (float) $quantity,
                'finish' => $finish,
                'extras' => $extras,
            ],
            vatRegistered: $this->company->vat_registered,
        );
    }

    /**
     * The rounding step for a figure of this size.
     */
    public static function step(float $pounds): int
    {
        return match (true) {
            $pounds < 5000 => 250,
            $pounds < 20000 => 500,
            default => 1000,
        };
    }

    public static function roundDown(float $pounds): int
    {
        $step = self::step($pounds);

        return (int) (floor(round($pounds, 2) / $step) * $step);
    }

    public static function roundUp(float $pounds): int
    {
        $step = self::step($pounds);

        return (int) (ceil(round($pounds, 2) / $step) * $step);
    }
}
