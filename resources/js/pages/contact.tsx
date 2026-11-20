import { PageSections } from '@/components/sections/page-sections';
import { PageMeta } from '@/components/site/page-meta';
import type { SeoData } from '@/generated/types';
import type { HomeSection } from '@/types/home';

/** /contact: sections from page_sections (page "contact"). */
export default function Contact({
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
