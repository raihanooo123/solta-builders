<?php

namespace App\Models;

use App\Enums\EstimatorUnit;
use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\IsDemoContent;
use App\Models\Concerns\RecordsAdminActivity;
use Carbon\CarbonImmutable;
use Database\Factories\EstimatorRuleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $service_id
 * @property string $name
 * @property EstimatorUnit $unit
 * @property string|null $quantity_label
 * @property numeric-string|null $min_quantity
 * @property numeric-string|null $max_quantity
 * @property numeric-string $rate_low
 * @property numeric-string $rate_high
 * @property numeric-string|null $minimum_charge
 * @property array<string, float|int>|null $finish_multipliers
 * @property list<array{key: string, label: string, low: float|int, high: float|int}>|null $extras
 * @property list<array{label: string, percent: float|int}>|null $cost_breakdown typical split, adding up to 100
 * @property bool $prices_include_vat
 * @property string|null $notes Markdown: assumptions, inclusions and exclusions
 * @property CarbonImmutable|null $last_reviewed_on
 * @property bool $is_active
 * @property bool $is_demo
 * @property-read Service|null $service
 *
 * Guide pricing for the cost estimator (one active rule per service).
 *
 * `finish_multipliers` maps a finish key to its multiplier, e.g.
 * {"standard": 1, "premium": 1.35}; the keys' names and descriptions are
 * site-wide (SiteSettings::$estimator_finishes). `extras` is a list of
 * {key, label, low, high} add-ons per project. Rates are entered including
 * VAT when `prices_include_vat` is true.
 */
#[Fillable([
    'service_id', 'name', 'unit', 'quantity_label', 'min_quantity', 'max_quantity', 'rate_low', 'rate_high', 'minimum_charge',
    'finish_multipliers', 'extras', 'cost_breakdown', 'prices_include_vat', 'notes', 'last_reviewed_on', 'is_active', 'sort_order', 'is_demo',
])]
class EstimatorRule extends Model
{
    /** @use HasFactory<EstimatorRuleFactory> */
    use FlushesPublicCache, HasFactory, IsDemoContent, RecordsAdminActivity;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unit' => EstimatorUnit::class,
            'rate_low' => 'decimal:2',
            'rate_high' => 'decimal:2',
            'minimum_charge' => 'decimal:2',
            'min_quantity' => 'decimal:2',
            'max_quantity' => 'decimal:2',
            'last_reviewed_on' => 'date',
            'finish_multipliers' => 'array',
            'extras' => 'array',
            'cost_breakdown' => 'array',
            'prices_include_vat' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
