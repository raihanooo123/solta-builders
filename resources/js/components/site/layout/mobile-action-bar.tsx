import { Link, usePage } from '@inertiajs/react';
import { MessageCircle, Phone } from 'lucide-react';
import { ToneProvider } from '@/components/site/tone';
import { Button } from '@/components/ui/button';
import { useWhatsAppHref } from '@/lib/enquiry-context';
import { useTranslations } from '@/lib/i18n';

const action =
    'flex min-h-12 items-center justify-center gap-2 rounded-sm px-3 font-semibold text-foreground hover:bg-accent';

/**
 * Whether the bar shows, and with the Quote button. On the quote pages the
 * Quote button is left out (the visitor is already there); with no phone or
 * WhatsApp set either, the bar isn't shown at all.
 */
export function useMobileActionBar(): { visible: boolean; showQuote: boolean } {
    const page = usePage();
    const { company } = page.props;
    const url = page.url;
    const showQuote = !new URL(url, 'http://localhost').pathname.startsWith(
        '/quote',
    );

    return {
        visible: showQuote || !!company.phone || !!company.whatsapp,
        showQuote,
    };
}

/**
 * Fixed to the bottom of the screen below 768px: Call, WhatsApp and Quote
 * (from 768px, FloatingContact and the header take over).
 * Call and WhatsApp only appear when set in company settings. The footer is
 * padded by this bar's height (when shown) so the bar never covers it.
 */
export function MobileActionBar() {
    const { company } = usePage().props;
    const t = useTranslations();
    const { visible, showQuote } = useMobileActionBar();
    const whatsAppHref = useWhatsAppHref();

    if (!visible) {
        return null;
    }

    return (
        <ToneProvider value="emerald">
            <nav
                aria-label={t('site.action_bar.label')}
                className="tone-emerald fixed inset-x-0 bottom-0 z-40 border-t border-border pb-[env(safe-area-inset-bottom)] md:hidden print:hidden"
            >
                <ul className="flex justify-center gap-1 p-2">
                    {company.phone && (
                        <li className="flex-none">
                            <a href={company.phone.href} className={action}>
                                <Phone aria-hidden className="size-5" />
                                {t('site.action_bar.call')}
                            </a>
                        </li>
                    )}
                    {whatsAppHref && (
                        <li className="flex-none">
                            <a
                                href={whatsAppHref}
                                aria-label={t('site.action_bar.whatsapp_label')}
                                className={action}
                            >
                                <MessageCircle aria-hidden className="size-5" />
                                {t('site.action_bar.whatsapp')}
                            </a>
                        </li>
                    )}
                    {/* The quote label comes from settings, so it may wrap. */}
                    {showQuote && (
                        <li className="min-w-0 flex-1">
                            <Button
                                asChild
                                className="min-h-12 w-full px-3 text-center leading-tight whitespace-normal"
                            >
                                <Link href={company.quote.href}>
                                    {company.quote.label}
                                </Link>
                            </Button>
                        </li>
                    )}
                </ul>
            </nav>
        </ToneProvider>
    );
}
