import { PageSections } from '@/components/sections/page-sections';
import { ServiceHero } from '@/components/services/service-hero';
import { PageMeta } from '@/components/site/page-meta';
import { Prose } from '@/components/site/prose';
import { Section } from '@/components/site/section';
import type { SeoData, ServiceHeroData } from '@/generated/types';
import type { HomeSection } from '@/types/home';

/**
 * A service page. `bodyHtml` is rendered from Markdown on the server with raw
 * HTML stripped and unsafe links removed, so it is safe to insert.
 */
export default function ServiceShow({
    hero,
    bodyHtml,
    sections,
    seo,
}: {
    hero: ServiceHeroData;
    bodyHtml: string | null;
    sections: HomeSection[];
    seo: SeoData;
}) {
    return (
        <>
            <PageMeta seo={seo} />
            <ServiceHero hero={hero} />
            {bodyHtml && (
                <Section tone="paper">
                    <Prose html={bodyHtml} />
                </Section>
            )}
            <PageSections sections={sections} />
        </>
    );
}
