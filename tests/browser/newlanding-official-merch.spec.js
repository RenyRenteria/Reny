import { test, expect } from '@playwright/test';

const products = [
    ['Camiseta Marfil vivo', 'US$40'],
    ['Camiseta Dragón sombra', 'US$40'],
    ['Camiseta Luna roja', 'US$40'],
    ['Sudadera Marfil vivo', 'US$70'],
    ['Sudadera Dragón sombra', 'US$70'],
    ['Sudadera Reliquia', 'US$70'],
    ['Chaqueta Ceniza', 'US$70'],
    ['Gorra Dragón gris', 'US$20'],
];

test('official designs display approved prices and open their own image with focus restored', async ({ page }) => {
    const errors = [];
    const writes = [];
    page.on('pageerror', error => errors.push(error.message));
    page.on('request', request => { if (request.method() !== 'GET') writes.push(request.url()); });
    await page.goto('/newlanding');
    await expect(page.locator('#coleccion article')).toHaveCount(products.length + 1);
    await expect(page.locator('#coleccion .piece-line span')).toHaveText('9 piezas');
    await expect(page.locator('#coleccion [data-merch-sizes]')).toHaveCount(products.length);
    await expect(page.locator('[data-product-code="V3-J09"] [data-merch-product-note]')).toHaveText('Forro interior naranja');
    const dialog = page.locator('#merch-dialog');
    for (const [name, price] of products) {
        const card = page.getByRole('article', { name, exact: true });
        await card.scrollIntoViewIfNeeded();
        await expect(card.locator('strong')).toHaveText(price);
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


test('home and store share the same responsive cards and checkout links', async ({ page }) => {
    await page.goto('/');
    const grid = page.getByRole('list', { name: 'Colección oficial de Reny' });
    await expect(grid.locator(':scope > li')).toHaveCount(products.length + 1);
    await expect(page.locator('#dragon-dialog')).toBeHidden();
    await expect(page.locator('.dragon-product')).toBeHidden();
    await expect(page.locator('#coleccion')).not.toContainText('Talla US');
    const cards = () => grid.evaluate(async list => {
        await document.fonts.ready;
        return [...list.querySelectorAll('article')].map(card => {
            const link = card.querySelector('.collection-card');
            const dimensions = ['img', '.collection-card > span', 'h3', 'strong', '.piece-button'].map(selector => {
                const node = card.querySelector(selector);
                const rect = node.getBoundingClientRect();
                const style = getComputedStyle(node);
                return [rect.x, rect.y - list.getBoundingClientRect().y, rect.width, rect.height,
                    style.fontSize, style.color, style.backgroundColor, style.borderRadius];
            });
            return { dimensions, src: card.querySelector('img').src, name: link.getAttribute('aria-label'),
                price: link.querySelector('strong').innerText, href: link.href };
        });
    });
    const home = await cards();
    const width = page.viewportSize().width;
    expect(home.filter(({ dimensions }) => dimensions[0][1] === 0)).toHaveLength(width <= 700 ? 2 : width <= 960 ? 3 : 4);
    expect(home[7].dimensions[0][0]).toBeGreaterThan(home[6].dimensions[0][0]);
    await expect(page.getByRole('link', { name: 'Ver toda la tienda' })).toHaveAttribute('href', /\/store$/);
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(width);
    await page.goto('/store');
    expect(await cards()).toEqual(home);
});
