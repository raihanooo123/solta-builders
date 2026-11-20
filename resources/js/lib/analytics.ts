import { usePage } from '@inertiajs/react';
import { useCallback } from 'react';

/**
 * Goals sent to the cookieless analytics provider (if one is configured).
 * Set the same names up as goals in Plausible or Fathom. No personal data.
 */
export const GOALS = {
    quoteSubmitted: 'Quote submitted',
    estimateCalculated: 'Estimate calculated',
} as const;

type Goal = (typeof GOALS)[keyof typeof GOALS];

declare global {
    interface Window {
        plausible?: (event: string) => void;
        fathom?: { trackEvent: (event: string) => void };
    }
}

export function useTrackGoal(): (goal: Goal) => void {
    const provider = usePage().props.site.analytics;

    return useCallback(
        (goal: Goal) => {
            try {
                if (provider === 'plausible') {
                    window.plausible?.(goal);
                } else if (provider === 'fathom') {
                    window.fathom?.trackEvent(goal);
                }
            } catch {
                // Analytics must never break the page.
            }
        },
        [provider],
    );
}
