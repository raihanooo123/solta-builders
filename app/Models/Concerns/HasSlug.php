<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Fills a unique `slug` from the model's source attribute when one isn't given.
 */
trait HasSlug
{
    public static function bootHasSlug(): void
    {
        static::saving(function (self $model): void {
            if (filled($model->getAttribute('slug'))) {
                return;
            }

            $model->setAttribute('slug', $model->uniqueSlugFrom(
                (string) $model->getAttribute($model->slugSourceAttribute()),
            ));
        });
    }

    /**
     * The attribute the slug is generated from.
     */
    protected function slugSourceAttribute(): string
    {
        return 'name';
    }

    protected function uniqueSlugFrom(string $value): string
    {
        $base = Str::slug($value);
        $slug = $base;
        $suffix = 2;

        while (static::query()
            ->withoutGlobalScopes()
            ->where('slug', $slug)
            ->when($this->exists, fn ($query) => $query->whereKeyNot($this->getKey()))
            ->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
