import { router } from '@inertiajs/react';
import { useEffect, useRef } from 'react';
import type { ReactNode } from 'react';
import { MobileActionBar } from '@/components/site/layout/mobile-action-bar';
import { SiteFooter } from '@/components/site/layout/site-footer';
import { SiteHeader } from '@/components/site/layout/site-header';
import { SkipLink } from '@/components/site/layout/skip-link';

/**
 * Persistent layout for every public page.
 */
export default function SiteLayout({ children }: { children: ReactNode }) {
    const mainRef = useRef<HTMLElement>(null);

    // After moving to a different page, put focus on <main> so keyboard and
    // screen-reader users start at the new content rather than on the link they
    // used. Visits that only change the query string (filters) keep focus.
    useEffect(() => {
        let path = window.location.pathname;

        return router.on('navigate', () => {
            if (window.location.pathname === path) {
                return;
            }

            path = window.location.pathname;
            mainRef.current?.focus({ preventScroll: true });
        });
    }, []);

    return (
        <div className="flex min-h-svh flex-col">
            <SkipLink />
            <SiteHeader />
            <main
                ref={mainRef}
                id="main"
                tabIndex={-1}
                className="flex-1 focus-visible:outline-none"
            >
                {children}
            </main>
            <SiteFooter />
            <MobileActionBar />
        </div>
    );
}
