import { Link, router, usePage } from '@inertiajs/react';
import { useEffect, useId, useState } from 'react';
import { ToneProvider } from '@/components/site/tone';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { captureAttribution } from '@/lib/attribution';
import type { ConsentChoices } from '@/lib/consent';
import { onOpenCookieSettings, readConsent, saveConsent } from '@/lib/consent';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { useMobileActionBar } from './mobile-action-bar';

/**
 * Cookie banner and preferences (PECR). Shown only when an optional category
 * is offered; nothing optional runs until it is accepted. "Accept all" and
 * "Reject all" are equally prominent. Rendered after hydration, since the
 * choice lives in a browser cookie (no layout shift: it is fixed-position).
 */
export function CookieConsent() {
    const { consent } = usePage().props;
    const t = useTranslations();
    const actionBar = useMobileActionBar();
    const headingId = useId();
    const [mounted, setMounted] = useState(false);
    const [choices, setChoices] = useState<ConsentChoices | null>(null);
    const [draft, setDraft] = useState<ConsentChoices>({});
    const [open, setOpen] = useState(false);
    const [announcement, setAnnouncement] = useState('');
    const offered = consent.categories.length > 0;

    useEffect(() => {
        setMounted(true);
        setChoices(readConsent(consent));
    }, [consent]);

    // Attribution is captured on arrival and on every page change (with consent only).
    useEffect(() => {
        if (!offered) {
            return;
        }

        captureAttribution(consent);

        return router.on('navigate', () => captureAttribution(consent));
    }, [consent, offered]);

    useEffect(
        () =>
            onOpenCookieSettings(() => {
                setDraft(readConsent(consent) ?? {});
                setOpen(true);
            }),
        [consent],
    );

    if (!offered || !mounted) {
        return null;
    }

    const save = (next: ConsentChoices) => {
        const complete = Object.fromEntries(
            consent.categories.map((category) => [
                category.key,
                next[category.key] === true,
            ]),
        );

        saveConsent(consent, complete);
        setChoices(complete);
        setOpen(false);
        setAnnouncement(t('site.consent.saved'));
        captureAttribution(consent);

        // The banner's buttons disappear: keep keyboard focus on the page.
        window.requestAnimationFrame(() =>
            document.getElementById('main')?.focus({ preventScroll: true }),
        );
    };

    const all = (value: boolean) =>
        Object.fromEntries(
            consent.categories.map((category) => [category.key, value]),
        );

    return (
        <>
            <p role="status" className="sr-only">
                {announcement}
            </p>

            {choices === null && !open && (
                <ToneProvider value="white">
                    <section
                        aria-labelledby={headingId}
                        className={cn(
                            'tone-white fixed inset-x-0 z-50 border-t border-border shadow-[0_-4px_16px_rgb(0_0_0/0.08)] print:hidden',
                            actionBar.visible
                                ? 'bottom-[calc(4.0625rem+env(safe-area-inset-bottom))] lg:bottom-0'
                                : 'bottom-0 pb-[env(safe-area-inset-bottom)]',
                        )}
                    >
                        <div className="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-5 sm:px-6 lg:flex-row lg:items-center lg:justify-between lg:gap-8 lg:px-8">
                            <div className="flex max-w-3xl flex-col gap-1">
                                <h2
                                    id={headingId}
                                    className="font-heading text-h4 font-semibold text-heading"
                                >
                                    {t('site.consent.heading')}
                                </h2>
                                <p className="text-sm text-muted-foreground">
                                    {t('site.consent.body')}{' '}
                                    {consent.policyHref && (
                                        <Link
                                            href={consent.policyHref}
                                            className="text-link underline underline-offset-4"
                                        >
                                            {t('site.consent.policy')}
                                        </Link>
                                    )}
                                </p>
                            </div>
                            <div className="flex shrink-0 flex-col gap-2 sm:flex-row">
                                <Button onClick={() => save(all(true))}>
                                    {t('site.consent.accept_all')}
                                </Button>
                                <Button onClick={() => save(all(false))}>
                                    {t('site.consent.reject_all')}
                                </Button>
                                <Button
                                    variant="outline"
                                    onClick={() => {
                                        setDraft({});
                                        setOpen(true);
                                    }}
                                >
                                    {t('site.consent.manage')}
                                </Button>
                            </div>
                        </div>
                    </section>
                </ToneProvider>
            )}

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="tone-white max-h-[calc(100svh-2rem)] overflow-y-auto">
                    <DialogHeader>
                        <DialogTitle className="font-heading text-h4 font-semibold text-heading">
                            {t('site.consent.preferences_title')}
                        </DialogTitle>
                        <DialogDescription className="text-muted-foreground">
                            {t('site.consent.preferences_intro')}
                        </DialogDescription>
                    </DialogHeader>

                    <ul className="flex flex-col gap-4">
                        <li className="flex gap-3">
                            <Checkbox
                                id={`${headingId}-essential`}
                                checked
                                disabled
                                aria-describedby={`${headingId}-essential-description`}
                                className="mt-0.5"
                            />
                            <div>
                                <label
                                    htmlFor={`${headingId}-essential`}
                                    className="font-semibold text-foreground"
                                >
                                    {t('site.consent.essential')}{' '}
                                    <span className="font-normal text-muted-foreground">
                                        ({t('site.consent.always_on')})
                                    </span>
                                </label>
                                <p
                                    id={`${headingId}-essential-description`}
                                    className="text-sm text-muted-foreground"
                                >
                                    {t('site.consent.essential_description')}
                                </p>
                            </div>
                        </li>
                        {consent.categories.map((category) => (
                            <li key={category.key} className="flex gap-3">
                                <Checkbox
                                    id={`${headingId}-${category.key}`}
                                    checked={draft[category.key] === true}
                                    onCheckedChange={(value) =>
                                        setDraft((current) => ({
                                            ...current,
                                            [category.key]: value === true,
                                        }))
                                    }
                                    aria-describedby={`${headingId}-${category.key}-description`}
                                    className="mt-0.5"
                                />
                                <div>
                                    <label
                                        htmlFor={`${headingId}-${category.key}`}
                                        className="font-semibold text-foreground"
                                    >
                                        {category.label}
                                    </label>
                                    <p
                                        id={`${headingId}-${category.key}-description`}
                                        className="text-sm text-muted-foreground"
                                    >
                                        {category.description}
                                    </p>
                                </div>
                            </li>
                        ))}
                    </ul>

                    <DialogFooter className="flex-col gap-2 sm:flex-row sm:justify-start">
                        <Button onClick={() => save(draft)}>
                            {t('site.consent.save')}
                        </Button>
                        <Button onClick={() => save(all(false))}>
                            {t('site.consent.reject_all')}
                        </Button>
                        <Button onClick={() => save(all(true))}>
                            {t('site.consent.accept_all')}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}
