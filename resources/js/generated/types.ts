export type AnalyticsProvider = 'plausible' | 'fathom';
export type AreaGroupData = {
name: string,
href: string | null,
areas: AreaLinkData[],
};
export type AreaLinkData = {
name: string,
href: string | null,
};
export type AreaType = 'region' | 'county' | 'town';
export type AreasSectionData = {
type: PageSectionType,
eyebrow: string | null,
heading: string,
intro: string | null,
coverageLabel: string,
groups: AreaGroupData[],
checkPostcode: ContactLinkData,
};
export type BrandData = {
name: string,
stacked: LogoImageData | null,
horizontal: LogoImageData | null,
mark: LogoImageData | null,
};
export type BreadcrumbData = {
label: string,
href: string | null,
};
export type BudgetBand = 'under_10k' | '10k_25k' | '25k_50k' | '50k_100k' | '100k_250k' | 'over_250k';
export type CallbackSectionData = {
type: PageSectionType,
eyebrow: string | null,
heading: string,
intro: string | null,
slots: string[],
services: FilterOptionData[],
};
export type CommitmentsSectionData = {
type: PageSectionType,
eyebrow: string | null,
heading: string,
intro: string | null,
items: ProcessStepData[],
};
export type CompanyData = {
legalName: string,
tradingName: string,
companyNumber: string,
placeOfRegistration: string,
registeredOffice: string | null,
vatNumber: string | null,
phone: ContactLinkData | null,
whatsapp: ContactLinkData | null,
email: ContactLinkData | null,
openingHours: OpeningHoursData[],
socials: SocialLinkData[],
serviceAreaLabel: string,
quote: ContactLinkData,
schedule: OpeningScheduleData | null,
whatsappMessages: WhatsAppMessagesData | null,
callbackHref: string | null,
};
export type ComparisonData = {
before: ImageData,
after: ImageData,
caption: string | null,
};
export type ConsentCategoryData = {
key: string,
label: string,
description: string,
};
export type ConsentData = {
version: number,
cookie: string,
maxAgeDays: number,
categories: ConsentCategoryData[],
policyHref: string | null,
};
export type ContactDetailsSectionData = {
type: PageSectionType,
eyebrow: string | null,
heading: string,
intro: string | null,
basedIn: string,
serviceArea: string,
phone: ContactLinkData | null,
whatsapp: ContactLinkData | null,
email: ContactLinkData | null,
openingHours: OpeningHoursData[],
quote: ContactLinkData,
checkerAction: string,
};
export type ContactLinkData = {
label: string,
href: string,
};
export type ContentPageData = {
title: string,
summary: string | null,
bodyHtml: string | null,
isLegal: boolean,
lastReviewed: string | null,
lastReviewedIso: string | null,
breadcrumbs: BreadcrumbData[],
contents: TocItemData[],
image: ImageData | null,
team: TeamSectionData | null,
};
export type CoverageMapData = {
width: number,
height: number,
projection: MapProjectionData,
base: MapPointData | null,
circles: MapCircleData[],
postcodes: MapPointData[],
towns: MapPointData[],
};
export type CoverageMapSectionData = {
type: PageSectionType,
eyebrow: string | null,
heading: string,
intro: string | null,
map: CoverageMapData,
quoteHref: string,
};
export type CoverageOutcome = 'covered' | 'on_request' | 'not_covered';
export type CoverageRuleType = 'postcode_area' | 'postcode_district' | 'radius';
export type CtaBandSectionData = {
type: PageSectionType,
eyebrow: string | null,
heading: string,
intro: string | null,
cta: ContactLinkData,
phone: ContactLinkData | null,
};
export type CustomerType = 'homeowner' | 'landlord' | 'business' | 'developer' | 'other';
export type EstimatorData = {
services: EstimatorServiceData[],
vatNote: string,
disclaimer: string,
endpoint: string,
emailEndpoint: string,
turnstileSiteKey: string | null,
};
export type EstimatorOptionData = {
key: string,
label: string,
description: string | null,
};
export type EstimatorSectionData = {
type: PageSectionType,
eyebrow: string | null,
heading: string,
intro: string | null,
estimator: EstimatorData,
};
export type EstimatorServiceData = {
serviceId: number,
name: string,
slug: string,
quantityLabel: string | null,
quantityUnit: string | null,
unit: string | null,
minQuantity: number | null,
maxQuantity: number | null,
finishes: EstimatorOptionData[],
extras: EstimatorOptionData[],
notesHtml: string | null,
};
export type EstimatorUnit = 'sqm' | 'linear_m' | 'item' | 'room' | 'project';
export type FactData = {
label: string,
value: string,
};
export type FaqData = {
question: string,
answer: string,
};
export type FaqsSectionData = {
type: PageSectionType,
eyebrow: string | null,
heading: string,
intro: string | null,
faqs: FaqData[],
};
export type FilterOptionData = {
value: string,
label: string,
};
export type GalleryImageData = {
thumb: ImageData,
full: string,
width: number,
height: number,
alt: string,
caption: string | null,
};
export type GuaranteeData = {
name: string,
typeLabel: string,
summary: string,
termsHtml: string | null,
duration: string | null,
provider: string | null,
providerUrl: string | null,
reference: string | null,
termsDocumentUrl: string | null,
};
export type GuaranteeType = 'workmanship' | 'insurance_backed' | 'deposit_protection' | 'other';
export type GuideCardData = {
title: string,
summary: string | null,
href: string,
type: string,
typeLabel: string,
readingTime: string,
image: ImageData | null,
};
export type GuideCostData = {
service: string,
display: string,
note: string | null,
estimateHref: string,
};
export type GuidePageData = {
title: string,
summary: string | null,
type: string,
typeLabel: string,
bodyHtml: string | null,
breadcrumbs: BreadcrumbData[],
contents: TocItemData[],
readingTime: string,
lastReviewed: string | null,
lastReviewedIso: string | null,
author: string | null,
image: ImageData | null,
imageCaption: string | null,
costs: GuideCostData[],
costNote: string | null,
disclaimer: string | null,
faqs: FaqData[],
services: ContactLinkData[],
related: GuideCardData[],
cta: ContactLinkData,
};
export type GuideType = 'cost' | 'planning';
export type GuidesSectionData = {
type: PageSectionType,
eyebrow: string | null,
heading: string,
intro: string | null,
guides: GuideCardData[],
allHref: string,
};
export type HeaderNavigationItemData = {
label: string,
href: string | null,
isExternal: boolean,
links: NavigationLinkData[],
serviceGroups: NavigationGroupData[],
};
export type HeroSectionData = {
type: PageSectionType,
eyebrow: string | null,
heading: string,
intro: string | null,
tone: string,
cta: ContactLinkData,
phone: ContactLinkData | null,
teaserHeading: string | null,
teaserAction: string | null,
background: ImageData | null,
breadcrumbs: BreadcrumbData[],
};
export type ImageData = {
src: string,
srcset: string,
width: number,
height: number,
alt: string,
sizes: string | null,
phoneSrcset: string | null,
phoneSizes: string | null,
};
export type IncludedSectionData = {
type: PageSectionType,
eyebrow: string | null,
heading: string,
intro: string | null,
items: string[],
};
export type InspirationImageData = {
image: ImageData,
caption: string | null,
credit: string | null,
};
export type InspirationSectionData = {
type: PageSectionType,
eyebrow: string | null,
heading: string,
intro: string | null,
notice: string,
images: InspirationImageData[],
};
export type InsuranceCoverData = {
label: string,
insurer: string,
cover: string | null,
summary: string,
validUntil: string,
policyNumber: string | null,
certificateUrl: string | null,
};
export type InsuranceType = 'public_liability' | 'employers_liability' | 'contractors_all_risk' | 'professional_indemnity';
export type LeadKind = 'quote' | 'callback';
export type LeadStatus = 'new' | 'contacted' | 'site_visit_booked' | 'quoted' | 'won' | 'lost' | 'spam';
export type LeadTimeframe = 'asap' | 'within_3_months' | '3_to_6_months' | 'over_6_months' | 'flexible';
export type LogoImageData = {
src: string,
srcset: string,
width: number,
height: number,
hasOpaqueBackground: boolean,
isFallback: boolean,
darkSrc: string | null,
darkSrcset: string | null,
};
export type MapCircleData = {
label: string,
cx: number,
cy: number,
r: number,
outcome: string,
};
export type MapPointData = {
label: string,
x: number,
y: number,
outcome: string | null,
href: string | null,
};
export type MapProjectionData = {
west: number,
north: number,
xPerDegree: number,
yPerDegree: number,
};
export type NavigationData = {
header: HeaderNavigationItemData[],
footer: NavigationGroupData[],
};
export type NavigationGroupData = {
label: string,
href: string | null,
links: NavigationLinkData[],
};
export type NavigationLinkData = {
label: string,
href: string,
isExternal: boolean,
};
export type NavigationLinkType = 'service' | 'area' | 'page' | 'route' | 'url';
export type NavigationLocation = 'header' | 'footer';
export type NearbyAreasSectionData = {
type: PageSectionType,
eyebrow: string | null,
heading: string,
intro: string | null,
areas: AreaLinkData[],
};
export type OpeningHoursData = {
days: string,
hours: string,
};
export type OpeningScheduleData = {
days: Record<string, {
opens: string,
closes: string,
}[]>,
closures: string[],
};
export type PageSectionType = 'hero' | 'trust_strip' | 'services' | 'process' | 'areas' | 'projects' | 'testimonials' | 'faqs' | 'cta_band' | 'included' | 'related_services' | 'nearby_areas' | 'estimator' | 'contact_details' | 'inspiration' | 'portfolio' | 'examples' | 'review_wall' | 'protection' | 'commitments' | 'team' | 'timeline' | 'callback' | 'guides' | 'coverage_map' | 'video';
export type PageType = 'legal' | 'content';
export type PlanningRoute = 'permitted_development' | 'lawful_development_certificate' | 'prior_approval' | 'householder_planning' | 'not_needed';
export type PortfolioData = {
minimumMet: boolean,
eyebrow: string | null,
heading: string,
intro: string | null,
projects: ProjectCardData[],
examplesHeading: string,
examplesIntro: string | null,
examples: ProjectCardData[],
services: FilterOptionData[],
areas: FilterOptionData[],
service: string | null,
area: string | null,
resultsLabel: string,
};
export type ProcessSectionData = {
type: PageSectionType,
eyebrow: string | null,
heading: string,
intro: string | null,
steps: ProcessStepData[],
};
export type ProcessStepData = {
title: string,
body: string | null,
};
export type ProjectCardData = {
title: string,
href: string,
summary: string,
locationLabel: string | null,
serviceName: string | null,
badge: string | null,
disclosure: string | null,
image: ImageData | null,
photosLabel: string | null,
videoLabel: string | null,
};
export type ProjectPageData = {
title: string,
summary: string,
badge: string | null,
disclosure: string | null,
cover: ImageData | null,
breadcrumbs: BreadcrumbData[],
facts: FactData[],
story: StorySectionData[],
gallery: GalleryImageData[],
comparisons: ComparisonData[],
testimonials: TestimonialCardData[],
cta: ContactLinkData,
reveal: RevealData | null,
brief: string | null,
timeline: TimelineData | null,
featuredReview: TestimonialCardData | null,
similar: SimilarProjectCtaData | null,
serviceName: string | null,
video: VideoData | null,
};
export type ProjectType = 'completed' | 'prior_team' | 'example';
export type ProjectsSectionData = {
type: PageSectionType,
eyebrow: string | null,
heading: string,
intro: string | null,
projects: ProjectCardData[],
allHref: string,
bento: boolean,
};
export type ProtectionSectionData = {
type: PageSectionType,
eyebrow: string | null,
heading: string,
intro: string | null,
protection: ProtectionSummaryData,
compact: boolean,
};
export type ProtectionSummaryData = {
guarantees: GuaranteeData[],
insurance: InsuranceCoverData[],
accreditations: TrustAccreditationData[],
href: string | null,
};
export type RatingCountData = {
stars: number,
count: number,
};
export type RelatedServicesSectionData = {
type: PageSectionType,
eyebrow: string | null,
heading: string,
intro: string | null,
services: ServiceCardData[],
};
export type RevealData = {
finished: ImageData,
finishedFrame: RevealFrameData,
behind: ImageData,
behindFrame: RevealFrameData,
pins: RevealPinData[],
};
export type RevealFrameData = {
x: number,
y: number,
scale: number,
rotate: number,
};
export type RevealPinData = {
text: string,
x: number,
y: number,
};
export type ReviewRejectionReason = 'abusive' | 'personal_data' | 'not_about_our_work' | 'not_genuine' | 'customer_request';
export type ReviewStatus = 'pending' | 'published' | 'rejected';
export type ReviewWallData = {
eyebrow: string | null,
heading: string,
intro: string | null,
average: number | null,
total: number,
verifiedTotal: number,
basedOnLabel: string,
verifiedLabel: string | null,
distribution: RatingCountData[],
services: FilterOptionData[],
ratings: FilterOptionData[],
sources: FilterOptionData[],
service: string | null,
rating: string | null,
source: string | null,
reviews: TestimonialCardData[],
page: number,
lastPage: number,
previousHref: string | null,
nextHref: string | null,
resultsLabel: string,
policyHtml: string | null,
};
export type SeoData = {
title: string,
description: string | null,
canonical: string,
noindex: boolean,
ogTitle: string | null,
ogDescription: string | null,
image: ShareImageData | null,
type: string,
};
export type ServiceCardData = {
name: string,
summary: string,
href: string,
image: ImageData | null,
};
export type ServiceCategoryCardData = {
slug: string,
name: string,
summary: string | null,
services: ServiceCardData[],
};
export type ServiceHeroData = {
breadcrumbs: BreadcrumbData[],
eyebrow: string | null,
heading: string,
intro: string | null,
cta: ContactLinkData,
phone: ContactLinkData | null,
image: ImageData | null,
caption: string | null,
};
export type ServicePageData = {
hero: ServiceHeroData,
bodyHtml: string | null,
sections: Record<string, any>[],
};
export type ServicesSectionData = {
type: PageSectionType,
eyebrow: string | null,
heading: string,
intro: string | null,
categories: ServiceCategoryCardData[],
allHref: string | null,
categoryNav: boolean,
};
export type ShareImageData = {
url: string,
width: number,
height: number,
alt: string,
mimeType: string,
};
export type SimilarProjectCtaData = {
eyebrow: string | null,
heading: string,
intro: string | null,
cta: ContactLinkData,
phone: ContactLinkData | null,
};
export type SiteSeoData = {
siteName: string,
locale: string,
image: ShareImageData | null,
analytics: 'plausible' | 'fathom' | null,
};
export type SocialLinkData = {
network: string,
url: string,
};
export type StorySectionData = {
heading: string,
text: string,
};
export type TeamMemberCardData = {
name: string,
role: string,
bio: string | null,
experience: string | null,
qualifications: string[],
initials: string,
photo: ImageData | null,
};
export type TeamSectionData = {
type: PageSectionType,
eyebrow: string | null,
heading: string,
intro: string | null,
members: TeamMemberCardData[],
};
export type TestimonialCardData = {
body: string,
authorName: string,
authorLocation: string | null,
rating: number | null,
sourceLabel: string | null,
sourceUrl: string | null,
reviewedOn: string | null,
verified: boolean,
serviceName: string | null,
ownerResponse: string | null,
photos: GalleryImageData[],
};
export type TestimonialSource = 'google' | 'checkatrade' | 'trustpilot' | 'mybuilder' | 'houzz' | 'facebook' | 'direct';
export type TestimonialsSectionData = {
type: PageSectionType,
eyebrow: string | null,
heading: string,
intro: string | null,
testimonials: TestimonialCardData[],
allReviewsHref: string | null,
};
export type TimelineData = {
eyebrow: string | null,
heading: string,
intro: string | null,
steps: TimelineStepData[],
};
export type TimelineStepData = {
stageLabel: string | null,
title: string,
body: string | null,
photo: ImageData | null,
};
export type TocItemData = {
id: string,
text: string,
};
export type TrustAccreditationData = {
name: string,
membershipNumber: string | null,
verificationUrl: string | null,
logoUrl: string | null,
};
export type TrustInsuranceData = {
label: string,
cover: string,
};
export type TrustStripSectionData = {
type: PageSectionType,
trust: TrustSummaryData,
};
export type TrustSummaryData = {
averageRating: number | null,
reviewCount: number,
accreditations: TrustAccreditationData[],
insurance: TrustInsuranceData[],
coverageLabel: string,
};
export type UserRole = 'owner' | 'editor';
export type VideoData = {
title: string,
caption: string | null,
poster: ImageData,
kind: string,
src: string,
captionsUrl: string | null,
transcript: string[],
credit: string | null,
ownershipNotice: string | null,
providerNotice: string | null,
};
export type VideoSectionData = {
type: PageSectionType,
eyebrow: string | null,
heading: string,
intro: string | null,
video: VideoData,
};
export type Weekday = 'monday' | 'tuesday' | 'wednesday' | 'thursday' | 'friday' | 'saturday' | 'sunday';
export type WhatsAppMessagesData = {
general: string,
service: string,
postcode: string,
};
