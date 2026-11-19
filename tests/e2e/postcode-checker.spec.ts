import { expect, test } from '@playwright/test';

test.describe('postcode checker (home page)', () => {
    test('a covered postcode shows the result and continues to the quote form with it filled in', async ({
        page,
    }) => {
        await page.goto('/');
        const checker = page.getByRole('region', {
            name: 'Check we cover your area',
        });

        await checker.getByLabel('Your postcode').fill('lu1 1aa');
        await checker.getByRole('button', { name: 'Check' }).click();

        const status = checker.getByRole('status');
        await expect(status).toContainText('we cover your area');
        await status
            .getByRole('link', { name: 'Continue to your quote' })
            .click();

        await expect(page).toHaveURL(/\/quote\?postcode=LU1(%20|\+)1AA/);
        await expect(
            page.getByRole('heading', { level: 1, name: 'Get a free quote' }),
        ).toBeVisible();
        await expect(page.getByLabel('Postcode of the property')).toHaveValue(
            'LU1 1AA',
        );
    });

    test('a postcode outside every rule is "by request", not refused', async ({
        page,
    }) => {
        await page.goto('/');
        const checker = page.getByRole('region', {
            name: 'Check we cover your area',
        });

        await checker.getByLabel('Your postcode').fill('EH1 1AA');
        await checker.getByLabel('Your postcode').press('Enter');

        await expect(checker.getByRole('status')).toContainText(
            'we can often still help',
        );
        await expect(
            checker.getByRole('link', { name: 'Continue to your quote' }),
        ).toBeVisible();
    });

    test('an invalid postcode shows an error linked to the field', async ({
        page,
    }) => {
        await page.goto('/');
        const input = page
            .getByRole('region', { name: 'Check we cover your area' })
            .getByLabel('Your postcode');

        await input.fill('not a postcode');
        await input.press('Enter');

        await expect(input).toHaveAttribute('aria-invalid', 'true');
        await expect(input).toHaveAccessibleDescription(/full UK postcode/);
    });
});
