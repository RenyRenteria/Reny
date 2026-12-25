import { test, expect } from '@playwright/test';

test('homepage keeps its canonical, assets and page view analytics', async ({ page }) => {
    const analytics = [];
    await page.route('**/analytics/events', async route => {
        analytics.push(route.request().postDataJSON());
        await route.fulfill({ status: 202, contentType: 'application/json', body: '{}' });
    });
    const response = await page.goto('/?utm_source=homepage-test');
    expect(response.status()).toBe(200);
    expect(response.headers()['x-robots-tag']).toBeUndefined();
    await expect(page).toHaveTitle('Reny Renteria');
    await expect(page.locator('meta[name="robots"]')).toHaveCount(0);
    await expect(page.locator('link[rel="canonical"]')).toHaveAttribute('href', /^http:\/\/127\.0\.0\.1:8000\/?$/);
    await expect.poll(() => analytics.some(event => event.name === 'page_view' && event.payload.screen === 'home')).toBe(true);
    await expect(page.locator('[data-product-code]')).toHaveCount(9);
    await page.goto('/newlanding');
    await expect(page.locator('h1')).toHaveText('Son of the Dragon');
    await expect(page.locator('meta[name="robots"]')).toHaveAttribute('content', 'noindex, nofollow');
});

test('the featured album keeps its cover square and all three streaming links accessible', async ({ page }) => {
    await page.goto('/');
    const album = page.getByRole('region', { name: 'Take a bite' });
    const cover = album.getByRole('img', { name: 'Portada de Take a bite de Reny Renteria' });
    await cover.scrollIntoViewIfNeeded();
    await expect.poll(() => cover.evaluate(img => img.complete && img.naturalWidth > 0)).toBe(true);
    const { width, height } = await cover.boundingBox();
    expect(Math.abs(width - height)).toBeLessThan(1);

    await page.getByRole('link', { name: 'Ver toda la tienda' }).focus();
    for (const name of ['Spotify', 'Apple Music', 'YouTube']) {
        const link = album.getByRole('link', { name, exact: true });
        await page.keyboard.press('Tab');
        await expect(link).toBeFocused();
        await expect(link).toHaveAttribute('target', '_blank');
        await expect(link).toHaveAttribute('rel', /noopener/);
        expect((await link.boundingBox()).height).toBeGreaterThanOrEqual(48);
    }
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(page.viewportSize().width);
});

test('returning home from the app reloads the campaign and its interactions', async ({ page }) => {
    await page.goto('/music');
    await page.locator('.site-header .site-signature').click();
    await expect(page).toHaveURL(/\/$/);
    await expect(page.locator('h1')).toHaveText('Son of the Dragon');
    await page.locator('[data-merch-enlarge]').first().click();
    await expect(page.locator('#merch-dialog')).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(page.locator('#merch-dialog')).toBeHidden();
    if (page.viewportSize().width <= 900) await page.locator('.mobile-nav summary').click();
    await page.getByRole('link', { name: 'Royal Pass', exact: true }).click();
    await expect(page).toHaveURL(/\/royals$/);
    await page.goBack();
    await expect(page.locator('h1')).toHaveText('Son of the Dragon');
    await page.locator('[data-dragon-details]').click();
    await expect(page.locator('#dragon-dialog')).toBeVisible();
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(page.viewportSize().width);
});
