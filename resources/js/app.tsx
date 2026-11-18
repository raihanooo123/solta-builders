import { createInertiaApp } from '@inertiajs/react';
import SiteLayout from '@/layouts/site-layout';

void createInertiaApp({
    // Pages pass their full title (the company name comes from settings, not env).
    title: (title) => title,
    layout: () => SiteLayout,
    strictMode: true,
    progress: {
        color: '#B7860B',
    },
});
