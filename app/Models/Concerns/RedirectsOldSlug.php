<?php

namespace App\Models\Concerns;

use App\Support\Redirects\Redirects;

/**
 * When the slug of a record with a public URL changes, its old URL gets a 301
 * to the new one (see Redirects::pathMoved).
 */
trait RedirectsOldSlug
{
    /**
     * The public path for a slug, e.g. "/services/{slug}".
     */
    abstract public static function publicPathFor(string $slug): string;

    public static function bootRedirectsOldSlug(): void
    {
        static::updated(function (self $model): void {
            $old = $model->getOriginal('slug');

            if (! $model->wasChanged('slug') || ! is_string($old) || $old === '') {
                return;
            }

            app(Redirects::class)->pathMoved(
                static::publicPathFor($old),
                static::publicPathFor((string) $model->getAttribute('slug')),
            );
        });
    }
}
