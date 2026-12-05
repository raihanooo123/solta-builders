import { expect, test } from '@playwright/test';

test('a keyboard-focused card shows a full focus outline (not clipped by the card)', async ({
    page,
}) => {
    await page.goto('/services');

    const link = page
        .getByRole('link', { name: 'Loft Conversions', exact: true })
        .first();
    await link.focus();
    await page.keyboard.press('Shift+Tab');
    await page.keyboard.press('Tab');
    await expect(link).toBeFocused();

    const card = link.locator('xpath=ancestor::article[1]');
    await expect(card).toHaveCSS('outline-style', 'solid');
    expect(
        parseFloat(
            await card.evaluate((el) => getComputedStyle(el).outlineWidth),
        ),
    ).toBeGreaterThanOrEqual(2);
});
