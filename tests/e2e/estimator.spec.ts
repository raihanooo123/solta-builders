import { execFileSync } from 'node:child_process';
import { expect, test } from '@playwright/test';

test('an estimate is calculated, announced and carried into the quote form and the lead', async ({
    page,
}) => {
    await page.goto('/estimate?service=house-extensions');
    await expect(page.getByRole('heading', { level: 1 })).toBeVisible();

    await page.getByLabel(/Floor area/).fill('20');
    await page.locator('label').filter({ hasText: 'Premium' }).click();
    await page.locator('label').filter({ hasText: 'Roof lights' }).click();
    await page.getByRole('button', { name: 'Show my estimate' }).click();

    // Demo rates: 20 m² × £1,800–2,600 × 1.35 + roof lights £1,500–3,500, rounded.
    const result = page.getByRole('main').getByRole('status');
    await expect(result).toContainText('£50,000 to £74,000');
    await expect(result).toContainText('No VAT is charged.');
    await expect(result).not.toContainText('where applicable');

    await result.getByRole('link', { name: 'Get an exact quote' }).click();
    await expect(page).toHaveURL(/\/quote\?/);
    await expect(page.getByText('£50,000 to £74,000')).toBeVisible();

    await page.getByLabel('Postcode of the property').fill('LU1 1AA');
    await page.getByRole('button', { name: 'Continue' }).click();
    await expect(page.getByLabel('Type of work')).toHaveValue(/\d+/);
    await page
        .getByLabel('Tell us about the project')
        .fill(
            'A rear extension of about twenty square metres with roof lights.',
        );
    await page.getByRole('button', { name: 'Continue' }).click();
    await page.getByLabel('Your name').fill('Estimator Visitor');
    await page.getByLabel('Email address').fill('estimate@example.org');
    await page
        .locator('label')
        .filter({ hasText: /^Email$/ })
        .click();
    await page.locator('label').filter({ hasText: 'Homeowner' }).click();
    await page.getByRole('button', { name: 'Continue' }).click();
    await page
        .getByRole('checkbox', { name: /contacting me about this request/ })
        .check();
    await page.waitForTimeout(3000);
    await page.getByRole('button', { name: 'Send my request' }).click();
    await expect(
        page.getByRole('heading', {
            level: 1,
            name: 'We have received your request',
        }),
    ).toBeVisible();

    const json = execFileSync('sqlite3', [
        '-json',
        'database/e2e.sqlite',
        "select estimate_low, estimate_high from leads where email = 'estimate@example.org'",
    ]).toString();
    const lead = JSON.parse(json)[0];
    expect(Number(lead.estimate_low)).toBe(50000);
    expect(Number(lead.estimate_high)).toBe(74000);
});

test('the estimator explains a size outside the allowed range', async ({
    page,
}) => {
    await page.goto('/estimate?service=house-extensions');
    await page.getByLabel(/Floor area/).fill('500');
    await page.getByRole('button', { name: 'Show my estimate' }).click();

    await expect(page.getByLabel(/Floor area/)).toHaveAttribute(
        'aria-invalid',
        'true',
    );
    await expect(page.getByRole('main').getByRole('status')).toBeEmpty();
});
