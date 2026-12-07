<?php

namespace App\Support\Postcodes;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * postcodes.io lookups: whether a postcode (or a district, its outward code)
 * exists, and its coordinates. Answers are cached; when the service is off,
 * slow or failing the result is "unavailable" and callers fall back to rules
 * that need no coordinates.
 */
class PostcodeLookup
{
    /** An outward code on its own: "LU1", "SW1A", "N1". */
    private const string DISTRICT_PATTERN = '/^[A-PR-UWYZ][A-HK-Y]?\d[A-Z\d]?$/';

    public function find(Postcode $postcode): PostcodeLookupResult
    {
        return $this->lookup('postcodes', str_replace(' ', '', $postcode->formatted), $postcode->formatted);
    }

    /**
     * The centre of a postcode district (e.g. "LU1").
     */
    public function findDistrict(string $district): PostcodeLookupResult
    {
        $district = strtoupper(str_replace(' ', '', $district));

        if (preg_match(self::DISTRICT_PATTERN, $district) !== 1) {
            return PostcodeLookupResult::notFound();
        }

        return $this->lookup('outcodes', $district, $district);
    }

    /**
     * A full postcode or a district, whichever was typed.
     */
    public function locate(?string $input): PostcodeLookupResult
    {
        $postcode = Postcode::parse($input);

        return $postcode !== null ? $this->find($postcode) : $this->findDistrict((string) $input);
    }

    private function lookup(string $endpoint, string $cacheKey, string $query): PostcodeLookupResult
    {
        if (! config('services.postcodes_io.enabled')) {
            return PostcodeLookupResult::unavailable();
        }

        $key = "postcodes-io:{$endpoint}:{$cacheKey}";
        $cached = Cache::get($key);

        if ($cached instanceof PostcodeLookupResult) {
            return $cached;
        }

        try {
            $response = Http::timeout((int) config('services.postcodes_io.timeout'))
                ->acceptJson()
                ->get(rtrim((string) config('services.postcodes_io.url'), '/')."/{$endpoint}/".rawurlencode($query));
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
