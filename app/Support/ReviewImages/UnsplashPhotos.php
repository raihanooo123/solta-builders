<?php

namespace App\Support\ReviewImages;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Unsplash API (https://unsplash.com/documentation). Follows the API
 * guidelines: the download endpoint is triggered for every photo used, and
 * the photographer is credited with a link back to Unsplash.
 */
final class UnsplashPhotos implements StockPhotoSource
{
    private const string API = 'https://api.unsplash.com';

    private const string REFERRAL = 'utm_source=solta_builders_review&utm_medium=referral';

    public function __construct(private string $accessKey) {}

    private int $requests = 0;

    private ?int $remaining = null;

    public function requestsMade(): int
    {
        return $this->requests;
    }

    public function requestsRemaining(): ?int
    {
        return $this->remaining;
    }

    public function downloadCost(): int
    {
        return 1;
    }

    public function name(): string
    {
        return 'Unsplash';
    }

    public function search(string $query): array
    {
        $response = $this->client()->get(self::API.'/search/photos', [
            'query' => $query,
            'orientation' => 'landscape',
            'per_page' => 15,
            'content_filter' => 'high',
        ]);
        $this->guard($response);

        $photos = [];

        foreach ((array) $response->json('results', []) as $result) {
            if (! is_array($result) || ! isset($result['id'], $result['urls']['raw'], $result['links']['html'], $result['user']['name'])) {
                continue;
            }

            $photos[] = new StockPhoto(
                provider: 'Unsplash',
                id: (string) $result['id'],
                width: (int) ($result['width'] ?? 0),
                downloadUrl: (string) $result['urls']['raw'],
                pageUrl: $result['links']['html'].'?'.self::REFERRAL,
                photographer: (string) $result['user']['name'],
                photographerUrl: ($result['user']['links']['html'] ?? 'https://unsplash.com').'?'.self::REFERRAL,
                description: $result['alt_description'] ?? $result['description'] ?? null,
                downloadTrackingUrl: $result['links']['download_location'] ?? null,
                keywords: implode(' ', array_filter([
                    $result['alt_description'] ?? null,
                    $result['description'] ?? null,
                    ...array_map(fn ($tag) => is_array($tag) ? ($tag['title'] ?? null) : null, (array) ($result['tags'] ?? [])),
                ], 'is_string')),
            );
        }

        return $photos;
    }

    public function download(StockPhoto $photo, int $minWidth, string $directory): string
    {
        if ($photo->downloadTrackingUrl !== null) {
            $this->guard($this->client()->get($photo->downloadTrackingUrl));
        }

        $separator = str_contains($photo->downloadUrl, '?') ? '&' : '?';
        $width = max($minWidth, 1600);
        $url = $photo->downloadUrl.$separator."w={$width}&fm=jpg&q=82&fit=max";

        $response = Http::timeout(60)->get($url);

        if (! $response->successful()) {
            throw new RuntimeException("Download failed ({$response->status()}): {$photo->pageUrl}");
        }

        $path = $directory.'/unsplash-'.$photo->id.'.jpg';
        file_put_contents($path, $response->body());

        return $path;
    }

    private function client(): PendingRequest
    {
        return Http::timeout(20)->acceptJson()->withHeaders([
            'Authorization' => 'Client-ID '.$this->accessKey,
            'Accept-Version' => 'v1',
        ]);
    }

    private function guard(Response $response): void
    {
        $this->requests++;
        $header = $response->header('X-Ratelimit-Remaining');
        $this->remaining = is_numeric($header) ? (int) $header : $this->remaining;

        if ($response->status() === 429 || ($response->status() === 403 && str_contains(strtolower($response->body()), 'rate limit'))) {
            throw new RateLimited('Unsplash rate limit reached (demo keys allow 50 requests an hour).');
        }

        if (! $response->successful()) {
            throw new RuntimeException("Unsplash API error {$response->status()}: ".mb_substr($response->body(), 0, 200));
        }
    }
}
