import type {
    BrandData,
    CompanyData,
    ConsentData,
    NavigationData,
    SiteSeoData,
} from '@/generated/types';

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            brand: BrandData;
            company: CompanyData;
            navigation: NavigationData;
            /** Dot-keyed interface strings from lang/en_GB. */
            translations: Record<string, string>;
            /** Sharing defaults and the analytics provider. */
            site: SiteSeoData;
            /** Cookie consent set-up; no categories = no banner. */
            consent: ConsentData;
            [key: string]: unknown;
        };
    }
}
