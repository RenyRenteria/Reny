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
    await expect(page.locator('#coleccion [data-merch-sizes]')).toHaveCount(7);
    await expect(page.locator('[data-product-code="V3-J09"] [data-merch-product-note]')).toHaveText('Forro interior naranja');
    const dialog = page.locator('#merch-dialog');
    for (const [name, price] of products) {
        const card = page.getByRole('article', { name, exact: true });
        await card.scrollIntoViewIfNeeded();
        await expect(card.locator('.collection-price')).toHaveText(`${price} USD`);
        await expect(card).not.toContainText('Próximamente');
        await expect(card.getByRole('link', { name: 'Comprar ' + name })).toHaveAttribute('href', /\/store\/checkout\/merch-/);
        const image = card.locator('img');
        await expect.poll(() => image.evaluate(img => img.complete && img.naturalWidth > 0)).toBe(true);
        const link = card.getByRole('link', { name: 'Ampliar diseño de ' + name });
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
    await page.locator('[data-dragon-details]').click();
    await page.locator('.dragon-enlarge').click();
    await expect(dialog.locator('img')).toHaveAttribute('alt', 'Dragon Wing Sneaker: Par, vista frontal');
    await page.getByRole('button', { name: 'Cerrar foto' }).click();
    await expect(page.locator('.dragon-enlarge')).toBeFocused();
    await page.keyboard.press('Escape');
    await expect(page.locator('[data-dragon-details]')).toBeFocused();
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
        await expect(page.locator('[data-product-code="GORRA-DRAGON-GRIS"] [data-merch-sizes]')).toHaveText('Talla: M');
        await page.getByRole('link', { name: 'Ampliar diseño de Gorra Dragón gris' }).click();
        await expect(page).toHaveURL(/gorra-dragon-gris-1536\.webp$/);
    } finally {
        await context.close();
    }
});


test('all eight pieces share the original grid with shoe details closed initially', async ({ page }) => {
    await page.goto('/newlanding');
    const grid = page.getByRole('list', { name: 'Ocho piezas de la colección' });
    await expect(grid.locator(':scope > li')).toHaveCount(8);
    await expect(page.locator('#dragon-dialog')).toBeHidden();
    await expect(page.locator('.dragon-product')).toBeHidden();
    await expect(page.locator('#coleccion')).not.toContainText('Talla US');
    const boxes = await grid.locator('.merch-media').evaluateAll(elements => elements.map(element => {
        const { width, height, x, y } = element.getBoundingClientRect();
        return { width, height, x, y };
    }));
    const columns = page.viewportSize().width <= 700 ? 2 : 3;
    expect(boxes.filter(box => box.y === boxes[0].y)).toHaveLength(columns);
    for (const box of boxes) {
        expect(Math.abs(box.width - boxes[0].width)).toBeLessThan(1);
        expect(Math.abs(box.height - box.width)).toBeLessThan(1);
    }
    // The eighth card must occupy a normal cell, including on two-column phones.
    expect(boxes[7].x).toBeGreaterThan(boxes[6].x);
    await expect(page.getByRole('link', { name: 'Ver toda la tienda' })).toHaveAttribute('href', /\/store$/);
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(page.viewportSize().width);
});
