import { Head, Link, usePage } from '@inertiajs/react';
import { Phone } from 'lucide-react';
import { Eyebrow } from '@/components/site/eyebrow';
import { Heading } from '@/components/site/heading';
import { Section } from '@/components/site/section';
import { Button } from '@/components/ui/button';
import { useTranslations } from '@/lib/i18n';

/**
 * Temporary page behind a real route until that page is built. Never indexed
 * (also sent as an X-Robots-Tag header) and unavailable in production.
 */
export default function Placeholder({ title }: { title: string }) {
    const { company } = usePage().props;
    const t = useTranslations();

    return (
        <>
            <Head title={`${title} | ${company.tradingName}`}>
                <meta name="robots" content="noindex, nofollow" />
            </Head>
            <Section tone="paper" blueprint aria-labelledby="page-title">
                <div className="flex max-w-3xl flex-col gap-5">
                    <Eyebrow>{t('site.placeholder.eyebrow')}</Eyebrow>
                    <Heading as="h1" id="page-title">
                        {title}
                    </Heading>
                    <p className="text-lead text-muted-foreground">
                        {t('site.placeholder.body')}
                    </p>
                    <div className="flex flex-wrap gap-3">
                        <Button asChild size="lg">
                            <Link href={company.quote.href}>
                                {company.quote.label}
                            </Link>
                        </Button>
                        {company.phone && (
                            <Button asChild variant="outline" size="lg">
                                <a href={company.phone.href}>
                                    <Phone aria-hidden />
                                    <span className="tabular-nums">
                                        {company.phone.label}
                                    </span>
                                </a>
                            </Button>
                        )}
                    </div>
                </div>
            </Section>
        </>
    );
}
