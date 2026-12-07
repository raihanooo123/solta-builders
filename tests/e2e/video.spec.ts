import { expect, test } from '@playwright/test';

test('a video loads only its poster until play is pressed, then plays privately with the keyboard', async ({
    page,
}) => {
    const youtube: string[] = [];
    await page.route('**/*youtube*/**', (route) => {
        youtube.push(route.request().url());

        return route.fulfill({
            contentType: 'text/html',
            body: '<html></html>',
        });
    });

    await page.goto('/services/house-extensions');
    const play = page.getByRole('button', {
        name: 'Play video: Test extension video',
    });
    await play.scrollIntoViewIfNeeded();
    await expect(play).toBeVisible();
    await expect(page.locator('iframe')).toHaveCount(0);
    await expect(page.getByText(/Plays from YouTube/)).toBeVisible();
    expect(youtube).toEqual([]);

    await play.focus();
    await page.keyboard.press('Enter');

    const player = page.locator('iframe[title="Test extension video"]');
    await expect(player).toBeFocused();
    await expect(player).toHaveAttribute(
        'src',
        'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay=1&rel=0',
    );
    expect(youtube[0]).toContain('youtube-nocookie.com');

    await page.getByText('Show transcript').click();
    await expect(page.getByText('Test transcript text.')).toBeVisible();
});
