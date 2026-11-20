import type { ConsentData } from '@/generated/types';

/** Choice per optional category key; essential cookies need no consent. */
export type ConsentChoices = Record<string, boolean>;

const CHANGE_EVENT = 'solta:consent-change';
const OPEN_EVENT = 'solta:open-cookie-settings';

function readCookie(name: string): string | null {
    if (typeof document === 'undefined') {
        return null;
    }

    const prefix = `${name}=`;
    const match = document.cookie
        .split('; ')
        .find((part) => part.startsWith(prefix));

    return match ? match.slice(prefix.length) : null;
}

export function writeCookie(name: string, value: string, maxAgeDays: number) {
    const secure = window.location.protocol === 'https:' ? '; Secure' : '';
    document.cookie = `${name}=${value}; Max-Age=${maxAgeDays * 86400}; Path=/; SameSite=Lax${secure}`;
}

export function deleteCookie(name: string) {
    document.cookie = `${name}=; Max-Age=0; Path=/; SameSite=Lax`;
}

/**
 * The stored choices, or null when the visitor hasn't chosen yet (or chose
 * under an older version, or before a category was added). Format, shared
 * with App\Support\Consent\Consent: "v1.attribution:1.other:0".
 */
export function readConsent(config: ConsentData): ConsentChoices | null {
    const value = readCookie(config.cookie);
    const match = value?.match(/^v(\d+)((?:\.[a-z_]+:[01])+)$/);

    if (!match || Number(match[1]) !== config.version) {
        return null;
    }

    const choices: ConsentChoices = {};

    for (const pair of match[2].slice(1).split('.')) {
        const [key, flag] = pair.split(':');
        choices[key] = flag === '1';
    }

    const answeredAll = config.categories.every(
        (category) => category.key in choices,
    );

    return answeredAll ? choices : null;
}

export function saveConsent(config: ConsentData, choices: ConsentChoices) {
    const pairs = config.categories
        .map((category) => `${category.key}:${choices[category.key] ? 1 : 0}`)
        .join('.');

    writeCookie(
        config.cookie,
        `v${config.version}.${pairs}`,
        config.maxAgeDays,
    );
    window.dispatchEvent(new CustomEvent(CHANGE_EVENT, { detail: choices }));
}

export function hasConsent(config: ConsentData, key: string): boolean {
    return (
        config.categories.some((category) => category.key === key) &&
        readConsent(config)?.[key] === true
    );
}

export function onConsentChange(callback: () => void): () => void {
    window.addEventListener(CHANGE_EVENT, callback);

    return () => window.removeEventListener(CHANGE_EVENT, callback);
}

/** Opens the preferences dialog (the footer's "Cookie settings" link). */
export function openCookieSettings() {
    window.dispatchEvent(new Event(OPEN_EVENT));
}

export function onOpenCookieSettings(callback: () => void): () => void {
    window.addEventListener(OPEN_EVENT, callback);

    return () => window.removeEventListener(OPEN_EVENT, callback);
}
