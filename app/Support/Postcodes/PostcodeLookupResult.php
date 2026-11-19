<?php

namespace App\Support\Postcodes;

final readonly class PostcodeLookupResult
{
    private function __construct(
        public bool $available,
        public bool $exists,
        public ?float $latitude = null,
        public ?float $longitude = null,
    ) {}

    public static function found(float $latitude, float $longitude): self
    {
        return new self(true, true, $latitude, $longitude);
    }

    /** postcodes.io answered: no such postcode. */
    public static function notFound(): self
    {
        return new self(true, false);
    }

    /** Lookup off, slow or failing: existence and coordinates unknown. */
    public static function unavailable(): self
    {
        return new self(false, true);
    }

    public function hasCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }
}
