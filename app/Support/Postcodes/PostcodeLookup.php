<?php

namespace App\Support\Postcodes;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * postcodes.io lookups: whether a postcode exists, and its coordinates.
 * Answers are cached; when the service is off, slow or failing the result is
 * "unavailable" and callers fall back to rules that need no coordinates.
 */
class PostcodeLookup
{
    public function find(Postcode $postcode): PostcodeLookupResult
    {
        if (! config('services.postcodes_io.enabled')) {
            return PostcodeLookupResult::unavailable();
        }

        $key = 'postcodes-io:'.str_replace(' ', '', $postcode->formatted);
        $cached = Cache::get($key);

        if ($cached instanceof PostcodeLookupResult) {
            return $cached;
        }

        try {
            $response = Http::timeout((int) config('services.postcodes_io.timeout'))
                ->acceptJson()
                ->get(rtrim((string) config('services.postcodes_io.url'), '/').'/postcodes/'.rawurlencode($postcode->formatted));
        } catch (Throwable) {
            return PostcodeLookupResult::unavailable();
        }

        if ($response->status() === 404) {
            $result = PostcodeLookupResult::notFound();
            Cache::put($key, $result, now()->addDay());

            return $result;
        }

        $latitude = $response->json('result.latitude');
        $longitude = $response->json('result.longitude');

        if (! $response->successful() || ! is_numeric($latitude) || ! is_numeric($longitude)) {
            return PostcodeLookupResult::unavailable();
        }

        $result = PostcodeLookupResult::found((float) $latitude, (float) $longitude);
        Cache::put($key, $result, now()->addDays((int) config('services.postcodes_io.cache_days')));

        return $result;
    }
}
