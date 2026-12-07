import { router, usePage } from '@inertiajs/react';
import { Suspense, lazy, useEffect, useRef, useState } from 'react';
import type { ReactNode } from 'react';
import { FloatingContact } from '@/components/site/layout/floating-contact';
import { MobileActionBar } from '@/components/site/layout/mobile-action-bar';
import { SiteFooter } from '@/components/site/layout/site-footer';
import { SiteHeader } from '@/components/site/layout/site-header';
import { SkipLink } from '@/components/site/layout/skip-link';

// Loaded only when an optional cookie category is offered (no banner otherwise).
const CookieConsent = lazy(() =>
    import('@/components/site/layout/cookie-consent').then((module) => ({
        default: module.CookieConsent,
    })),
);

/**
 * Persistent layout for every public page.
 */
export default function SiteLayout({ children }: { children: ReactNode }) {
    const mainRef = useRef<HTMLElement>(null);
    const offersConsent = usePage().props.consent.categories.length > 0;
    // The banner depends on a browser cookie: mount it after hydration only,
    // so the server never renders (or suspends on) it.
    const [hydrated, setHydrated] = useState(false);

    useEffect(() => setHydrated(true), []);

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
            {/* Early in the tab order when it shows, though fixed to the bottom. */}
            {offersConsent && hydrated && (
                <Suspense fallback={null}>
                    <CookieConsent />
                </Suspense>
            )}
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
            <FloatingContact />
        </div>
    );
}
