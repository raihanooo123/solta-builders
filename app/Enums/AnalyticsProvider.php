<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Cookieless analytics services. Neither sets cookies or stores personal data,
 * so they load without a consent banner; the cookie policy must still name the
 * one in use.
 */
enum AnalyticsProvider: string implements HasLabel
{
    case Plausible = 'plausible';
    case Fathom = 'fathom';

    public function getLabel(): string
    {
        return match ($this) {
            self::Plausible => 'Plausible',
            self::Fathom => 'Fathom',
        };
    }

    /** What the site ID setting holds for this provider. */
    public function siteIdLabel(): string
    {
        return match ($this) {
            self::Plausible => 'site domain (e.g. soltabuilders.co.uk)',
            self::Fathom => 'site ID (e.g. ABCDEFGH)',
        };
    }

    public function scriptUrl(): string
    {
        return match ($this) {
            self::Plausible => 'https://plausible.io/js/script.js',
            self::Fathom => 'https://cdn.usefathom.com/script.js',
        };
    }

    /**
     * Attributes for the <script> tag besides src and defer. Both scripts
     * record Inertia's client-side page changes (history.pushState) themselves.
     *
     * @return array<string, string>
     */
    public function scriptAttributes(string $siteId): array
    {
        return match ($this) {
            self::Plausible => ['data-domain' => $siteId],
            self::Fathom => ['data-site' => $siteId, 'data-spa' => 'auto'],
        };
    }

    public function isValidSiteId(string $siteId): bool
    {
        return match ($this) {
            self::Plausible => (bool) preg_match('/^(?=.{1,253}$)([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $siteId),
            self::Fathom => (bool) preg_match('/^[A-Z0-9]{5,12}$/', $siteId),
        };
    }
}
