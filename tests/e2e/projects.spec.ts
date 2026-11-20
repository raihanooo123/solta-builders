import { expect, test } from '@playwright/test';

test('the portfolio grid filters by service through the URL', async ({
    page,
}) => {
    await page.goto('/projects');
    await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
    await expect(
        page.getByText('Our team’s earlier work').first(),
    ).toBeVisible();

    await page
        .getByLabel('Service')
        .selectOption({ label: 'House Extensions' });
    await expect(page).toHaveURL(/service=house-extensions/);
    await expect(page.getByRole('main').getByRole('status')).toHaveText(
        '1 project',
    );

    await page.getByRole('button', { name: 'Clear filters' }).click();
    await expect(page).not.toHaveURL(/service=/);
});

test('project photos open in an accessible lightbox; the before/after slider works from the keyboard', async ({
    page,
}) => {
    await page.goto(
        '/projects/demo-single-storey-rear-extension-with-roof-lights',
    );

    const second = page.getByRole('button', { name: 'Open photo 2 of 3' });
    await second.focus();
    await page.keyboard.press('Enter');

    const dialog = page.getByRole('dialog', { name: 'Photo viewer' });
    await expect(dialog).toBeVisible();
    await expect(dialog).toHaveAttribute('aria-modal', 'true');
    await expect(page.getByText('Test caption 2')).toBeVisible();

    await page.keyboard.press('ArrowRight');
    await expect(page.getByText('Test caption 3')).toBeVisible();

    await page.keyboard.press('Escape');
    await expect(dialog).toBeHidden();
    await expect(second).toBeFocused();

    const slider = page.getByRole('slider', { name: /Before and after/ });
    await slider.focus();
    await page.keyboard.press('Home');
    await expect(slider).toHaveAttribute('aria-valuetext', '100% after shown');
});

test('service pages show "Ideas & inspiration" with credits and a not-our-work notice', async ({
    page,
}) => {
    await page.goto('/services/kitchen-renovations');

    const strip = page.getByRole('list', { name: /Ideas and inspiration/ });
    await strip.scrollIntoViewIfNeeded();
    await expect(strip.getByRole('listitem')).toHaveCount(2);
    await expect(
        strip.getByText('Photo: Test Photographer').first(),
    ).toBeVisible();
    await expect(page.getByText(/not Solta Builders’ work/)).toBeVisible();
});
