import type { BrandData } from '@/generated/types';

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            brand: BrandData;
            [key: string]: unknown;
        };
    }
}
