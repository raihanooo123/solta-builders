export type AreaType = 'region' | 'county' | 'town';
export type BrandData = {
name: string,
stacked: LogoImageData | null,
horizontal: LogoImageData | null,
mark: LogoImageData | null,
};
export type BudgetBand = 'under_10k' | '10k_25k' | '25k_50k' | '50k_100k' | '100k_250k' | 'over_250k';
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
};
export type ContactLinkData = {
label: string,
href: string,
};
export type CoverageOutcome = 'covered' | 'on_request' | 'not_covered';
export type CoverageRuleType = 'postcode_area' | 'postcode_district' | 'radius';
export type CustomerType = 'homeowner' | 'landlord' | 'business' | 'developer' | 'other';
export type EstimatorUnit = 'sqm' | 'linear_m' | 'item' | 'room' | 'project';
export type HeaderNavigationItemData = {
label: string,
href: string | null,
isExternal: boolean,
links: NavigationLinkData[],
serviceGroups: NavigationGroupData[],
};
export type InsuranceType = 'public_liability' | 'employers_liability' | 'contractors_all_risk' | 'professional_indemnity';
export type LeadStatus = 'new' | 'contacted' | 'site_visit_booked' | 'quoted' | 'won' | 'lost' | 'spam';
export type LeadTimeframe = 'asap' | 'within_3_months' | '3_to_6_months' | 'over_6_months' | 'flexible';
export type LogoImageData = {
src: string,
srcset: string,
width: number,
height: number,
hasOpaqueBackground: boolean,
isFallback: boolean,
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
export type OpeningHoursData = {
days: string,
hours: string,
};
export type PageType = 'legal' | 'content';
export type ProjectType = 'completed' | 'prior_team' | 'example';
export type SocialLinkData = {
network: string,
url: string,
};
export type TestimonialSource = 'google' | 'checkatrade' | 'trustpilot' | 'mybuilder' | 'houzz' | 'facebook' | 'direct';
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
export type TrustSummaryData = {
averageRating: number | null,
reviewCount: number,
accreditations: TrustAccreditationData[],
insurance: TrustInsuranceData[],
coverageLabel: string,
};
