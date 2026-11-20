<?php

namespace App\Support\ReviewImages;

interface StockPhotoSource
{
    public function name(): string;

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
