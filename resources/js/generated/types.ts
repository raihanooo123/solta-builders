export type AreaType = 'region' | 'county' | 'town';
export type BrandData = {
name: string,
stacked: LogoImageData | null,
horizontal: LogoImageData | null,
mark: LogoImageData | null,
};
export type BudgetBand = 'under_10k' | '10k_25k' | '25k_50k' | '50k_100k' | '100k_250k' | 'over_250k';
export type CoverageOutcome = 'covered' | 'on_request' | 'not_covered';
export type CoverageRuleType = 'postcode_area' | 'postcode_district' | 'radius';
export type CustomerType = 'homeowner' | 'landlord' | 'business' | 'developer' | 'other';
export type EstimatorUnit = 'sqm' | 'linear_m' | 'item' | 'room' | 'project';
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
export type PageType = 'legal' | 'content';
export type ProjectType = 'completed' | 'prior_team' | 'example';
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
