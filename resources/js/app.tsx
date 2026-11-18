import { createInertiaApp } from '@inertiajs/react';
import SiteLayout from '@/layouts/site-layout';

const appName: string = import.meta.env.VITE_APP_NAME ?? '';

void createInertiaApp({
    title: (title) => (title ? `${title} | ${appName}` : appName),
    layout: () => SiteLayout,
    strictMode: true,
    progress: {
        color: '#B7860B',
    },
});
