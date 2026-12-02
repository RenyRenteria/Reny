import { test, expect } from '@playwright/test';

const products = [
    ['Camiseta Marfil vivo', 'US$40'],
    ['Camiseta Dragón sombra', 'US$40'],
    ['Camiseta Luna roja', 'US$40'],
    ['Hoodie Marfil vivo', 'US$70'],
    ['Hoodie Reliquia', 'US$70'],
    ['Chaqueta Ceniza', 'US$70'],
    ['Gorra Dragón gris', 'US$20'],
];

test('official designs display approved prices and open their own image with focus restored', async ({ page }) => {
    const errors = [];
    const writes = [];
    page.on('pageerror', error => errors.push(error.message));
    page.on('request', request => { if (request.method() !== 'GET') writes.push(request.url()); });
    await page.goto('/newlanding');
    await expect(page.locator('#coleccion article')).toHaveCount(8);
    await expect(page.locator('.merch-count')).toHaveText('08 PIEZAS');
    const dialog = page.getByRole('dialog');
    for (const [name, price] of products) {
        const card = page.getByRole('article', { name, exact: true });
        await card.scrollIntoViewIfNeeded();
        await expect(card.locator('.collection-price')).toHaveText(`${price} USD`);
        await expect(card).toContainText('Próximamente');
        const image = card.locator('img');
        await expect.poll(() => image.evaluate(img => img.complete && img.naturalWidth > 0)).toBe(true);
        const link = card.getByRole('link');
        await link.focus();
        await page.keyboard.press('Enter');
        await expect(dialog).toBeVisible();
        await expect(dialog).toHaveAccessibleName(await image.getAttribute('alt'));
        await expect(dialog.locator('img')).toHaveJSProperty('src', await link.evaluate(a => a.href));
        await expect.poll(() => dialog.locator('img').evaluate(img => img.complete && img.naturalWidth === 1536)).toBe(true);
        await expect(page.getByRole('button', { name: 'Cerrar foto' })).toBeFocused();
        await page.keyboard.press('Escape');
        await expect(dialog).toBeHidden();
        await expect(link).toBeFocused();
    }
    // Switching from a garment back to the square shoe image must restore its own dialog content.
    await page.locator('.dragon-enlarge').click();
    await expect(dialog.locator('img')).toHaveAttribute('alt', 'Dragon Wing Sneaker: Par, vista frontal');
    await page.getByRole('button', { name: 'Cerrar foto' }).click();
    await expect(page.locator('.dragon-enlarge')).toBeFocused();
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(page.viewportSize().width);
    expect(errors).toEqual([]);
    expect(writes).toEqual([]);
});

test('official designs and prices remain available without JavaScript', async ({ browser, baseURL }) => {
    const context = await browser.newContext({ javaScriptEnabled: false });
    const page = await context.newPage();
    try {
        await page.goto(`${baseURL}/newlanding`);
        for (const [name, price] of products) {
            await expect(page.getByRole('article', { name, exact: true })).toContainText(price);
        }
        await page.getByRole('link', { name: 'Ampliar diseño de Gorra Dragón gris' }).click();
        await expect(page).toHaveURL(/gorra-dragon-gris-1536\.webp$/);
    } finally {
        await context.close();
    }
});
