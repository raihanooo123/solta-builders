import { createHmac } from 'node:crypto';
import { expect, test } from '@playwright/test';

/** RFC 6238 code for a base32 secret (what an authenticator app shows). */
function totp(secret: string, at = Date.now()): string {
    const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    let bits = '';

    for (const char of secret.replace(/=+$/, '')) {
        bits += alphabet.indexOf(char).toString(2).padStart(5, '0');
    }

    const key = Buffer.from(
        bits.match(/.{8}/g)!.map((byte) => parseInt(byte, 2)),
    );
    const counter = Buffer.alloc(8);
    counter.writeBigUInt64BE(BigInt(Math.floor(at / 1000 / 30)));
    const hmac = createHmac('sha1', key).update(counter).digest();
    const offset = hmac[hmac.length - 1] & 0xf;
    const code = (hmac.readUInt32BE(offset) & 0x7fffffff) % 1_000_000;

    return code.toString().padStart(6, '0');
}

test.use({ viewport: { width: 1280, height: 900 } });

test('an owner signs in with two-factor, opens a new lead and marks it contacted', async ({
    page,
}, testInfo) => {
    test.skip(
        testInfo.project.name !== 'desktop',
        'Admin journey: desktop only',
    );

    await page.goto('/admin/login');
    await page.getByLabel('Email address').fill('owner@e2e.test');
    await page.locator('input[type=password]').fill('e2e-password-123');
    await page.getByRole('button', { name: 'Sign in' }).click();

    // Two-factor challenge: six digit boxes, submitted when complete.
    const code = page.getByRole('group', { name: /authenticator app/ });
    await expect(code).toBeVisible();
    await code.locator('input').first().click();
    await page.keyboard.type(totp('JBSWY3DPEHPK3PXP'));

    await expect(page).toHaveURL(/\/admin$/);
    await page.goto('/admin/leads');
    await expect(page.getByText('SB-E2E-0001')).toBeVisible();

    await page.getByText('SB-E2E-0001').click();
    await expect(page.getByText('Admin Journey')).toBeVisible();

    await page.goto('/admin/leads');
    const row = page.getByRole('row').filter({ hasText: 'SB-E2E-0001' });
    await row.getByRole('button', { name: 'Change status' }).click();
    const dialog = page.getByRole('dialog');
    await dialog.getByRole('combobox').first().click();
    await page.getByRole('option', { name: 'Contacted' }).click();
    await dialog.getByRole('button', { name: /submit|save|confirm/i }).click();

    await page.getByText('Contacted', { exact: true }).first().click();
    await expect(page.getByText('SB-E2E-0001')).toBeVisible();
});
