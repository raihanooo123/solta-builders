import { PageSections } from '@/components/sections/page-sections';
import { PageMeta } from '@/components/site/page-meta';
import type { SeoData } from '@/generated/types';
import type { HomeSection } from '@/types/home';

/**
 * Sections, their order and all text come from page_sections (edited in the
 * admin). Empty sections are already left out by the server.
 */
export default function Home({
    sections,
    seo,
}: {
    sections: HomeSection[];
    seo: SeoData;
}) {
    return (
        <>
            <PageMeta seo={seo} />
            <PageSections sections={sections} />
        </>
    );
}
