import { Link, router, usePage } from '@inertiajs/react';
import { ChevronDown, Menu, MessageCircle, Phone } from 'lucide-react';
import { useEffect, useId, useState } from 'react';
import { OpenStatus } from '@/components/site/open-status';
import { ToneProvider } from '@/components/site/tone';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import type {
    HeaderNavigationItemData,
    NavigationLinkData,
} from '@/generated/types';
import { useCurrentUrl } from '@/lib/current-url';
import { useWhatsAppHref } from '@/lib/enquiry-context';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { SmartLink } from './smart-link';

const rowLink =
    'flex min-h-12 w-full items-center justify-between gap-3 rounded-sm px-3 text-lg font-semibold text-heading hover:bg-accent hover:text-accent-foreground';
const subLink =
    'flex min-h-11 items-center rounded-sm px-3 text-base text-foreground hover:bg-accent hover:text-accent-foreground aria-[current=page]:font-semibold aria-[current=page]:text-heading';

/**
 * Below 1024px: a full-height panel (Radix dialog, so focus is trapped, Escape
 * closes it and focus returns to the Menu button). Closes when a visit starts.
 */
export function MobileMenu() {
    const { navigation, company } = usePage().props;
    const t = useTranslations();
    const whatsAppHref = useWhatsAppHref();
    const [open, setOpen] = useState(false);

    useEffect(() => router.on('start', () => setOpen(false)), []);

    return (
        <Sheet open={open} onOpenChange={setOpen}>
            <SheetTrigger asChild>
                <Button variant="outline" size="sm" className="lg:hidden">
                    <Menu aria-hidden />
                    <span>{t('site.header.open_menu')}</span>
                </Button>
            </SheetTrigger>
            <SheetContent
                side="right"
                closeLabel={t('site.header.close_menu')}
                className="tone-white w-full gap-0 overflow-y-auto p-0 sm:max-w-sm"
            >
                <ToneProvider value="white">
                    <div className="flex h-16 shrink-0 items-center border-b border-border px-4">
                        <SheetTitle className="font-heading text-xl font-bold text-heading">
                            {t('site.mobile_menu.title')}
                        </SheetTitle>
                        <SheetDescription className="sr-only">
                            {company.tradingName}
                        </SheetDescription>
                    </div>

                    <nav
                        aria-label={t('site.header.main_navigation')}
                        className="px-2 py-3"
                    >
                        <ul className="flex flex-col gap-0.5">
                            {navigation.header.map((item) => (
                                <li key={item.label}>
                                    <MobileItem item={item} />
                                </li>
                            ))}
                        </ul>
                    </nav>

                    <div className="mt-auto flex flex-col gap-3 border-t border-border p-4">
                        <p className="text-sm font-semibold tracking-[0.08em] text-accent-text uppercase">
                            {t('site.mobile_menu.contact')}
                        </p>
                        <OpenStatus withCallback className="text-sm" />
                        <Button asChild size="lg">
                            <Link href={company.quote.href}>
                                {company.quote.label}
                            </Link>
                        </Button>
                        {company.phone && (
                            <Button asChild variant="secondary" size="lg">
                                <a href={company.phone.href}>
                                    <Phone aria-hidden />
                                    <span className="tabular-nums">
                                        {company.phone.label}
                                    </span>
                                </a>
                            </Button>
                        )}
                        {whatsAppHref && (
                            <Button asChild variant="outline" size="lg">
                                <a href={whatsAppHref}>
                                    <MessageCircle aria-hidden />
                                    {t('site.action_bar.whatsapp_label')}
                                </a>
                            </Button>
                        )}
                    </div>
                </ToneProvider>
            </SheetContent>
        </Sheet>
    );
}

function MobileItem({ item }: { item: HeaderNavigationItemData }) {
    const t = useTranslations();
    const { isCurrent } = useCurrentUrl();
    const panelId = useId();
    const [expanded, setExpanded] = useState(false);
    const hasChildren = item.serviceGroups.length > 0 || item.links.length > 0;

    if (!hasChildren) {
        return (
            <SmartLink
                href={item.href ?? '#'}
                isExternal={item.isExternal}
                aria-current={isCurrent(item.href) ? 'page' : undefined}
                className={rowLink}
            >
                {item.label}
            </SmartLink>
        );
    }

    const parentLink: NavigationLinkData[] = item.href
        ? [{ label: item.label, href: item.href, isExternal: item.isExternal }]
        : [];

    return (
        <>
            <button
                type="button"
                aria-expanded={expanded}
                aria-controls={panelId}
                onClick={() => setExpanded((value) => !value)}
                className={rowLink}
            >
                {item.label}
                <ChevronDown
                    aria-hidden
                    className={cn(
                        'size-5 transition-transform motion-reduce:transition-none',
                        expanded && 'rotate-180',
                    )}
                />
            </button>
            <div id={panelId} hidden={!expanded} className="pb-2 pl-3">
                {item.serviceGroups.length > 0 ? (
                    <>
                        {item.serviceGroups.map((group) => (
                            <div key={group.label} className="mt-2">
                                <p className="px-3 pt-1 pb-1 text-sm font-semibold tracking-[0.08em] text-accent-text uppercase">
                                    {group.label}
                                </p>
                                <SubLinks links={group.links} />
                            </div>
                        ))}
                        {item.href && (
                            <SubLinks
                                links={[
                                    {
                                        label: t('site.header.all_services'),
                                        href: item.href,
                                        isExternal: false,
                                    },
                                ]}
                                className="mt-2 border-t border-border pt-2"
                            />
                        )}
                    </>
                ) : (
                    <SubLinks links={[...parentLink, ...item.links]} />
                )}
            </div>
        </>
    );
}

function SubLinks({
    links,
    className,
}: {
    links: NavigationLinkData[];
    className?: string;
}) {
    const { isCurrent } = useCurrentUrl();

    return (
        <ul className={className}>
            {links.map((link) => (
                <li key={link.href}>
                    <SmartLink
                        href={link.href}
                        isExternal={link.isExternal}
                        aria-current={isCurrent(link.href) ? 'page' : undefined}
                        className={subLink}
                    >
                        {link.label}
                    </SmartLink>
                </li>
            ))}
        </ul>
    );
}
