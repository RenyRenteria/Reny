import { test, expect } from '@playwright/test';

test('one merch campaign leads into the catalog and Royal Pass stays in the menu', async ({ page }) => {
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.goto('/');
    const hero = page.locator('main > section').first();
    await expect(page.locator('h1')).toHaveCount(1);
    await expect(hero.getByRole('heading', { level: 1 })).toHaveText('Son of the Dragon');
    await expect(hero).not.toContainText(/Royal Pass|\d+ piezas|desde US\$20/i);
    await expect(page.locator('.countdown, #coleccion-banner')).toHaveCount(0);
    const image = hero.getByRole('img', { name: /Reny Rentería con la camiseta/ });
    await expect.poll(() => image.evaluate(img => img.complete && img.naturalWidth > 0)).toBe(true);
    await expect(hero.locator('[data-piece-dialog]')).toHaveCount(2);
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(page.viewportSize().width);

    await hero.getByRole('link', { name: 'Ver colección' }).click();
    await expect(page.locator('#coleccion')).toBeFocused();
    await expect(page.locator('#coleccion h2')).toBeInViewport();
    const piece = page.locator('[data-merch-enlarge]').first();
    await piece.click();
    await expect(page.locator('#merch-dialog')).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(piece).toBeFocused();

    await page.getByRole('link', { name: 'Volver arriba' }).click();
    const mobile = page.viewportSize().width <= 900;
    const nav = page.locator(mobile ? '.mobile-nav' : '.desktop-nav');
    if (mobile) await nav.locator('summary').click();
    await nav.getByRole('link', { name: 'Royal Pass', exact: true }).click();
    await expect(page).toHaveURL(/\/royals$/);
    await expect(page.getByRole('heading', { name: 'Más cerca de Reny', exact: true })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Videos y novedades', exact: true })).toBeVisible();
    expect(errors).toEqual([]);
});

test('both markers open the matching garment, sizes and checkout and return focus', async ({ page }) => {
    await page.goto('/');
    for (const [code, name, price] of [['V3-H07', 'Marfil vivo', 'US$70'], ['V3-T02', 'Dragón sombra', 'US$40']]) {
        const pin = page.locator(`[href="#piece-${code}"]`);
        await pin.focus();
        await page.keyboard.press('Enter');
        const dialog = page.getByRole('dialog', { name });
        await expect(dialog.getByRole('button', { name: 'Cerrar detalles' })).toBeFocused();
        await expect(dialog.locator('strong')).toHaveText(price);
        const card = page.locator(`[data-product-code="${code}"]`);
        await expect(dialog.locator('img')).toHaveAttribute('src', await card.locator('img').getAttribute('src'));
        await expect(dialog.locator('[data-merch-sizes]')).toHaveText(await card.locator('[data-merch-sizes]').textContent());
        await expect(dialog.getByRole('link', { name: 'Comprar en la tienda' })).toHaveAttribute('href', new RegExp('/store/checkout/merch-' + code + '$'));
        await page.keyboard.press('Escape');
        await expect(dialog).toBeHidden();
        await expect(pin).toBeFocused();
    }
    await page.locator('[href="#piece-V3-H07"]').click();
    await page.getByRole('link', { name: 'Comprar en la tienda' }).click();
    await expect(page).toHaveURL(/\/store\/checkout\/merch-V3-H07$/);
    await expect(page.getByRole('radio', { name: 'XS', exact: true })).toBeAttached();
});

test('markers, collection and Royal Pass links work without JavaScript', async ({ browser, baseURL }, testInfo) => {
    const context = await browser.newContext({ javaScriptEnabled: false, viewport: testInfo.project.use.viewport });
    const page = await context.newPage();
    try {
        await page.goto(`${baseURL}/`);
        await page.getByRole('link', { name: 'Ver colección' }).click();
        await expect(page).toHaveURL(/#coleccion$/);
        await page.locator('[href="#piece-V3-T02"]').click();
        await expect(page.locator('#piece-V3-T02')).toBeFocused();
        await page.locator('#piece-V3-T02').click();
        await expect(page).toHaveURL(/\/store\/checkout\/merch-V3-T02$/);
        await page.goBack();
        if (page.viewportSize().width <= 900) await page.locator('.mobile-nav summary').click();
        await page.getByRole('link', { name: 'Royal Pass', exact: true }).click();
        await expect(page).toHaveURL(/\/royals$/);
    } finally {
        await context.close();
    }
});
