import { usePage } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import {
    NavigationMenu,
    NavigationMenuContent,
    NavigationMenuItem,
    NavigationMenuLink,
    NavigationMenuList,
    NavigationMenuTrigger,
    navigationMenuTriggerStyle,
} from '@/components/ui/navigation-menu';
import type {
    HeaderNavigationItemData,
    NavigationLinkData,
} from '@/generated/types';
import { useCurrentUrl } from '@/lib/current-url';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { SmartLink } from './smart-link';

/** Gold bar under the item for the section the visitor is in (decorative). */
const sectionMarker =
    'after:pointer-events-none after:absolute after:inset-x-3 after:bottom-0.5 after:h-0.5 after:bg-gold-500';

/**
 * Header menu from 1024px up. The menu with `serviceGroups` opens a full-width
 * panel of services by category; other parents open a simple list.
 */
export function DesktopNavigation() {
    const { navigation } = usePage().props;
    const t = useTranslations();

    return (
        <NavigationMenu
            viewport={false}
            aria-label={t('site.header.main_navigation')}
            // Radix wraps the list in a position:relative div; make it static so the
            // services panel positions against the header container (full width).
            className="static hidden max-w-none flex-none lg:flex [&>div]:!static"
        >
            <NavigationMenuList className="gap-0.5">
                {navigation.header.map((item) => (
                    <NavigationMenuItem
                        key={item.label}
                        className={
                            item.serviceGroups.length > 0
                                ? 'static'
                                : 'relative'
                        }
                    >
                        <TopLevelItem item={item} />
                    </NavigationMenuItem>
                ))}
            </NavigationMenuList>
        </NavigationMenu>
    );
}

function TopLevelItem({ item }: { item: HeaderNavigationItemData }) {
    const { isCurrent, isInSection } = useCurrentUrl();
    const inSection =
        isInSection(item.href) ||
        item.links.some((link) => isInSection(link.href)) ||
        item.serviceGroups.some((group) =>
            group.links.some((link) => isInSection(link.href)),
        );

    if (item.serviceGroups.length === 0 && item.links.length === 0) {
        return (
            <NavigationMenuLink asChild active={isCurrent(item.href)}>
                <SmartLink
                    href={item.href ?? '#'}
                    isExternal={item.isExternal}
                    aria-current={isCurrent(item.href) ? 'page' : undefined}
                    className={cn(
                        navigationMenuTriggerStyle(),
                        inSection && sectionMarker,
                    )}
                >
                    {item.label}
                </SmartLink>
            </NavigationMenuLink>
        );
    }

    return (
        <>
            <NavigationMenuTrigger className={cn(inSection && sectionMarker)}>
                {item.label}
            </NavigationMenuTrigger>
            <NavigationMenuContent
                className={cn(
                    'z-50 border-border bg-white shadow-lg',
                    item.serviceGroups.length > 0
                        ? 'md:right-0 md:left-0 md:mt-0 md:rounded-t-none md:border-x-0 md:border-t-0'
                        : 'md:left-0 md:min-w-64',
                )}
            >
                {item.serviceGroups.length > 0 ? (
                    <ServicesPanel item={item} />
                ) : (
                    <LinkList
                        links={item.links}
                        parent={item}
                        className="p-3"
                    />
                )}
            </NavigationMenuContent>
        </>
    );
}

function ServicesPanel({ item }: { item: HeaderNavigationItemData }) {
    const t = useTranslations();
    const { isCurrent } = useCurrentUrl();

    return (
        <div className="mx-auto max-w-site px-8 py-8">
            <div className="grid grid-cols-4 gap-x-6 gap-y-8">
                {item.serviceGroups.map((group) => (
                    <div key={group.label}>
                        <p className="mb-2 border-b border-border px-3 pb-2 text-sm font-semibold tracking-[0.08em] text-accent-text uppercase">
                            {group.label}
                        </p>
                        <LinkList links={group.links} />
                    </div>
                ))}
            </div>
            {item.href && (
                <div className="mt-6 border-t border-border pt-4">
                    <NavigationMenuLink asChild active={isCurrent(item.href)}>
                        <SmartLink
                            href={item.href}
                            aria-current={
                                isCurrent(item.href) ? 'page' : undefined
                            }
                            className="inline-flex w-auto font-semibold text-link"
                        >
                            {t('site.header.all_services')}
                            <ArrowRight aria-hidden className="size-4" />
                        </SmartLink>
                    </NavigationMenuLink>
                </div>
            )}
        </div>
    );
}

function LinkList({
    links,
    parent,
    className,
}: {
    links: NavigationLinkData[];
    parent?: HeaderNavigationItemData;
    className?: string;
}) {
    const { isCurrent } = useCurrentUrl();
    const all: NavigationLinkData[] =
        parent?.href !== undefined && parent.href !== null
            ? [
                  {
                      label: parent.label,
                      href: parent.href,
                      isExternal: parent.isExternal,
                  },
                  ...links,
              ]
            : links;

    return (
        <ul className={cn('flex flex-col gap-0.5', className)}>
            {all.map((link) => (
                <li key={link.href}>
                    <NavigationMenuLink asChild active={isCurrent(link.href)}>
                        <SmartLink
                            href={link.href}
                            isExternal={link.isExternal}
                            aria-current={
                                isCurrent(link.href) ? 'page' : undefined
                            }
                        >
                            {link.label}
                        </SmartLink>
                    </NavigationMenuLink>
                </li>
            ))}
        </ul>
    );
}
