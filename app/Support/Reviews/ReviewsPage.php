<?php

namespace App\Support\Reviews;

use App\Models\Testimonial;
use App\Support\PublicCache;

/**
 * /reviews is shown only once at least one review is published; until then
 * the route returns 404 and menu links, "Read all reviews" links and the
 * sitemap entry are left out.
 */
final class ReviewsPage
{
    public static function available(): bool
    {
        return (bool) PublicCache::remember('reviews.available', fn (): bool => Testimonial::query()->published()->exists());
    }

    public static function href(): ?string
    {
        return self::available() ? route('reviews.index', absolute: false) : null;
    }
}
