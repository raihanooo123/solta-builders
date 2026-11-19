import { PageSections } from '@/components/sections/page-sections';
import { DetailHero } from '@/components/detail/detail-hero';
import { PageMeta } from '@/components/site/page-meta';
import { Prose } from '@/components/site/prose';
import { Section } from '@/components/site/section';
import type { SeoData, ServiceHeroData } from '@/generated/types';
import type { HomeSection } from '@/types/home';

/**
 * An area page (only areas with show_page). `bodyHtml` is rendered from
 * Markdown on the server with raw HTML stripped and unsafe links removed.
 */
export default function AreaShow({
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
