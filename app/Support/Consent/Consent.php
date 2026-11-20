<?php

namespace App\Support\Consent;

use App\Data\ConsentCategoryData;
use App\Data\ConsentData;
use App\Enums\PageType;
use App\Models\Page;
use App\Settings\SiteSettings;
use Illuminate\Http\Request;

/**
 * Cookie consent (PECR). Essential cookies (session, CSRF) need no consent.
 * Optional categories are offered only when switched on in the settings; the
 * choice is stored in a first-party cookie set by the browser, readable here
 * so the server can respect it too.
 *
 * Cookieless analytics (Plausible, Fathom) set no cookies and are not a
 * category: with only those, no banner appears.
 */
final class Consent
{
    public const string COOKIE = 'solta_consent';

    public const int VERSION = 1;

    /** About six months. */
    public const int MAX_AGE_DAYS = 180;

    public const string ATTRIBUTION = 'attribution';

    public const string ATTRIBUTION_COOKIE = 'solta_attribution';

    public const int ATTRIBUTION_DAYS = 30;

    public function __construct(private SiteSettings $site) {}

    /**
     * Optional categories currently offered.
     *
     * @return list<string>
     */
    public function categoryKeys(): array
    {
        return $this->site->attribution_consent_enabled ? [self::ATTRIBUTION] : [];
    }

    public function data(): ConsentData
    {
        $policy = Page::query()
            ->where('type', PageType::Legal)
            ->where('slug', 'cookie-policy')
            ->where('is_published', true)
            ->first();

        return new ConsentData(
            version: self::VERSION,
            cookie: self::COOKIE,
            maxAgeDays: self::MAX_AGE_DAYS,
            categories: array_map(fn (string $key): ConsentCategoryData => new ConsentCategoryData(
                key: $key,
                label: __("site.consent.categories.{$key}.label"),
                description: __("site.consent.categories.{$key}.description"),
            ), $this->categoryKeys()),
            policyHref: $policy ? route('pages.show', $policy->slug, absolute: false) : null,
        );
    }

    /**
     * Whether this request carries consent for an offered category. Cookie
     * format: "v1.attribution:1.other:0" (anything else counts as no consent;
     * see resources/js/lib/consent.ts).
     */
    public function granted(Request $request, string $category): bool
    {
        if (! in_array($category, $this->categoryKeys(), true)) {
            return false;
        }

        $value = $request->cookie(self::COOKIE);
        $value = is_string($value) ? $value : '';

        if (! preg_match('/^v(\d+)((?:\.[a-z_]+:[01])+)$/', $value, $match) || (int) $match[1] !== self::VERSION) {
            return false;
        }

        foreach (explode('.', ltrim($match[2], '.')) as $pair) {
            [$key, $flag] = explode(':', $pair);

            if ($key === $category) {
                return $flag === '1';
            }
        }

        return false;
    }
}
