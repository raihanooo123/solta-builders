<?php

namespace App\Models;

use App\Models\Concerns\FlushesPublicCache;
use App\Models\Concerns\RecordsAdminActivity;
use App\Support\Redirects\RedirectRules;
use Carbon\CarbonImmutable;
use Database\Factories\RedirectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * An old URL that now redirects (301/302) or is gone (410). Applied only when
 * the requested path would otherwise be a 404, so real content always wins.
 * Saving rejects loops and collapses chains (see RedirectRules).
 *
 * @property int $id
 * @property string $from_path normalised: lower case, leading slash, no trailing slash or query
 * @property string|null $to_path internal path (may include a query) or https URL; null for 410
 * @property int $status_code
 * @property bool $is_active
 * @property int $hits
 * @property CarbonImmutable|null $last_hit_at
 */
#[Fillable(['from_path', 'to_path', 'status_code', 'is_active'])]
class Redirect extends Model
{
    /** @use HasFactory<RedirectFactory> */
    use FlushesPublicCache, HasFactory, RecordsAdminActivity;

    public const array STATUS_CODES = [301, 302, 410];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'is_active' => 'boolean',
            'hits' => 'integer',
            'last_hit_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Redirect $redirect): void {
            app(RedirectRules::class)->prepare($redirect);
        });

        static::saved(function (Redirect $redirect): void {
            app(RedirectRules::class)->repointChainsTo($redirect);
        });
    }

    /**
     * Lower-case, leading slash, no trailing slash or query string.
     */
    public static function normalisePath(string $path): string
    {
        $path = strtolower(rawurldecode((string) parse_url($path, PHP_URL_PATH)));

        return '/'.trim($path, '/');
    }

    public function isGone(): bool
    {
        return $this->status_code === 410;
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
