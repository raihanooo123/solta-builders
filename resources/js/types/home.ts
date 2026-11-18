import type {
    AreasSectionData,
    CtaBandSectionData,
    FaqsSectionData,
    HeroSectionData,
    ProcessSectionData,
    ProjectsSectionData,
    ServicesSectionData,
    TestimonialsSectionData,
    TrustStripSectionData,
} from '@/generated/types';

/** Home page sections, discriminated by `type` (built by BuildHomePage). */
export type HomeSection =
    | (HeroSectionData & { type: 'hero' })
    | (TrustStripSectionData & { type: 'trust_strip' })
    | (ServicesSectionData & { type: 'services' })
    | (ProcessSectionData & { type: 'process' })
    | (AreasSectionData & { type: 'areas' })
    | (ProjectsSectionData & { type: 'projects' })
    | (TestimonialsSectionData & { type: 'testimonials' })
    | (FaqsSectionData & { type: 'faqs' })
    | (CtaBandSectionData & { type: 'cta_band' });
