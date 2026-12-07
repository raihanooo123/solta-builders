import { PageSections } from '@/components/sections/page-sections';
import { PageMeta } from '@/components/site/page-meta';
import type { SeoData } from '@/generated/types';
import type { HomeSection } from '@/types/home';

/** /your-protection: sections from page_sections (page "protection"). */
export default function Protection({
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
