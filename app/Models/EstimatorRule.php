<?php

namespace App\Models;

use App\Enums\EstimatorUnit;
use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\IsDemoContent;
use Database\Factories\EstimatorRuleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Guide pricing for the cost estimator.
 *
 * `finish_multipliers` is a map of finish key to multiplier, e.g. {"standard": 1, "premium": 1.35}.
 * `extras` is a list of {key, label, low, high} add-ons priced per project.
 */
#[Fillable([
    'service_id', 'name', 'unit', 'rate_low', 'rate_high', 'minimum_charge',
    'finish_multipliers', 'extras', 'prices_include_vat', 'notes', 'is_active', 'sort_order', 'is_demo',
])]
class EstimatorRule extends Model
{
    /** @use HasFactory<EstimatorRuleFactory> */
    use FlushesPublicCache, HasFactory, IsDemoContent;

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
            'finish_multipliers' => 'array',
            'extras' => 'array',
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
