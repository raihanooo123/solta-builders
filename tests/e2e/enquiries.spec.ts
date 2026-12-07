import { execFileSync } from 'node:child_process';
import { expect, test } from '@playwright/test';
import type { Page } from '@playwright/test';

/** Hours from serve.sh: Mon–Fri 8am–5:30pm, Sat 9am–1pm, closed Sunday and 25 Dec. */
async function statusAt(page: Page, isoTime: string) {
    await page.clock.setFixedTime(new Date(isoTime));
    await page.goto('/contact');

    return page.getByRole('main').getByTestId('open-status');
}

test('the opening status is worked out in UK time, including holiday closures', async ({
    page,
}) => {
    // December is GMT, so UTC is UK time.
    let status = await statusAt(page, '2026-12-07T10:00:00Z'); // Monday
    await expect(status).toHaveText(/Open now\s*until 5:30pm/);
    await expect(status.getByRole('link')).toHaveCount(0);

    status = await statusAt(page, '2026-12-07T07:15:00Z'); // Monday, early
    await expect(status).toContainText('Closed now');
    await expect(status).toContainText('opens at 8am');

    status = await statusAt(page, '2026-12-12T14:00:00Z'); // Saturday afternoon
    await expect(status).toContainText('opens Monday at 8am');

    status = await statusAt(page, '2026-12-25T10:00:00Z'); // Christmas Day (a Friday)
    await expect(status).toContainText('Closed today');
    await expect(status).toContainText('opens tomorrow at 9am');

    // British Summer Time: 17:00 UTC is 6pm in the UK, after closing.
    status = await statusAt(page, '2026-06-08T17:00:00Z'); // Monday
    await expect(status).toContainText('Closed now');
    await expect(status).toContainText('opens tomorrow at 8am');

    // When closed, a callback is offered.
    await status.getByRole('link', { name: 'Request a callback' }).click();
    await expect(page).toHaveURL(/\/contact#callback$/);
    await expect(
        page.getByRole('heading', { name: 'Request a callback' }),
    ).toBeInViewport();
});

test('a visitor asks for a callback and gets a reference with the next steps', async ({
    page,
}, testInfo) => {
    const name = `Callback ${testInfo.project.name}`;
    await page.goto('/contact#callback');
    const form = page.locator('#callback');

    await form.getByRole('button', { name: 'Request my callback' }).click();
    await expect(
        form.getByText('Choose when we should call you.'),
    ).toBeVisible();

    await form.getByLabel('Your name').fill(name);
    await form.getByLabel('Phone number').fill('07700 900456');
    await form
        .locator('label')
        .filter({ hasText: 'Afternoon (12pm to 5pm)' })
        .click();
    await form.getByLabel(/Postcode of the property/).fill('lu1 1aa');
    await form
        .getByRole('checkbox', { name: /calling me about this request/ })
        .check();
    await page.waitForTimeout(3000); // the minimum fill time
    await form.getByRole('button', { name: 'Request my callback' }).click();

    await expect(
        form.getByRole('heading', { name: 'We will call you back' }),
    ).toBeFocused();
    const reference = await form.getByTestId('callback-reference').innerText();
    expect(reference).toMatch(/^SB-/);
    await expect(form).toContainText(
        'We will ring you afternoon (12pm to 5pm).',
    );
    await expect(
        form.getByRole('heading', { name: 'What happens next?' }),
    ).toBeVisible();

    const json = execFileSync('sqlite3', [
        '-json',
        'database/e2e.sqlite',
        `select kind, callback_slot, postcode, email from leads where reference = '${reference}'`,
    ]).toString();
    expect(JSON.parse(json)[0]).toEqual({
        kind: 'callback',
        callback_slot: 'Afternoon (12pm to 5pm)',
        postcode: 'LU1 1AA',
        email: null,
    });
});

test('WhatsApp buttons carry a message about the service and a postcode typed on the page', async ({
    page,
}) => {
    const whatsapp = () =>
        page
            .getByRole('contentinfo')
            .getByRole('link', { name: '07700 900123' });

    await page.goto('/services/house-extensions');
    await expect(whatsapp()).toHaveAttribute(
        'href',
        'https://wa.me/447700900123?text=' +
            encodeURIComponent(
                'Hello, I would like to ask about House Extensions.',
            ),
    );

    await page.goto('/');
    await expect(whatsapp()).toHaveAttribute(
        'href',
        /text=Hello%2C%20I%20would%20like%20to%20ask%20about%20a%20building%20project\.$/,
    );
    const checker = page.getByRole('region', {
        name: 'Check we cover your area',
    });
    await checker.getByLabel('Your postcode').fill('lu1 1aa');
    await checker.getByRole('button', { name: 'Check' }).click();
    await expect(checker.getByRole('status')).toContainText('LU1 1AA');
    await expect(whatsapp()).toHaveAttribute(
        'href',
        /building%20project\.%20My%20postcode%20is%20LU1%201AA\.$/,
    );

    // The postcode belongs to that page only.
    await page
        .getByRole('contentinfo')
        .getByRole('link', { name: 'Contact' })
        .first()
        .click();
    await expect(page).toHaveURL(/\/contact$/);
    await expect(whatsapp()).toHaveAttribute('href', /building%20project\.$/);
});

test('the estimator works out a size from measurements, shows the typical breakdown and emails the estimate', async ({
    page,
}, testInfo) => {
    await page.goto('/estimate?service=house-extensions');

    await page
        .getByRole('button', { name: 'Work it out from measurements' })
        .click();
    const first = page.getByRole('group', { name: 'Area 1' });
    await first.getByLabel('Length (m)').fill('5');
    await first.getByLabel('Width (m)').fill('4');
    const second = page.getByRole('group', { name: 'Area 2' });
    await second.getByLabel('Length (m)').fill('2');
    await second.getByLabel('Width (m)').fill('2.5');
    await expect(page.getByText('Total: 25 m²')).toBeVisible();
    await page.getByRole('button', { name: 'Use this size' }).click();
    await expect(page.getByLabel(/Floor area/)).toHaveValue('25');

    await page.getByRole('button', { name: 'Show my estimate' }).click();
    const result = page.getByRole('main').getByRole('status');
    // Demo rates: 25 m² × £1,800–2,600, standard finish.
    await expect(result).toContainText('£45,000 to £65,000');
    const breakdown = result.getByRole('list', {
        name: 'Where the money typically goes',
    });
    await expect(breakdown.getByRole('listitem')).toHaveCount(4);
    await expect(breakdown).toContainText(
        'Structure and roof: 35% (£15,750 to £22,750)',
    );

    await page.getByRole('button', { name: 'Email me this estimate' }).click();
    await page.getByRole('button', { name: 'Send the estimate' }).click();
    await expect(
        page.getByText('Tick the box so we can send the estimate.'),
    ).toBeVisible();
    await page
        .getByLabel('Your email address')
        .fill(`estimate-${testInfo.project.name}@example.org`);
    await page
        .getByRole('checkbox', {
            name: 'Send this estimate to my email address.',
        })
        .check();
    await page.getByRole('button', { name: 'Send the estimate' }).click();
    await expect(page.getByText(/^Sent\. Check your inbox/)).toBeVisible();

    // The inputs become the starting description in the quote form.
    await result.getByRole('link', { name: 'Get an exact quote' }).click();
    await expect(page).toHaveURL(/\/quote\?/);
    await expect(
        page.getByText('25 m², standard finish').first(),
    ).toBeVisible();
    await page.getByLabel('Postcode of the property').fill('LU1 1AA');
    await page.getByRole('button', { name: 'Continue' }).click();
    await expect(page.getByLabel('Tell us about the project')).toHaveValue(
        'From the cost estimator: 25 m², standard finish.',
    );
});

test('Call and WhatsApp stay one tap away while scrolling: header on desktop, floating on tablets, action bar on phones', async ({
    page,
}, testInfo) => {
    const whatsAppHref =
        'https://wa.me/447700900123?text=' +
        encodeURIComponent(
            'Hello, I would like to ask about House Extensions.',
        );
    const floating = page.getByTestId('floating-contact');
    const actionBar = page.getByRole('navigation', {
        name: 'Contact',
        exact: true,
    });
    const scrollDown = () =>
        page.evaluate(() => window.scrollTo(0, document.body.scrollHeight / 2));

    await page.goto('/services/house-extensions');

    if (testInfo.project.name === 'mobile') {
        await expect(floating).toBeHidden();
        await expect(actionBar).toBeVisible();

        return;
    }

    // Desktop: the sticky header keeps its round buttons in view.
    const header = page.getByRole('banner');
    await scrollDown();
    await expect(
        header.getByRole('link', { name: 'Message us on WhatsApp' }),
    ).toBeInViewport();
    await expect(
        header.getByRole('link', { name: 'Message us on WhatsApp' }),
    ).toHaveAttribute('href', whatsAppHref);
    await expect(
        header.getByRole('link', { name: 'Call us on 01632 960123' }),
    ).toHaveAttribute('href', 'tel:+441632960123');
    await expect(floating).toBeHidden();
    await expect(actionBar).toBeHidden();

    // Tablet: the header scrolls away, then the floating buttons appear.
    await page.setViewportSize({ width: 820, height: 1000 });
    await page.evaluate(() => window.scrollTo(0, 0));
    await expect(floating).toHaveCSS('opacity', '0');
    await scrollDown();
    const whatsapp = floating.getByRole('link', {
        name: 'Message us on WhatsApp',
    });
    const call = floating.getByRole('link', {
        name: 'Call us on 01632 960123',
    });
    await expect(whatsapp).toBeInViewport();
    await expect(call).toBeInViewport();
    await expect(floating).toHaveCSS('opacity', '1');
    await expect(whatsapp).toHaveAttribute('href', whatsAppHref);
    await expect(call).toHaveAttribute('href', 'tel:+441632960123');
    await expect(actionBar).toBeHidden();

    // At least 44 × 44px to tap.
    const box = await whatsapp.boundingBox();
    expect(box?.width).toBeGreaterThanOrEqual(44);
    expect(box?.height).toBeGreaterThanOrEqual(44);
});
