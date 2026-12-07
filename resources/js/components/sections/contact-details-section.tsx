import { Link } from '@inertiajs/react';
import { Clock, Mail, MapPin, MessageCircle, Phone } from 'lucide-react';
import type { ReactNode } from 'react';
import { PostcodeChecker } from '@/components/quote/postcode-checker';
import { Section } from '@/components/site/section';
import { SectionHeader } from '@/components/site/section-header';
import { Button } from '@/components/ui/button';
import type { ContactDetailsSectionData } from '@/generated/types';
import { OpenStatus } from '@/components/site/open-status';
import { useWhatsAppHref } from '@/lib/enquiry-context';
import { useTranslations } from '@/lib/i18n';

function Method({
    icon,
    label,
    children,
}: {
    icon: ReactNode;
    label: string;
    children: ReactNode;
}) {
    return (
        <li className="flex items-start gap-4 rounded-sm border bg-white p-5">
            <span
                aria-hidden
                className="flex size-10 shrink-0 items-center justify-center rounded-sm bg-emerald-50 text-emerald-800 [&_svg]:size-5"
            >
                {icon}
            </span>
            <div className="flex min-w-0 flex-col gap-1">
                <h3 className="text-sm font-semibold tracking-[0.08em] text-muted-foreground uppercase">
                    {label}
                </h3>
                {children}
            </div>
        </li>
    );
}

const methodLink =
    'inline-flex min-h-11 items-center font-heading text-h4 font-semibold break-all text-link underline-offset-4 hover:underline';

/**
 * Contact page: phone, WhatsApp, email and hours from Company settings, the
 * visible location ("Based in …"), the quote form and the postcode checker.
 */
export function ContactDetailsSection({
    section,
}: {
    section: ContactDetailsSectionData;
}) {
    const t = useTranslations();
    const whatsAppHref = useWhatsAppHref();

    return (
        <Section tone="paper" aria-labelledby="contact-details-heading">
            <SectionHeader
                id="contact-details-heading"
                eyebrow={section.eyebrow}
                title={section.heading}
                intro={section.intro}
            />

            <div className="mt-10 grid gap-8 lg:grid-cols-12">
                <ul
                    aria-label={t('site.contact.ways')}
                    className="flex flex-col gap-4 lg:col-span-7"
                >
                    {section.phone && (
                        <Method icon={<Phone />} label={t('site.footer.phone')}>
                            <a
                                href={section.phone.href}
                                className={`${methodLink} tabular-nums`}
                            >
                                {section.phone.label}
                            </a>
                        </Method>
                    )}
                    {section.whatsapp && (
                        <Method
                            icon={<MessageCircle />}
                            label={t('site.footer.whatsapp')}
                        >
                            <a
                                href={whatsAppHref ?? section.whatsapp.href}
                                className={`${methodLink} tabular-nums`}
                            >
                                {section.whatsapp.label}
                            </a>
                        </Method>
                    )}
                    {section.email && (
                        <Method icon={<Mail />} label={t('site.footer.email')}>
                            <a href={section.email.href} className={methodLink}>
                                {section.email.label}
                            </a>
                        </Method>
                    )}
                    <Method
                        icon={<MapPin />}
                        label={t('site.contact.location_label')}
                    >
                        <p className="font-heading text-h4 font-semibold text-heading">
                            {section.basedIn}
                        </p>
                        <p className="text-muted-foreground">
                            {t('site.contact.covering', {
                                area: section.serviceArea,
                            })}
                        </p>
                    </Method>
                    {section.openingHours.length > 0 && (
                        <Method
                            icon={<Clock />}
                            label={t('site.footer.opening_hours')}
                        >
                            <OpenStatus withCallback className="mb-2" />
                            <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1">
                                {section.openingHours.map((row) => (
                                    <div key={row.days} className="contents">
                                        <dt className="text-muted-foreground">
                                            {row.days}
                                        </dt>
                                        <dd>{row.hours}</dd>
                                    </div>
                                ))}
                            </dl>
                        </Method>
                    )}
                </ul>

                <div className="flex flex-col gap-6 lg:col-span-5">
                    <div className="tone-emerald flex flex-col gap-4 rounded-sm p-6 sm:p-8">
                        <h3 className="font-heading text-h3 font-bold text-white">
                            {t('site.contact.quote_heading')}
                        </h3>
                        <p className="text-muted-foreground">
                            {t('site.contact.quote_body')}
                        </p>
                        <div>
                            <Button asChild size="lg">
                                <Link href={section.quote.href}>
                                    {section.quote.label}
                                </Link>
                            </Button>
                        </div>
                    </div>
                    <div className="rounded-sm border bg-white p-6 sm:p-8">
                        <h3 className="mb-4 font-heading text-h4 font-semibold text-heading">
                            {t('site.contact.checker_heading')}
                        </h3>
                        <PostcodeChecker
                            action={section.checkerAction}
                            label={t('site.contact.checker_label')}
                        />
                    </div>
                </div>
            </div>
        </Section>
    );
}
