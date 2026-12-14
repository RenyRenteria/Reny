import { test, expect } from '@playwright/test';

test('The collection and Royal Pass lead the page and navigation and merch still work without the concert timer', async ({ page }) => {
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.goto('/');
    const hero = page.locator('main > section').first();
    await expect(hero).toHaveAttribute('id', 'royal-pass');
    await expect(page.locator('h1')).toHaveCount(1);
    await expect(hero.getByRole('heading', { level: 1 })).toContainText('Más Reny.');
    await expect(page.locator('.countdown')).toHaveCount(0);
    await expect(hero.locator('.royal-hero-actions').getByRole('link', { name: 'Royal Pass' })).toHaveAttribute('href', /\/royals$/);
    await expect(hero.getByRole('link', { name: 'Ya soy Royal' })).toHaveAttribute('href', /\/royals$/);
    await expect.poll(() => hero.locator('img.royal-hero-photo').evaluate(img => img.complete && img.naturalWidth > 0)).toBe(true);

    await expect(hero.getByRole('link', { name: 'Ver tienda' })).toHaveAttribute('href', /\/store$/);
    await expect(page.locator('.collection-cta')).toHaveAttribute('href', /\/store$/);
    await expect(page.locator('#collection-banner-title')).toHaveText('Son of the Dragon');
    const image = page.locator('.collection-photo');
    await image.scrollIntoViewIfNeeded();
    await expect(image).toHaveAttribute('alt', /Una chica y un chico/);
    await expect.poll(() => image.evaluate(img => img.complete && img.naturalWidth > 0)).toBe(true);
    const visual = await image.boundingBox();
    const copy = await page.locator('.collection-cta > div').boundingBox();
    if (page.viewportSize().width > 700) {
        expect(copy.x + copy.width).toBeLessThanOrEqual(visual.x + 1);
    } else {
        expect(copy.y + copy.height).toBeLessThanOrEqual(visual.y + 1);
    }
    const piece = page.locator('[data-merch-enlarge]').first();
    await piece.click();
    await expect(page.locator('#merch-dialog')).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(piece).toBeFocused();

    await page.getByRole('link', { name: 'Volver arriba' }).click();
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(page.viewportSize().width);

    const mobile = page.viewportSize().width <= 900;
    const nav = page.locator(mobile ? '.mobile-nav' : '.desktop-nav');
    if (mobile) await nav.locator('summary').click();
    await nav.getByRole('link', { name: 'Royal Pass', exact: true }).click();
    await expect(page).toHaveURL(/\/royals$/);
    await expect(page.getByRole('heading', { name: 'Más cerca de Reny', exact: true })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Videos y novedades', exact: true })).toBeVisible();
    expect(errors).toEqual([]);
});

test('Royal Pass and collection links work without JavaScript', async ({ browser, baseURL }, testInfo) => {
    const context = await browser.newContext({ javaScriptEnabled: false, viewport: testInfo.project.use.viewport });
    const page = await context.newPage();
    try {
        await page.goto(`${baseURL}/`);
        await expect(page.locator('h1')).toBeVisible();
        await page.locator('.collection-cta').click();
        await expect(page).toHaveURL(/\/store$/);
        await page.goBack();
        await page.locator('.royal-hero-actions a[href$="/royals"]').click();
        await expect(page).toHaveURL(/\/royals$/);
        await expect(page.getByRole('heading', { name: 'Más cerca de Reny', exact: true })).toBeVisible();
    } finally {
        await context.close();
    }
});
