import { Head } from '@inertiajs/react';
import { AreasSection } from '@/components/home/areas-section';
import { CtaBandSection } from '@/components/home/cta-band-section';
import { FaqsSection } from '@/components/home/faqs-section';
import { HeroSection } from '@/components/home/hero-section';
import { ProcessSection } from '@/components/home/process-section';
import { ProjectsSection } from '@/components/home/projects-section';
import { ServicesSection } from '@/components/home/services-section';
import { TestimonialsSection } from '@/components/home/testimonials-section';
import { TrustStripSection } from '@/components/home/trust-strip-section';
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
            <Head title={seo.title}>
                {seo.description && (
                    <meta
                        head-key="description"
                        name="description"
                        content={seo.description}
                    />
                )}
                <link
                    head-key="canonical"
                    rel="canonical"
                    href={seo.canonical}
                />
            </Head>
            {sections.map((section) => (
                <HomeSectionView key={section.type} section={section} />
            ))}
        </>
    );
}

function HomeSectionView({ section }: { section: HomeSection }) {
    switch (section.type) {
        case 'hero':
            return <HeroSection section={section} />;
        case 'trust_strip':
            return <TrustStripSection section={section} />;
        case 'services':
            return <ServicesSection section={section} />;
        case 'process':
            return <ProcessSection section={section} />;
        case 'areas':
            return <AreasSection section={section} />;
        case 'projects':
            return <ProjectsSection section={section} />;
        case 'testimonials':
            return <TestimonialsSection section={section} />;
        case 'faqs':
            return <FaqsSection section={section} />;
        case 'cta_band':
            return <CtaBandSection section={section} />;
    }
}
