<?php

namespace App\Support\Seo;

use App\Data\SiteSeoData;
use App\Settings\CompanySettings;
use App\Settings\SiteSettings;
use App\Support\PublicCache;

/**
 * Site-wide sharing defaults and the analytics script, for the shared props
 * and the server-rendered <head>.
 */
final class SiteSeo
{
    public const string LOCALE = 'en_GB';

    public function __construct(
        private CompanySettings $company,
        private SiteSettings $site,
        private ShareImage $shareImage,
    ) {}

    public function data(): SiteSeoData
    {
        /** @var array<string, mixed> $cached */
        $cached = PublicCache::remember('seo.site', fn (): array => (new SiteSeoData(
            siteName: $this->company->trading_name,
            locale: self::LOCALE,
            image: $this->shareImage->current(),
            analytics: $this->analyticsEnabled() ? $this->site->analyticsProvider()?->value : null,
        ))->toArray());

        return SiteSeoData::from($cached);
    }

    /**
     * The analytics <script> (src plus attributes), production only so test
     * and staging visits never reach the statistics.
     *
     * @return array{src: string, attributes: array<string, string>}|null
     */
    public function analyticsScript(): ?array
    {
        $provider = $this->site->analyticsProvider();

        if ($provider === null || ! $this->analyticsEnabled()) {
            return null;
        }

        return [
            'src' => $provider->scriptUrl(),
            'attributes' => $provider->scriptAttributes(trim((string) $this->site->analytics_site_id)),
        ];
    }

    private function analyticsEnabled(): bool
    {
        return app()->isProduction();
    }
}
