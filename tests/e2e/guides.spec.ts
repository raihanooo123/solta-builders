import { expect, test } from '@playwright/test';

test('a visitor finds a guide, reads it with today’s costs and prints it', async ({
    page,
}) => {
    await page.addInitScript(() => {
        window.print = () => {
            document.body.dataset.printed = 'yes';
        };
    });
    await page.goto('/guides');
    await expect(
        page.getByRole('heading', { level: 1, name: 'Building guides' }),
    ).toBeVisible();

    // Filter by type through the URL.
    await page.getByRole('link', { name: 'Planning guide' }).click();
    await expect(page).toHaveURL(/\/guides\?type=planning/);
    await expect(
        page.getByRole('link', { name: /what a house extension costs/ }),
    ).toHaveCount(0);
    await page.getByRole('link', { name: 'All guides' }).click();

    await page
        .getByRole('link', { name: 'Demo guide: what a house extension costs' })
        .click();
    await expect(
        page.getByRole('heading', {
            level: 1,
            name: 'Demo guide: what a house extension costs',
        }),
    ).toBeVisible();
    await expect(page.getByText(/minute read/)).toBeVisible();

    const costs = page.getByRole('region', { name: 'Typical costs today' });
    await expect(costs).toContainText('House Extensions');
    await expect(costs).toContainText(/£[\d,]+ to £[\d,]+/);

    // The contents list jumps to its section.
    await page
        .getByRole('navigation', { name: 'On this page' })
        .getByRole('link', { name: 'How to keep costs down' })
        .click();
    await expect(page).toHaveURL(/#how-to-keep-costs-down$/);

    await page.getByRole('button', { name: 'Print this guide' }).click();
    await expect(page.locator('body')).toHaveAttribute('data-printed', 'yes');

    // In print: no site header or buttons; the text, costs and FAQs remain.
    await page.emulateMedia({ media: 'print' });
    await expect(
        page.getByRole('button', { name: 'Print this guide' }),
    ).toBeHidden();
    await expect(page.getByRole('banner')).toBeHidden();
    await expect(costs).toBeVisible();
    await expect(
        page.getByText('Is VAT included in the figures?'),
    ).toBeVisible();
});

test('planning guides carry the planning disclaimer', async ({ page }) => {
    await page.goto(
        '/guides/demo-guide-do-you-need-planning-permission-for-a-loft-conversion',
    );
    await expect(page.getByRole('note')).toContainText('Please note:');
    await expect(
        page.getByRole('region', { name: 'Typical costs today' }),
    ).toHaveCount(0);
});
