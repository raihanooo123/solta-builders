import { expect, test } from '@playwright/test';

/** One open link per Playwright project (tests/e2e/serve.sh). */
const linkFor = (project: string) =>
    `/review/${`e2e-review-${project}`.padEnd(48, '0')}`;

test('a customer reviews their project from the invite link, fixing errors on the way', async ({
    page,
}, testInfo) => {
    const link = linkFor(testInfo.project.name);
    await page.goto(link);

    await expect(
        page.getByRole('heading', { level: 1, name: 'Review your project' }),
    ).toBeVisible();
    await expect(page.getByText(/Hello Sam/)).toBeVisible();

    // Sending with nothing filled in lists the problems and focuses the summary.
    await page.getByRole('button', { name: 'Send my review' }).click();
    const summary = page
        .getByRole('alert')
        .filter({ hasText: 'Please check the following' });
    await expect(summary).toBeFocused();
    await expect(summary).toContainText('Choose a rating from 1 to 5 stars.');

    // Stars are a radio group: choose by keyboard.
    await page.getByLabel('3 out of 5 stars, Average').focus();
    await page.keyboard.press('ArrowRight');
    await expect(page.getByLabel('4 out of 5 stars, Good')).toBeChecked();

    await page
        .getByLabel('Your review')
        .fill('Tidy and on time; one small delay with the tiles.');
    await page.locator('label').filter({ hasText: 'Sam Example' }).click();
    await page.getByLabel(/Your town/).fill('Luton');
    await page.getByLabel(/I agree to .* publishing my review/).check();
    // The spam check refuses forms sent within 3 seconds of loading.
    await page.waitForTimeout(3000);
    await page.getByRole('button', { name: 'Send my review' }).click();

    await expect(
        page.getByRole('heading', {
            level: 1,
            name: 'Thank you for your review',
        }),
    ).toBeVisible();

    // The link works once.
    const response = await page.goto(link);
    expect(response?.status()).toBe(410);
    await expect(
        page.getByText('A review has already been sent with this link.'),
    ).toBeVisible();
});
