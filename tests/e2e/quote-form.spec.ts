import { execFileSync } from 'node:child_process';
import { expect, test } from '@playwright/test';
import type { Page } from '@playwright/test';

/** Choice tiles hide the native radio visually; people click the tile. */
async function choose(page: Page, label: string) {
    await page.locator('label').filter({ hasText: label }).click();
    await expect(page.getByLabel(label, { exact: true })).toBeChecked();
}

/** Latest lead in the e2e database (tests/e2e/serve.sh). */
function latestLead(): Record<string, string> {
    const json = execFileSync('sqlite3', [
        '-json',
        'database/e2e.sqlite',
        'select reference, postcode, utm_source, utm_campaign, preferred_contact_method, coverage_outcome, contact_consent_at, marketing_consent_at from leads order by id desc limit 1',
    ]).toString();

    return JSON.parse(json || '[{}]')[0];
}

test('a visitor completes the quote form step by step, fixing errors on the way', async ({
    page,
}) => {
    await page.goto(
        '/quote?postcode=lu11aa&utm_source=e2e&utm_campaign=lofts&ref=ignored',
    );

    // Step 1: postcode (prefilled from the URL).
    await expect(page.getByLabel('Postcode of the property')).toHaveValue(
        'LU1 1AA',
    );
    await page.getByRole('button', { name: 'Continue' }).click();

    // Step 2: project. Continuing with nothing filled in shows the error summary.
    const stepHeading = page.getByRole('heading', {
        level: 2,
        name: 'Your project',
    });
    await expect(stepHeading).toBeFocused();
    await page.getByRole('button', { name: 'Continue' }).click();
    const summary = page
        .getByRole('alert')
        .filter({ hasText: 'There is a problem' });
    await expect(summary).toBeVisible();
    await expect(summary).toBeFocused();
    await expect(page.getByLabel('Tell us about the project')).toHaveAttribute(
        'aria-invalid',
        'true',
    );

    await page
        .getByLabel('Tell us about the project')
        .fill(
            'Single-storey rear extension, about 4 by 3 metres, with roof lights.',
        );
    await choose(page, 'Within 3 months');
    await page.getByLabel(/Photos or plans/).setInputFiles({
        name: 'garden.png',
        mimeType: 'image/png',
        buffer: Buffer.from(
            '89504e470d0a1a0a0000000d49484452000000010000000108060000001f15c4890000000d49444154789c6360000002000154a24f5f0000000049454e44ae426082',
            'hex',
        ),
    });
    await expect(
        page.getByRole('button', { name: 'Remove garden.png' }),
    ).toBeVisible();
    await page.getByRole('button', { name: 'Continue' }).click();

    // Step 3: details. WhatsApp needs a phone number.
    await expect(
        page.getByRole('heading', { level: 2, name: 'Your details' }),
    ).toBeFocused();
    await page.getByLabel('Your name').fill('Sam Example');
    await page.getByLabel('Email address').fill('sam@example.org');
    await choose(page, 'WhatsApp');
    await choose(page, 'Homeowner');
    await page.getByRole('button', { name: 'Continue' }).click();
    await expect(
        page.getByRole('alert').filter({ hasText: 'phone number' }),
    ).toBeVisible();
    await page.getByLabel(/Phone number/).fill('07700 900123');
    await page.getByRole('button', { name: 'Continue' }).click();

    // Step 4: review, consent and send.
    await expect(
        page.getByRole('heading', { level: 2, name: 'Check and send' }),
    ).toBeFocused();
    await expect(page.getByText('Single-storey rear extension')).toBeVisible();
    await expect(page.getByText('garden.png')).toBeVisible();

    await page.waitForTimeout(3000); // the form refuses submissions faster than a person could make them
    await page.getByRole('button', { name: 'Send my request' }).click();
    await expect(
        page.getByRole('alert').filter({ hasText: 'contact you' }),
    ).toBeVisible();

    await page
        .getByRole('checkbox', { name: /contacting me about this request/ })
        .check();
    await page.getByRole('button', { name: 'Send my request' }).click();

    // Thank-you page with the reference.
    await expect(
        page.getByRole('heading', {
            level: 1,
            name: 'We have received your request',
        }),
    ).toBeVisible();
    const reference = await page
        .getByText(/^SB-\d{4}-[A-Z0-9]{5}$/)
        .textContent();

    const lead = latestLead();
    expect(lead.reference).toBe(reference);
    expect(lead.postcode).toBe('LU1 1AA');
    expect(lead.utm_source).toBe('e2e');
    expect(lead.utm_campaign).toBe('lofts');
    expect(lead.preferred_contact_method).toBe('whatsapp');
    expect(lead.coverage_outcome).toBe('covered');
    expect(lead.contact_consent_at).toBeTruthy();
    expect(lead.marketing_consent_at).toBeNull();
});

test('the quote form can be completed with the keyboard alone', async ({
    page,
}) => {
    await page.goto('/quote?postcode=SW1A1AA');
    await page.getByLabel('Postcode of the property').focus();

    // Tab from the postcode field to Continue (past the Check button) and press Enter.
    await page.keyboard.press('Tab');
    await page.keyboard.press('Tab');
    await expect(page.getByRole('button', { name: 'Continue' })).toBeFocused();
    await page.keyboard.press('Enter');

    await expect(
        page.getByRole('heading', { level: 2, name: 'Your project' }),
    ).toBeFocused();
    await page.keyboard.press('Tab'); // type of work
    await page.keyboard.press('Tab'); // description
    await expect(page.getByLabel('Tell us about the project')).toBeFocused();
    await page.keyboard.type(
        'Kitchen refit with a new layout and an extra window.',
    );
});
