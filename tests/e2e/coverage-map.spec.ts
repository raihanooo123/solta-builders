import { expect, test } from '@playwright/test';

test('the coverage map lists every place, and a postcode check from the keyboard drops a pin', async ({
    page,
}) => {
    await page.goto('/areas');
    const map = page.getByRole('region', { name: 'Where we work' });
    await map.scrollIntoViewIfNeeded();

    await expect(
        map.getByRole('img', { name: 'Map of the areas we cover' }),
    ).toBeVisible();
    await expect(map.getByTestId('coverage-map-pin')).toHaveCount(0);

    // Every place is also in a list.
    await map.getByText('Places on the map').click();
    await expect(map.getByText('LU – Luton')).toBeVisible();

    const postcode = map.getByLabel('Postcode', { exact: true });
    await postcode.focus();
    await page.keyboard.type('lu1 1aa');
    await page.keyboard.press('Enter');

    await expect(map.getByRole('status')).toContainText('we cover your area');
    await expect(map.getByTestId('coverage-map-pin')).toBeVisible();
    await expect(map.getByText('Your postcode: LU1 1AA')).toBeVisible();
});

test('the pin does not animate when reduced motion is preferred', async ({
    page,
}) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.goto('/areas');
    const map = page.getByRole('region', { name: 'Where we work' });

    await map.getByLabel('Postcode', { exact: true }).fill('LU1 1AA');
    await map.getByRole('button', { name: 'Check' }).click();

    const drop = map.getByTestId('coverage-map-pin').locator('g').first();
    await expect(drop).toHaveCSS('animation-name', 'none');
});
