import { usePage } from '@inertiajs/react';

function pathOf(url: string): string {
    const path = new URL(url, 'http://localhost').pathname.replace(/\/+$/, '');

    return path === '' ? '/' : path;
}

/**
 * Matches links against the current page: `isCurrent` for the exact page
 * (aria-current="page"), `isInSection` for it or any page below it.
 */
export function useCurrentUrl() {
    const current = pathOf(usePage().url);

    return {
        isCurrent: (href: string | null | undefined): boolean =>
            !!href && pathOf(href) === current,
        isInSection: (href: string | null | undefined): boolean => {
            if (!href) {
                return false;
            }

            const path = pathOf(href);

            return path === '/'
                ? current === '/'
                : current === path || current.startsWith(`${path}/`);
        },
    };
}
