import { expect, test } from '@playwright/test';

test('an old URL redirects to its new page', async ({ page }) => {
    const response = await page.goto('/old-extensions?utm_source=flyer');

    await expect(page).toHaveURL(
        /\/services\/house-extensions\?utm_source=flyer$/,
    );
    expect(response?.status()).toBe(200);
    await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
});

test('an unknown URL shows the 404 page with a way back', async ({ page }) => {
    const response = await page.goto('/no/such/page');

    expect(response?.status()).toBe(404);
    await expect(
        page.getByRole('heading', { level: 1, name: 'Page not found' }),
    ).toBeVisible();
    // The site layout is there: header navigation and footer.
    await expect(page.getByRole('contentinfo')).toBeVisible();

    await page.getByRole('link', { name: 'Go to the home page' }).click();
    await expect(page).toHaveURL(/127\.0\.0\.1:8400\/$/);
});

test('a removed page says so (410)', async ({ page }) => {
    const response = await page.goto('/old-offer');

    expect(response?.status()).toBe(410);
    await expect(
        page.getByRole('heading', { level: 1, name: 'Page removed' }),
    ).toBeVisible();
});
