import { defineConfig, devices } from '@playwright/test';

/**
 * Key journeys (postcode checker, quote form, estimator, cookie consent,
 * redirects and error pages) against a real server on port
 * 8400 with its own SQLite database (tests/e2e/serve.sh). Run `npm run build`
 * first so the built assets are current. `npm run test:e2e`.
 */
export default defineConfig({
    testDir: 'tests/e2e',
    fullyParallel: false,
    workers: 1,
    forbidOnly: !!process.env.CI,
    reporter: process.env.CI ? 'github' : 'list',
    use: {
        baseURL: 'http://127.0.0.1:8400',
        // Cookie choice already made (optional cookies rejected), so the banner
        // stays out of the way; cookie-consent.spec.ts starts without it.
        storageState: {
            cookies: [
                {
                    name: 'solta_consent',
                    value: 'v1.attribution:0',
                    domain: '127.0.0.1',
                    path: '/',
                    expires: -1,
                    httpOnly: false,
                    secure: false,
                    sameSite: 'Lax',
                },
            ],
            origins: [],
        },
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
    },
    projects: [
        { name: 'mobile', use: { ...devices['Pixel 7'] } },
        {
            name: 'desktop',
            use: {
                ...devices['Desktop Chrome'],
                viewport: { width: 1280, height: 900 },
            },
        },
    ],
    webServer: {
        command: 'sh tests/e2e/serve.sh',
        url: 'http://127.0.0.1:8400/up',
        timeout: 180_000,
        reuseExistingServer: false,
    },
});
