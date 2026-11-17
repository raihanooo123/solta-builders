<?php

namespace App\Models;

use App\Enums\CoverageOutcome;
use App\Enums\CoverageRuleType;
use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\IsDemoContent;
use Database\Factories\CoverageRuleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A rule used by the postcode checker. When several rules match, the highest priority wins.
 */
#[Fillable([
    'type', 'value', 'centre_postcode', 'centre_latitude', 'centre_longitude', 'radius_miles',
    'outcome', 'priority', 'area_id', 'label', 'notes', 'is_active', 'is_demo',
])]
class CoverageRule extends Model
{
    /** @use HasFactory<CoverageRuleFactory> */
    use FlushesPublicCache, HasFactory, IsDemoContent;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => CoverageRuleType::class,
            'outcome' => CoverageOutcome::class,
            'centre_latitude' => 'decimal:6',
            'centre_longitude' => 'decimal:6',
            'radius_miles' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (CoverageRule $rule): void {
            if ($rule->value !== null) {
                $rule->value = strtoupper(str_replace(' ', '', $rule->value));
            }
        });
    }

    /**
     * @return BelongsTo<Area, $this>
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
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
