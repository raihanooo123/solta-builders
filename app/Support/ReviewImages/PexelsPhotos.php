<?php

namespace App\Support\ReviewImages;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Pexels API (https://www.pexels.com/api/documentation/). Photographers are
 * credited with a link to the photo on Pexels.
 */
final class PexelsPhotos implements StockPhotoSource
{
    private const string API = 'https://api.pexels.com/v1';

    public function __construct(private string $apiKey) {}

    public function name(): string
    {
        return 'Pexels';
    }

    public function search(string $query): array
    {
        $response = $this->client()->get(self::API.'/search', [
            'query' => $query,
            'orientation' => 'landscape',
            'per_page' => 15,
            'locale' => 'en-GB',
        ]);
        $this->guard($response);

        $photos = [];

        foreach ((array) $response->json('photos', []) as $result) {
            if (! is_array($result) || ! isset($result['id'], $result['src']['original'], $result['url'], $result['photographer'])) {
                continue;
            }

            $photos[] = new StockPhoto(
                provider: 'Pexels',
                id: (string) $result['id'],
                width: (int) ($result['width'] ?? 0),
                downloadUrl: (string) $result['src']['original'],
                pageUrl: (string) $result['url'],
                photographer: (string) $result['photographer'],
                photographerUrl: (string) ($result['photographer_url'] ?? 'https://www.pexels.com'),
                description: ($result['alt'] ?? '') !== '' ? (string) $result['alt'] : null,
            );
        }

        return $photos;
    }

    public function download(StockPhoto $photo, int $minWidth, string $directory): string
    {
        $width = max($minWidth, 1600);
        $separator = str_contains($photo->downloadUrl, '?') ? '&' : '?';
        $response = Http::timeout(60)->get($photo->downloadUrl.$separator."auto=compress&cs=tinysrgb&w={$width}");

        if (! $response->successful()) {
            throw new RuntimeException("Download failed ({$response->status()}): {$photo->pageUrl}");
        }

        $path = $directory.'/pexels-'.$photo->id.'.jpg';
        file_put_contents($path, $response->body());

        return $path;
    }

    private function client(): PendingRequest
    {
        return Http::timeout(20)->acceptJson()->withHeaders(['Authorization' => $this->apiKey]);
    }

    private function guard(Response $response): void
    {
        if ($response->status() === 429) {
            throw new RateLimited('Pexels rate limit reached (200 requests an hour).');
        }

        if (! $response->successful()) {
            throw new RuntimeException("Pexels API error {$response->status()}: ".mb_substr($response->body(), 0, 200));
        }
    }
}
