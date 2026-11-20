import type { ConsentData } from '@/generated/types';
import { deleteCookie, hasConsent, writeCookie } from '@/lib/consent';

/** Must match App\Support\Consent\Consent. */
export const ATTRIBUTION_CATEGORY = 'attribution';
const COOKIE = 'solta_attribution';
const MAX_AGE_DAYS = 30;
const UTM_KEYS = [
    'utm_source',
    'utm_medium',
    'utm_campaign',
    'utm_term',
    'utm_content',
] as const;

/**
 * With "attribution" consent, remember the campaign (UTM parameters) of the
 * page the visitor arrived on, with that page and the external referrer, for
 * a later quote request. Without consent nothing is stored, and any earlier
 * record is deleted.
 */
export function captureAttribution(config: ConsentData) {
    if (!hasConsent(config, ATTRIBUTION_CATEGORY)) {
        deleteCookie(COOKIE);

        return;
    }

    const url = new URL(window.location.href);
    const utm: Record<string, string> = {};

    for (const key of UTM_KEYS) {
        const value = url.searchParams.get(key)?.trim();

        if (value) {
            utm[key] = value.slice(0, 120);
        }
    }

    if (Object.keys(utm).length === 0) {
        return;
    }

    let referrer: string | null = null;

    try {
        const from = document.referrer ? new URL(document.referrer) : null;

        // Another site only, without its query string.
        if (from && from.origin !== url.origin) {
            referrer = `${from.origin}${from.pathname}`.slice(0, 500);
        }
    } catch {
        referrer = null;
    }

    const record = {
        ...utm,
        landing_page: `${url.pathname}${url.search}`.slice(0, 500),
        referrer,
    };

    writeCookie(
        COOKIE,
        encodeURIComponent(JSON.stringify(record)),
        MAX_AGE_DAYS,
    );
}
