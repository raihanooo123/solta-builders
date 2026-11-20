import { Estimator } from '@/components/estimator/estimator';
import { Breadcrumbs } from '@/components/site/breadcrumbs';
import { Heading } from '@/components/site/heading';
import { PageMeta } from '@/components/site/page-meta';
import { Section } from '@/components/site/section';
import type { BreadcrumbData, EstimatorData, SeoData } from '@/generated/types';
import { useTranslations } from '@/lib/i18n';

/** /estimate (only while the estimator is switched on). */
export default function Estimate({
    estimator,
    selectedServiceId,
    breadcrumbs,
    seo,
}: {
    estimator: EstimatorData;
    selectedServiceId: number | null;
    breadcrumbs: BreadcrumbData[];
    seo: SeoData;
}) {
    const t = useTranslations();

    return (
        <>
            <PageMeta seo={seo} />
            <Section
                tone="paper"
                spacing="compact"
                aria-labelledby="estimate-heading"
            >
                <div className="flex max-w-3xl flex-col gap-4">
                    <Breadcrumbs items={breadcrumbs} />
                    <Heading as="h1" id="estimate-heading">
                        {t('site.estimate.heading')}
                    </Heading>
                    <p className="text-lead text-muted-foreground">
                        {t('site.estimate.intro')}
                    </p>
                </div>
                <div className="mt-10">
                    <Estimator
                        estimator={estimator}
                        initialServiceId={selectedServiceId}
                        subheadingLevel="h2"
                    />
                </div>
            </Section>
        </>
    );
}
