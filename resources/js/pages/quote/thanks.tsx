import { Link } from '@inertiajs/react';
import { CheckCircle2 } from 'lucide-react';
import { NextSteps } from '@/components/enquiries/next-steps';
import { Eyebrow } from '@/components/site/eyebrow';
import { Heading } from '@/components/site/heading';
import { PageMeta } from '@/components/site/page-meta';
import { Section } from '@/components/site/section';
import { Button } from '@/components/ui/button';
import type { ProcessSectionData, SeoData } from '@/generated/types';
import { useTranslations } from '@/lib/i18n';
import { home } from '@/routes';

/** Shown once after a quote request (noindex). */
export default function QuoteThanks({
    reference,
    nextSteps,
    seo,
}: {
    reference: string;
    nextSteps: ProcessSectionData | null;
    seo: SeoData;
}) {
    const t = useTranslations();

    return (
        <>
            <PageMeta seo={seo} />
            <Section tone="paper" blueprint aria-labelledby="thanks-heading">
                <div className="flex max-w-2xl flex-col gap-5">
                    <CheckCircle2
                        aria-hidden
                        className="size-12 text-success"
                    />
                    <Eyebrow>{t('site.quote.thanks.title')}</Eyebrow>
                    <Heading as="h1" id="thanks-heading">
                        {t('site.quote.thanks.heading')}
                    </Heading>
                    <p className="text-lead">
                        {t('site.quote.thanks.reference')}:{' '}
                        <strong className="font-heading text-heading tabular-nums">
                            {reference}
                        </strong>
                    </p>
                    <p className="text-muted-foreground">
                        {t('site.quote.thanks.body')}
                    </p>
                    {nextSteps && <NextSteps steps={nextSteps} />}
                    <div>
                        <Button asChild variant="secondary">
                            <Link href={home()}>
                                {t('site.quote.thanks.home')}
                            </Link>
                        </Button>
                    </div>
                </div>
            </Section>
        </>
    );
}
