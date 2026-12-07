import type {
    AreasSectionData,
    CallbackSectionData,
    CommitmentsSectionData,
    ContactDetailsSectionData,
    CoverageMapSectionData,
    InspirationSectionData,
    CtaBandSectionData,
    EstimatorSectionData,
    FaqsSectionData,
    GuidesSectionData,
    HeroSectionData,
    IncludedSectionData,
    NearbyAreasSectionData,
    ProcessSectionData,
    ProjectsSectionData,
    ProtectionSectionData,
    RelatedServicesSectionData,
    ServicesSectionData,
    TeamSectionData,
    TestimonialsSectionData,
    TrustStripSectionData,
    VideoSectionData,
} from '@/generated/types';

/** Page sections, discriminated by `type` (built by BuildPageSections / BuildServicePage). */
export type HomeSection =
    | (HeroSectionData & { type: 'hero' })
    | (TrustStripSectionData & { type: 'trust_strip' })
    | (ServicesSectionData & { type: 'services' })
    | (ProcessSectionData & { type: 'process' })
    | (AreasSectionData & { type: 'areas' })
    | (ProjectsSectionData & { type: 'projects' })
    | (TestimonialsSectionData & { type: 'testimonials' })
    | (FaqsSectionData & { type: 'faqs' })
    | (CtaBandSectionData & { type: 'cta_band' })
    | (IncludedSectionData & { type: 'included' })
    | (RelatedServicesSectionData & { type: 'related_services' })
    | (NearbyAreasSectionData & { type: 'nearby_areas' })
    | (EstimatorSectionData & { type: 'estimator' })
    | (ContactDetailsSectionData & { type: 'contact_details' })
    | (InspirationSectionData & { type: 'inspiration' })
    | (ProtectionSectionData & { type: 'protection' })
    | (CommitmentsSectionData & { type: 'commitments' })
    | (TeamSectionData & { type: 'team' })
    | (CallbackSectionData & { type: 'callback' })
    | (GuidesSectionData & { type: 'guides' })
    | (CoverageMapSectionData & { type: 'coverage_map' })
    | (VideoSectionData & { type: 'video' });
