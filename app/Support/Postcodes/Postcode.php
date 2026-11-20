<?php

namespace App\Support\Postcodes;

/**
 * A UK postcode, validated by format and split into its parts:
 * "LU1 2AB" → area "LU", district (outward code) "LU1", inward "2AB".
 */
final readonly class Postcode
{
    /** Format check (BS 7666 style), case-insensitive, spaces removed first. */
    private const string PATTERN = '/^(?:GIR0AA|[A-PR-UWYZ](?:\d{1,2}|[A-HK-Y]\d{1,2}|\d[A-HJKPSTUW]|[A-HK-Y]\d[ABEHMNPRV-Y])\d[ABD-HJLNP-UW-Z]{2})$/';

    private function __construct(
        public string $formatted,
        public string $area,
        public string $district,
    ) {}

    public static function parse(?string $input): ?self
    {
        $compact = strtoupper((string) preg_replace('/\s+/', '', (string) $input));

        if (preg_match(self::PATTERN, $compact) !== 1) {
            return null;
        }

        $district = substr($compact, 0, -3);
        $area = (string) preg_replace('/\d.*$/', '', $district);

        return new self($district.' '.substr($compact, -3), $area, $district);
    }

    public static function isValid(?string $input): bool
    {
        return self::parse($input) !== null;
    }
}
