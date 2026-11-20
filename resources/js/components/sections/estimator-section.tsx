import { Estimator } from '@/components/estimator/estimator';
import { Section } from '@/components/site/section';
import { SectionHeader } from '@/components/site/section-header';
import type { EstimatorSectionData } from '@/generated/types';

/** Service pages: the estimator for this service only (when switched on). */
export function EstimatorSection({
    section,
}: {
    section: EstimatorSectionData;
}) {
    const serviceId = section.estimator.services[0]?.serviceId;

    return (
        <Section tone="sunken" aria-labelledby="estimator-heading">
            <SectionHeader
                id="estimator-heading"
                eyebrow={section.eyebrow}
                title={section.heading}
                intro={section.intro}
            />
            <div className="mt-10">
                <Estimator
                    estimator={section.estimator}
                    fixedServiceId={serviceId}
                />
            </div>
        </Section>
    );
}
