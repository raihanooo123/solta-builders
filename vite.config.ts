import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import babel from '@rolldown/plugin-babel';
import tailwindcss from '@tailwindcss/vite';
import react, { reactCompilerPreset } from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { local } from 'laravel-vite-plugin/fonts';
import { defineConfig, lazyPlugins } from 'vite-plus';

export default defineConfig({
    plugins: lazyPlugins(() => [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.tsx'],
            refresh: true,
            // Fonts are self-hosted and served from /build: no third-party requests.
            fonts: [
                // Self-hosted WOFF2 only (Latin subset, SIL Open Font License), taken from
                // Bunny Fonts. bunny() also emitted separate WOFF @font-face rules, and the
                // browser downloaded those larger files instead of the preloaded WOFF2.
                local('Barlow', {
                    variants: [
                        {
                            src: 'resources/fonts/barlow/barlow-400.woff2',
                            weight: 400,
                        },
                        {
                            src: 'resources/fonts/barlow/barlow-500.woff2',
                            weight: 500,
                        },
                        {
                            src: 'resources/fonts/barlow/barlow-600.woff2',
                            weight: 600,
                        },
                    ],
                    preload: [{ weight: 400 }],
                }),
                // Headings. 700 is preloaded: the H1 is usually the largest element above the fold.
                local('Montserrat', {
                    variants: [
                        {
                            src: 'resources/fonts/montserrat/montserrat-600.woff2',
                            weight: 600,
                        },
                        {
                            src: 'resources/fonts/montserrat/montserrat-700.woff2',
                            weight: 700,
                        },
                    ],
                    preload: [{ weight: 700 }],
                }),
            ],
        }),
        inertia(),
        react(),
        babel({
            presets: [reactCompilerPreset()],
        }),
        tailwindcss(),
        wayfinder({
            formVariants: true,
        }),
    ]),
    server: {
        watch: {
            ignored: [
                '**/.agents/**',
                '**/.claude/**',
                '**/.cursor/**',
                '**/.junie/**',
                '**/vendor/**',
            ],
        },
    },
    lint: {
        ignorePatterns: [
            'vendor/**',
            'node_modules/**',
            'public/**',
            'bootstrap/ssr/**',
            'tailwind.config.js',
            'resources/js/actions/**',
            'resources/js/components/ui/*',
            'resources/js/routes/**',
            'resources/js/wayfinder/**',
            'resources/js/generated/**',
        ],
        options: {
            denyWarnings: true,
            typeAware: true,
        },
    },
    fmt: {
        printWidth: 80,
        tabWidth: 4,
        singleQuote: true,
        semi: true,
        singleAttributePerLine: false,
        htmlWhitespaceSensitivity: 'css',
        ignorePatterns: [
            '.github/**',
            'composer.json',
            'resources/js/components/ui/*',
            'resources/views/mail/*',
            'resources/js/generated/**',
        ],
        sortTailwindcss: {
            functions: ['clsx', 'cn', 'cva'],
            stylesheet: 'resources/css/app.css',
        },
    },
});
