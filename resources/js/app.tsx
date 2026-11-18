import { createInertiaApp } from '@inertiajs/react';

const appName: string = import.meta.env.VITE_APP_NAME ?? '';

void createInertiaApp({
    title: (title) => (title ? `${title} | ${appName}` : appName),
    strictMode: true,
    progress: {
        color: '#B7860B',
    },
});
