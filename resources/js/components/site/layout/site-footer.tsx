import { Link, usePage } from '@inertiajs/react';
import { Container } from '@/components/site/container';
import { Logo } from '@/components/site/logo';
import { ToneProvider } from '@/components/site/tone';
import { openCookieSettings } from '@/lib/consent';
import { useCurrentUrl } from '@/lib/current-url';
import { useWhatsAppHref } from '@/lib/enquiry-context';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { home } from '@/routes';
import { useMobileActionBar } from './mobile-action-bar';
import { SmartLink } from './smart-link';

const footerLink =
    'inline-flex min-h-11 items-center rounded-sm py-1 text-muted-foreground underline-offset-4 hover:text-white hover:underline sm:min-h-8 aria-[current=page]:font-semibold aria-[current=page]:text-white';
const columnHeading =
    'mb-3 text-sm font-semibold tracking-[0.12em] text-accent-text uppercase';

/**
 * Menus, contact details and the company's legal identity (Companies Act
 * disclosure: registered name, number, place of registration and office).
 */
export function SiteFooter() {
    const { company, navigation, consent } = usePage().props;
    const t = useTranslations();
    const whatsAppHref = useWhatsAppHref();
    const { isCurrent } = useCurrentUrl();
    const actionBar = useMobileActionBar();
    const year = new Date().getFullYear();
    const hasContact = company.phone || company.email || company.whatsapp;
    const socialLabel = (network: string): string => {
        const key = `site.socials.${network}`;
        const label = t(key);

        return label === key ? network : label;
    };

    return (
        <ToneProvider value="emerald">
            {/* Bottom padding below 1024px matches the fixed mobile action bar
                (48px button + 16px padding + 1px border), so it never covers the footer. */}
            <footer
                className={cn(
                    'tone-emerald print:hidden',
                    actionBar.visible &&
                        'pb-[calc(4.0625rem+env(safe-area-inset-bottom))] md:pb-0',
                )}
            >
                <Container className="py-12 lg:py-16">
                    <div className="grid gap-10 lg:grid-cols-12 lg:gap-8">
                        <div className="flex flex-col gap-6 lg:col-span-4">
                            <Link
                                href={home()}
                                aria-label={t('site.header.home', {
                                    name: company.tradingName,
                                })}
                                className="self-start rounded-sm"
                            >
                                <Logo
                                    variant="stacked"
                                    height={96}
                                    loading="lazy"
                                />
                            </Link>
                            <p className="text-muted-foreground">
                                {t('site.footer.covering', {
                                    area: company.serviceAreaLabel,
                                })}
                            </p>

                            {hasContact && (
                                <div>
                                    <h2 className={columnHeading}>
                                        {t('site.footer.contact')}
                                    </h2>
                                    <dl className="grid grid-cols-[auto_1fr] items-center gap-x-4">
                                        {company.phone && (
                                            <>
                                                <dt className="text-sm text-muted-foreground">
                                                    {t('site.footer.phone')}
                                                </dt>
                                                <dd>
                                                    <a
                                                        href={
                                                            company.phone.href
                                                        }
                                                        className={`${footerLink} font-semibold text-white tabular-nums`}
                                                    >
                                                        {company.phone.label}
                                                    </a>
                                                </dd>
                                            </>
                                        )}
                                        {company.whatsapp && (
                                            <>
                                                <dt className="text-sm text-muted-foreground">
                                                    {t('site.footer.whatsapp')}
                                                </dt>
                                                <dd>
                                                    <a
                                                        href={
                                                            whatsAppHref ??
                                                            company.whatsapp
                                                                .href
                                                        }
                                                        className={`${footerLink} tabular-nums`}
                                                    >
                                                        {company.whatsapp.label}
                                                    </a>
                                                </dd>
                                            </>
                                        )}
                                        {company.email && (
                                            <>
                                                <dt className="text-sm text-muted-foreground">
                                                    {t('site.footer.email')}
                                                </dt>
                                                <dd className="min-w-0">
                                                    <a
                                                        href={
                                                            company.email.href
                                                        }
                                                        className={`${footerLink} break-all`}
                                                    >
                                                        {company.email.label}
                                                    </a>
                                                </dd>
                                            </>
                                        )}
                                    </dl>
                                </div>
                            )}

                            {company.openingHours.length > 0 && (
                                <div>
                                    <h2 className={columnHeading}>
                                        {t('site.footer.opening_hours')}
                                    </h2>
                                    <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1">
                                        {company.openingHours.map((row) => (
                                            <div
                                                key={row.days}
                                                className="contents"
                                            >
                                                <dt className="text-muted-foreground">
                                                    {row.days}
                                                </dt>
                                                <dd>{row.hours}</dd>
                                            </div>
                                        ))}
                                    </dl>
                                </div>
                            )}
                        </div>

                        {navigation.footer.length > 0 && (
                            <nav
                                aria-label={t('site.footer.label')}
                                className="grid gap-8 sm:grid-cols-2 md:grid-cols-3 lg:col-span-8"
                            >
                                {navigation.footer.map((group) => (
                                    <div key={group.label}>
                                        <h2 className={columnHeading}>
                                            {group.label}
                                        </h2>
                                        <ul>
                                            {group.links.map((link) => (
                                                <li key={link.href}>
                                                    <SmartLink
                                                        href={link.href}
                                                        isExternal={
                                                            link.isExternal
                                                        }
                                                        aria-current={
                                                            isCurrent(link.href)
                                                                ? 'page'
                                                                : undefined
                                                        }
                                                        className={footerLink}
                                                    >
                                                        {link.label}
                                                    </SmartLink>
                                                </li>
                                            ))}
                                        </ul>
                                    </div>
                                ))}
                            </nav>
                        )}
                    </div>

                    <div className="mt-12 flex flex-col gap-4 border-t border-border pt-6 text-sm text-muted-foreground lg:flex-row lg:items-start lg:justify-between lg:gap-10">
                        <div className="flex max-w-3xl flex-col gap-1">
                            <p>
                                {t('site.footer.registration', {
                                    name: company.legalName,
                                    place: company.placeOfRegistration,
                                    number: company.companyNumber,
                                })}
                            </p>
                            {company.registeredOffice && (
                                <p>
                                    {t('site.footer.registered_office', {
                                        address: company.registeredOffice,
                                    })}
                                </p>
                            )}
                            {company.vatNumber && (
                                <p>
                                    {t('site.footer.vat', {
                                        number: company.vatNumber,
                                    })}
                                </p>
                            )}
                            <p>
                                {t('site.footer.copyright', {
                                    year,
                                    name: company.legalName,
                                })}
                            </p>
                            {consent.categories.length > 0 && (
                                <p>
                                    <button
                                        type="button"
                                        onClick={openCookieSettings}
                                        className={`${footerLink} underline`}
                                    >
                                        {t('site.footer.cookie_settings')}
                                    </button>
                                </p>
                            )}
                        </div>

                        {company.socials.length > 0 && (
                            <div className="shrink-0">
                                <h2 className="sr-only">
                                    {t('site.footer.follow')}
                                </h2>
                                <ul className="flex flex-wrap gap-x-5">
                                    {company.socials.map((social) => (
                                        <li key={social.network}>
                                            <SmartLink
                                                href={social.url}
                                                isExternal
                                                className={footerLink}
                                            >
                                                {socialLabel(social.network)}
                                            </SmartLink>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        )}
                    </div>
                </Container>
            </footer>
        </ToneProvider>
    );
}
