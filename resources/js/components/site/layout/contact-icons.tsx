import { usePage } from '@inertiajs/react';
import { Phone } from 'lucide-react';
import { useWhatsAppHref } from '@/lib/enquiry-context';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/** The WhatsApp mark (Simple Icons, CC0). */
export function WhatsAppIcon({ className }: { className?: string }) {
    return (
        <svg
            viewBox="0 0 24 24"
            aria-hidden
            focusable="false"
            className={className}
            fill="currentColor"
        >
            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413Z" />
        </svg>
    );
}

const base =
    'group relative inline-flex shrink-0 items-center justify-center rounded-full transition duration-200 ease-out hover:-translate-y-0.5 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-gold-500 active:translate-y-0 motion-reduce:transition-none motion-reduce:hover:translate-y-0';

const sizes = {
    /** 44px: fits the 64/72px header with room around it. */
    header: { button: 'size-11', phone: 'size-5', whatsapp: 'size-[1.375rem]' },
    /** 56px: easy to hit while scrolling. */
    floating: { button: 'size-14', phone: 'size-6', whatsapp: 'size-7' },
} as const;

/**
 * Round Call and WhatsApp buttons: an outlined phone and a solid WhatsApp
 * green, each shown only when its number is set in Company settings. The
 * WhatsApp link carries the pre-filled message for the page.
 */
export function ContactIcons({
    size,
    className,
}: {
    size: keyof typeof sizes;
    className?: string;
}) {
    const { company } = usePage().props;
    const t = useTranslations();
    const whatsAppHref = useWhatsAppHref();
    const scale = sizes[size];
    const lifted =
        size === 'floating'
            ? 'shadow-[0_10px_24px_-10px_rgb(21_22_24/0.55)] hover:shadow-[0_14px_28px_-10px_rgb(21_22_24/0.6)]'
            : 'hover:shadow-[0_8px_18px_-10px_rgb(21_22_24/0.5)]';

    if (!whatsAppHref && !company.phone) {
        return null;
    }

    const callLabel = company.phone
        ? t('site.header.call_us', { phone: company.phone.label })
        : '';

    return (
        <div className={cn('flex items-center gap-3', className)}>
            {company.phone && (
                <a
                    href={company.phone.href}
                    aria-label={callLabel}
                    title={callLabel}
                    className={cn(
                        base,
                        scale.button,
                        lifted,
                        'border border-charcoal-200 bg-white text-charcoal-900 hover:border-emerald-700 hover:text-emerald-800',
                    )}
                >
                    <Phone
                        aria-hidden
                        strokeWidth={1.75}
                        className={cn(
                            scale.phone,
                            'transition-transform duration-200 group-hover:-rotate-12 motion-reduce:transition-none motion-reduce:group-hover:rotate-0',
                        )}
                    />
                </a>
            )}
            {whatsAppHref && (
                <a
                    href={whatsAppHref}
                    aria-label={t('site.action_bar.whatsapp_label')}
                    title={t('site.action_bar.whatsapp_label')}
                    className={cn(
                        base,
                        scale.button,
                        lifted,
                        'bg-whatsapp text-white hover:bg-whatsapp-hover',
                    )}
                >
                    <WhatsAppIcon className={scale.whatsapp} />
                </a>
            )}
        </div>
    );
}
