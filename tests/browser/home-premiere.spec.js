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
    await expect(page.locator('[data-product-code]')).toHaveCount(8);
    await page.goto('/newlanding');
    await expect(page.locator('h1')).toHaveText('Más cerca. Más Reny.');
    await expect(page.locator('meta[name="robots"]')).toHaveAttribute('content', 'noindex, nofollow');
});

test('returning home from the app reloads the campaign and its interactions', async ({ page }) => {
    await page.goto('/music');
    await page.locator('.site-header .site-signature').click();
    await expect(page).toHaveURL(/\/$/);
    await expect(page.locator('h1')).toHaveText('Más cerca. Más Reny.');
    await page.locator('[data-merch-enlarge]').first().click();
    await expect(page.locator('#merch-dialog')).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(page.locator('#merch-dialog')).toBeHidden();
    await page.locator('.royal-hero-actions .primary').click();
    await expect(page).toHaveURL(/\/royals$/);
    await page.goBack();
    await expect(page.locator('h1')).toHaveText('Más cerca. Más Reny.');
    await page.locator('[data-dragon-details]').click();
    await expect(page.locator('#dragon-dialog')).toBeVisible();
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(page.viewportSize().width);
});
