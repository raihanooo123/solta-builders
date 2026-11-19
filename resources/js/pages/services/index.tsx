import { PageSections } from '@/components/sections/page-sections';
import { PageMeta } from '@/components/site/page-meta';
import type { SeoData } from '@/generated/types';
import type { HomeSection } from '@/types/home';

/** Services index: sections from page_sections (page "services"). */
export default function ServicesIndex({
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
