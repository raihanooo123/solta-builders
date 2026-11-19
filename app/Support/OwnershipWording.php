<?php

namespace App\Support;

use App\Settings\CompanySettings;

/**
 * Detects wording that presents work as Solta's own ("our", "we built",
 * the company name…). Used to keep alt text and captions of images that are
 * not our own work from claiming them.
 */
final class OwnershipWording
{
    private const string PATTERN = '/\b(our|ours|we|we\'ve|we\'re|us)\b/iu';

    public static function claimsOwnership(?string $text): bool
    {
        if (blank($text)) {
            return false;
        }

        $text = str_replace(['’', '‘'], "'", (string) $text);

        if (preg_match(self::PATTERN, $text) === 1) {
            return true;
        }

        $company = app(CompanySettings::class);

        foreach (array_filter([$company->trading_name, $company->legal_name, strtok($company->trading_name, ' ') ?: null]) as $name) {
            if (mb_stripos($text, (string) $name) !== false) {
                return true;
            }
        }

        return false;
    }
}
