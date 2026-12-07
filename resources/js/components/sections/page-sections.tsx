import { AreasSection } from '@/components/home/areas-section';
import { CtaBandSection } from '@/components/home/cta-band-section';
import { FaqsSection } from '@/components/home/faqs-section';
import { HeroSection } from '@/components/home/hero-section';
import { ProcessSection } from '@/components/home/process-section';
import { ProjectsSection } from '@/components/home/projects-section';
import { ServicesSection } from '@/components/home/services-section';
import { TestimonialsSection } from '@/components/home/testimonials-section';
import { TrustStripSection } from '@/components/home/trust-strip-section';
import type { HomeSection } from '@/types/home';
import { CallbackSection } from './callback-section';
import { CommitmentsSection } from './commitments-section';
import { ContactDetailsSection } from './contact-details-section';
import { CoverageMapSection } from './coverage-map-section';
import { EstimatorSection } from './estimator-section';
import { GuidesSection } from './guides-section';
import { InspirationSection } from './inspiration-section';
import { IncludedSection } from './included-section';
import { NearbyAreasSection } from './nearby-areas-section';
import { ProtectionSection } from './protection-section';
import { RelatedServicesSection } from './related-services-section';
import { TeamSection } from './team-section';
import { VideoSection } from './video-section';

/** Renders sections in the order the server sends (already filtered). */
export function PageSections({ sections }: { sections: HomeSection[] }) {
    return sections.map((section) => (
        <SectionView key={section.type} section={section} />
    ));
}

function SectionView({ section }: { section: HomeSection }) {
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
        case 'included':
            return <IncludedSection section={section} />;
        case 'related_services':
            return <RelatedServicesSection section={section} />;
        case 'nearby_areas':
            return <NearbyAreasSection section={section} />;
        case 'estimator':
            return <EstimatorSection section={section} />;
        case 'contact_details':
            return <ContactDetailsSection section={section} />;
        case 'inspiration':
            return <InspirationSection section={section} />;
        case 'protection':
            return <ProtectionSection section={section} />;
        case 'commitments':
            return <CommitmentsSection section={section} />;
        case 'team':
            return <TeamSection section={section} />;
        case 'callback':
            return <CallbackSection section={section} />;
        case 'guides':
            return <GuidesSection section={section} />;
        case 'coverage_map':
            return <CoverageMapSection section={section} />;
        case 'video':
            return <VideoSection section={section} />;
    }
}
