import type { BrandData, CompanyData, NavigationData } from '@/generated/types';

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            brand: BrandData;
            company: CompanyData;
            navigation: NavigationData;
            /** Dot-keyed interface strings from lang/en_GB. */
            translations: Record<string, string>;
            [key: string]: unknown;
        };
    }
}
