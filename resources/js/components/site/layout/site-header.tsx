import { Link, usePage } from '@inertiajs/react';
import { Phone } from 'lucide-react';
import { Container } from '@/components/site/container';
import { Logo } from '@/components/site/logo';
import { OpenStatus } from '@/components/site/open-status';
import { ToneProvider } from '@/components/site/tone';
import { Button } from '@/components/ui/button';
import { useTranslations } from '@/lib/i18n';
import { home } from '@/routes';
import { DesktopNavigation } from './desktop-navigation';
import { MobileMenu } from './mobile-menu';

/**
 * 64px tall on mobile, 72px from 1024px (sticky there; on mobile the action bar
 * keeps Call and Quote in reach instead). Uses the horizontal logo, which falls
 * back to the stacked one until uploaded.
 */
export function SiteHeader() {
    const { company } = usePage().props;
    const t = useTranslations();

    return (
        <ToneProvider value="white">
            {/* Height is set on the header so the border counts towards 64 / 72px. */}
            <header className="tone-white z-40 h-16 border-b border-border lg:sticky lg:top-0 lg:h-18 print:hidden">
                <Container className="relative flex h-full items-center justify-between gap-4">
                    <Link
                        href={home()}
                        aria-label={t('site.header.home', {
                            name: company.tradingName,
                        })}
                        className="shrink-0 rounded-sm"
                    >
                        <Logo
                            variant="horizontal"
                            height={56}
                            imgClassName="h-12 lg:h-14"
                        />
                    </Link>

                    <DesktopNavigation />

                    <div className="flex items-center gap-2">
                        <OpenStatus className="hidden text-sm whitespace-nowrap 2xl:flex" />
                        {company.phone && (
                            <Button
                                asChild
                                variant="ghost"
                                className="hidden px-3 lg:inline-flex"
                            >
                                <a
                                    href={company.phone.href}
                                    aria-label={t('site.header.call_us', {
                                        phone: company.phone.label,
                                    })}
                                >
                                    <Phone aria-hidden />
                                    <span className="hidden tabular-nums xl:inline">
                                        {company.phone.label}
                                    </span>
                                </a>
                            </Button>
                        )}
                        <Button
                            asChild
                            variant="primary"
                            className="hidden md:inline-flex"
                        >
                            <Link href={company.quote.href}>
                                {company.quote.label}
                            </Link>
                        </Button>
                        <MobileMenu />
                    </div>
                </Container>
            </header>
        </ToneProvider>
    );
}
