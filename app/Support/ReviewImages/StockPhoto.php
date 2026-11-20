<?php

namespace App\Support\ReviewImages;

/**
 * A photo found on Unsplash or Pexels, with what is needed to credit it.
 */
final readonly class StockPhoto
{
    public function __construct(
        public string $provider,
        public string $id,
        public int $width,
        public string $downloadUrl,
        public string $pageUrl,
        public string $photographer,
        public string $photographerUrl,
        public ?string $description,
        /** Unsplash only: must be requested when the photo is downloaded (API guidelines). */
        public ?string $downloadTrackingUrl = null,
        /** Every description and tag the API gave, for filtering. */
        public string $keywords = '',
    ) {}

    /** The source/licence line stored with the media. */
    public function credit(): string
    {
        $licence = $this->provider === 'Unsplash' ? 'Unsplash Licence' : 'Pexels Licence';

        return "Photo by {$this->photographer} on {$this->provider} ({$this->pageUrl}), {$licence}. Local review only, not for production.";
    }
}
