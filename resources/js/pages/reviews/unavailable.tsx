import { Link, usePage } from '@inertiajs/react';
import { LinkIcon } from 'lucide-react';
import { Eyebrow } from '@/components/site/eyebrow';
import { Heading } from '@/components/site/heading';
import { PageMeta } from '@/components/site/page-meta';
import { Section } from '@/components/site/section';
import { Button } from '@/components/ui/button';
import type { SeoData } from '@/generated/types';
import { useTranslations } from '@/lib/i18n';
import { contact } from '@/routes';

/**
 * A review link that is unknown (404), already used, cancelled or expired
 * (410), with a way to ask for a new one.
 */
export default function ReviewUnavailable({
    seo,
    reason,
}: {
    seo: SeoData;
    reason: 'used' | 'cancelled' | 'expired' | 'unknown';
}) {
    const t = useTranslations();
    const { company } = usePage().props;

    return (
        <>
            <PageMeta seo={seo} />
            <Section
                tone="paper"
                blueprint
                aria-labelledby="unavailable-heading"
            >
                <div className="flex max-w-2xl flex-col gap-5">
                    <LinkIcon
                        aria-hidden
                        className="size-12 text-muted-foreground"
                    />
                    <Eyebrow>{company.tradingName}</Eyebrow>
                    <Heading as="h1" id="unavailable-heading">
                        {t('site.reviews.unavailable.title')}
                    </Heading>
                    <p className="text-lead">
                        {t(`site.reviews.unavailable.${reason}`)}
                    </p>
                    {reason !== 'used' && (
                        <p className="text-muted-foreground">
                            {t('site.reviews.unavailable.contact')}
                        </p>
                    )}
                    <div className="flex flex-wrap gap-3">
                        {company.phone && (
                            <Button asChild>
                                <a href={company.phone.href}>
                                    {company.phone.label}
                                </a>
                            </Button>
                        )}
                        <Button asChild variant="secondary">
                            <Link href={contact()}>
                                {t('site.page_titles.contact')}
                            </Link>
                        </Button>
                    </div>
                </div>
            </Section>
        </>
    );
}
