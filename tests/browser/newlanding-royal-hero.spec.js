import { test, expect } from '@playwright/test';

test('Royal Pass leads the page and navigation and merch still work without the concert timer', async ({ page }) => {
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.goto('/newlanding');
    const hero = page.locator('main > section').first();
    await expect(hero).toHaveAttribute('id', 'royal-pass');
    await expect(page.locator('h1')).toHaveCount(1);
    await expect(hero.getByRole('heading', { level: 1 })).toContainText('Más Reny.');
    await expect(page.locator('.countdown')).toHaveCount(0);
    await expect(hero.getByRole('link', { name: 'Descubrir Royal Pass' })).toHaveAttribute('href', /\/royals$/);
    await expect(hero.getByRole('link', { name: 'Ya soy Royal' })).toHaveAttribute('href', /\/royals$/);
    await expect.poll(() => hero.locator('img.royal-hero-photo').evaluate(img => img.complete && img.naturalWidth > 0)).toBe(true);

    await page.locator('.collection-cta').click();
    await expect(page).toHaveURL(/#coleccion$/);
    await expect(page.locator('#collection-banner-title')).toHaveText('Tu estilo.Tu era.');
    const image = page.locator('.collection-photo');
    await image.scrollIntoViewIfNeeded();
    await expect(image).toHaveAttribute('alt', /Una chica y un chico/);
    await expect.poll(() => image.evaluate(img => img.complete && img.naturalWidth > 0)).toBe(true);
    const visual = await page.locator('.collection-visual').boundingBox();
    const copy = await page.locator('.collection-copy').boundingBox();
    if (page.viewportSize().width > 700) {
        expect(visual.x + visual.width).toBeLessThanOrEqual(copy.x + 1);
    } else {
        expect(visual.y + visual.height).toBeLessThanOrEqual(copy.y + 1);
    }
    const piece = page.locator('[data-merch-enlarge]').first();
    await piece.click();
    await expect(page.locator('#merch-dialog')).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(piece).toBeFocused();

    await page.getByRole('link', { name: 'Volver arriba' }).click();
    if (page.viewportSize().width <= 900) {
        await page.locator('.mobile-nav summary').click();
        await page.locator('.mobile-nav').getByRole('link', { name: 'Royal Pass' }).click();
        await expect(page.locator('.mobile-nav')).not.toHaveAttribute('open');
        await expect(hero).toBeFocused();
    } else {
        await page.locator('.desktop-nav').getByRole('link', { name: 'Royal Pass' }).click();
    }
    await expect(page).toHaveURL(/#royal-pass$/);
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(page.viewportSize().width);
    expect(errors).toEqual([]);

    await hero.getByRole('link', { name: 'Descubrir Royal Pass' }).click();
    await expect(page).toHaveURL(/\/royals$/);
    await expect(page.getByRole('heading', { name: 'Más cerca de Reny', exact: true })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Videos y novedades', exact: true })).toBeVisible();
});

test('Royal Pass and collection links work without JavaScript', async ({ browser, baseURL }, testInfo) => {
    const context = await browser.newContext({ javaScriptEnabled: false, viewport: testInfo.project.use.viewport });
    const page = await context.newPage();
    try {
        await page.goto(`${baseURL}/newlanding`);
        await expect(page.locator('h1')).toBeVisible();
        await page.locator('.collection-cta').click();
        await expect(page).toHaveURL(/#coleccion$/);
        await page.locator('.royal-hero-actions .primary').click();
        await expect(page).toHaveURL(/\/royals$/);
        await expect(page.getByRole('heading', { name: 'Más cerca de Reny', exact: true })).toBeVisible();
    } finally {
        await context.close();
    }
});
