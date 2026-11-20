<?php

namespace App\Support\ReviewImages;

interface StockPhotoSource
{
    public function name(): string;

    /** API requests made so far (image file downloads don't count). */
    public function requestsMade(): int;

    /** Requests left this hour, as last reported by the API (null if unknown). */
    public function requestsRemaining(): ?int;

    /** API requests a download costs besides the file itself (Unsplash: 1, the tracking call). */
    public function downloadCost(): int;

    /**
     * Landscape photos for a search, best matches first.
     *
     * @return list<StockPhoto>
     *
     * @throws RateLimited
     */
    public function search(string $query): array;

    /**
     * Download a photo (at least $minWidth px wide where the original allows)
     * to a local file and return its path.
     *
     * @throws RateLimited
     */
    public function download(StockPhoto $photo, int $minWidth, string $directory): string;
}
