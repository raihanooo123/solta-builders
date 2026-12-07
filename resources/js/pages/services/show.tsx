import { PageSections } from '@/components/sections/page-sections';
import { DetailHero } from '@/components/detail/detail-hero';
import { PageMeta } from '@/components/site/page-meta';
import { Prose } from '@/components/site/prose';
import { Section } from '@/components/site/section';
import type { SeoData, ServiceHeroData } from '@/generated/types';
import { useEnquiryContext } from '@/lib/enquiry-context';
import type { HomeSection } from '@/types/home';

/**
 * A service page. `bodyHtml` is rendered from Markdown on the server with raw
 * HTML stripped and unsafe links removed, so it is safe to insert.
 */
export default function ServiceShow({
    hero,
    bodyHtml,
    sections,
    serviceName,
    seo,
}: {
    hero: ServiceHeroData;
    bodyHtml: string | null;
    sections: HomeSection[];
    serviceName: string;
    seo: SeoData;
}) {
    useEnquiryContext({ service: serviceName });

    return (
        <>
            <PageMeta seo={seo} />
            <DetailHero hero={hero} />
            {bodyHtml && (
                <Section tone="paper">
                    <Prose html={bodyHtml} />
                </Section>
            )}
            <PageSections sections={sections} />
        </>
    );
}
