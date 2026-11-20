import { execFileSync } from 'node:child_process';
import { expect, test } from '@playwright/test';
import type { BrowserContext, Page } from '@playwright/test';

// No cookie choice yet (the default storage state has one).
test.use({ storageState: { cookies: [], origins: [] } });

async function cookie(context: BrowserContext, name: string) {
    return (await context.cookies()).find((item) => item.name === name);
}

function banner(page: Page) {
    return page.getByRole('region', { name: 'Cookie choices' });
}

test('nothing optional is stored before a choice, and Reject all is as easy as Accept all', async ({
    page,
    context,
}) => {
    await page.goto('/?utm_source=flyer&utm_campaign=autumn');

    await expect(banner(page)).toBeVisible();
    expect(await cookie(context, 'solta_attribution')).toBeUndefined();

    // Equal prominence: same size and style.
    const accept = banner(page).getByRole('button', { name: 'Accept all' });
    const reject = banner(page).getByRole('button', { name: 'Reject all' });
    const [acceptBox, rejectBox] = [
        await accept.boundingBox(),
        await reject.boundingBox(),
    ];
    expect(rejectBox?.height).toBe(acceptBox?.height);
    expect(await reject.getAttribute('class')).toBe(
        await accept.getAttribute('class'),
    );

    await reject.click();
    await expect(banner(page)).toBeHidden();
    expect((await cookie(context, 'solta_consent'))?.value).toBe(
        'v1.attribution:0',
    );
    expect(await cookie(context, 'solta_attribution')).toBeUndefined();

    // The choice is remembered (about six months).
    const saved = await cookie(context, 'solta_consent');
    expect(saved?.expires ?? 0).toBeGreaterThan(
        Date.now() / 1000 + 170 * 86400,
    );
    await page.reload();
    await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
    await expect(banner(page)).toBeHidden();
});

test('with campaign tracking accepted, the landing campaign reaches the lead', async ({
    page,
    context,
}) => {
    await page.goto('/services?utm_source=facebook&utm_campaign=spring-lofts');
    await banner(page)
        .getByRole('button', { name: 'Manage preferences' })
        .click();

    const dialog = page.getByRole('dialog', { name: 'Cookie preferences' });
    await expect(
        dialog.getByRole('checkbox', { name: /Essential/ }),
    ).toBeDisabled();
    await dialog.getByRole('checkbox', { name: 'Campaign tracking' }).check();
    await dialog.getByRole('button', { name: 'Save preferences' }).click();

    await expect(dialog).toBeHidden();
    await expect(banner(page)).toBeHidden();
    expect((await cookie(context, 'solta_consent'))?.value).toBe(
        'v1.attribution:1',
    );
    expect(
        decodeURIComponent(
            (await cookie(context, 'solta_attribution'))?.value ?? '',
        ),
    ).toContain('"utm_campaign":"spring-lofts"');

    // Later, on another page without UTM parameters, the visitor asks for a quote.
    await page.goto('/quote');
    await page.getByLabel('Postcode of the property').fill('LU1 1AA');
    await page.getByRole('button', { name: 'Continue' }).click();
    await page
        .getByLabel('Tell us about the project')
        .fill('A loft conversion with a rear dormer and an en-suite.');
    await page.getByRole('button', { name: 'Continue' }).click();
    await page.getByLabel('Your name').fill('Campaign Visitor');
    await page.getByLabel('Email address').fill('campaign@example.org');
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
        "select utm_source, utm_campaign, landing_page from leads where email = 'campaign@example.org'",
    ]).toString();
    const lead = JSON.parse(json)[0];
    expect(lead.utm_source).toBe('facebook');
    expect(lead.utm_campaign).toBe('spring-lofts');
    // Laravel sorts the query string; the landing page is the same.
    expect(lead.landing_page).toMatch(/^\/services\?/);
    expect(lead.landing_page).toContain('utm_source=facebook');
    expect(lead.landing_page).toContain('utm_campaign=spring-lofts');
});

test('Cookie settings in the footer reopens the choice, and withdrawing deletes the record', async ({
    page,
    context,
}) => {
    await page.goto('/?utm_source=google');
    await banner(page).getByRole('button', { name: 'Accept all' }).click();
    expect(await cookie(context, 'solta_attribution')).toBeDefined();

    await page.getByRole('button', { name: 'Cookie settings' }).click();
    const dialog = page.getByRole('dialog', { name: 'Cookie preferences' });
    await expect(
        dialog.getByRole('checkbox', { name: 'Campaign tracking' }),
    ).toBeChecked();

    // Escape closes without changing anything.
    await page.keyboard.press('Escape');
    await expect(dialog).toBeHidden();
    expect((await cookie(context, 'solta_consent'))?.value).toBe(
        'v1.attribution:1',
    );

    await page.getByRole('button', { name: 'Cookie settings' }).click();
    await dialog.getByRole('button', { name: 'Reject all' }).click();
    expect((await cookie(context, 'solta_consent'))?.value).toBe(
        'v1.attribution:0',
    );
    expect(await cookie(context, 'solta_attribution')).toBeUndefined();
});

test('the banner works from the keyboard', async ({ page, context }) => {
    await page.goto('/');
    await expect(banner(page)).toBeVisible();

    // Skip link first, then the banner's buttons.
    await page.keyboard.press('Tab');
    await expect(
        page.getByRole('link', { name: 'Skip to main content' }),
    ).toBeFocused();
    await page.keyboard.press('Tab');
    await expect(
        banner(page).getByRole('button', { name: 'Accept all' }),
    ).toBeFocused();
    await page.keyboard.press('Tab');
    await expect(
        banner(page).getByRole('button', { name: 'Reject all' }),
    ).toBeFocused();
    await page.keyboard.press('Enter');

    await expect(banner(page)).toBeHidden();
    await expect(page.locator('#main')).toBeFocused();
    expect((await cookie(context, 'solta_consent'))?.value).toBe(
        'v1.attribution:0',
    );
});
