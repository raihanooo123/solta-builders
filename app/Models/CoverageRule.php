<?php

namespace App\Models;

use App\Enums\CoverageOutcome;
use App\Enums\CoverageRuleType;
use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\IsDemoContent;
use App\Models\Concerns\RecordsAdminActivity;
use Database\Factories\CoverageRuleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property CoverageRuleType $type
 * @property string|null $value
 * @property string|null $centre_postcode
 * @property numeric-string|null $centre_latitude
 * @property numeric-string|null $centre_longitude
 * @property numeric-string|null $radius_miles
 * @property CoverageOutcome $outcome
 * @property int $priority
 * @property string|null $label
 * @property bool $is_active
 *
 * A rule used by the postcode checker (see CheckCoverage): higher priority wins,
 * then the more specific rule (district, area, radius).
 */
#[Fillable([
    'type', 'value', 'centre_postcode', 'centre_latitude', 'centre_longitude', 'radius_miles',
    'outcome', 'priority', 'area_id', 'label', 'notes', 'is_active', 'is_demo',
])]
class CoverageRule extends Model
{
    /** @use HasFactory<CoverageRuleFactory> */
    use FlushesPublicCache, HasFactory, IsDemoContent, RecordsAdminActivity;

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
