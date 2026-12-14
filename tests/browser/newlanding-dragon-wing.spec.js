import { test, expect } from '@playwright/test';

test('Dragon Wing shows five photos and passes the selected size to checkout', async ({ page }) => {
    const errors = [];
    page.on('pageerror', (error) => errors.push(error.message));
    const writes = [];
    page.on('request', (request) => {
        if (request.method() !== 'GET' && !request.url().endsWith('/analytics/events')) writes.push(request.url());
    });
    await page.goto('/newlanding');
    await expect(page.locator('#dragon-dialog')).toBeHidden();
    await page.locator('[data-dragon-details]').click();
    const product = page.locator('.dragon-product');
    await product.scrollIntoViewIfNeeded();
    await expect(product).toContainText('US$179');
    await expect(product).toContainText('US3–US13');
    await expect(page.locator('[data-merch-preview]')).toHaveCount(0);
    const photos = page.locator('[data-dragon-photo]');
    await expect(photos).toHaveCount(5);
    for (const link of await photos.all()) {
        await link.click();
        await expect(link).toHaveAttribute('aria-pressed', 'true');
        await expect(page.locator('.dragon-photo')).toHaveAttribute('alt', `Dragon Wing Sneaker: ${await link.getAttribute('aria-label')}`);
        await expect(page.locator('.dragon-enlarge')).toHaveJSProperty('href', await link.evaluate((imageLink) => imageLink.href));
        await expect.poll(() => page.locator('.dragon-photo').evaluate((image) => image.complete && image.naturalWidth > 0)).toBe(true);
    }
    await expect(page.getByRole('radio')).toHaveCount(11);
    for (const size of ['US3', 'US8', 'US13']) {
        await page.getByText(size, { exact: true }).click();
        await expect(page.getByRole('radio', { name: size, exact: true })).toBeChecked();
        await expect(page.getByRole('status')).toHaveText(`Talla ${size} seleccionada`);
        await expect(product.getByRole('link', { name: 'Comprar' })).toHaveAttribute('href', `${new URL(page.url()).origin}/store/checkout/merch-DRAGON-WING?size=${size}`);
    }
    await expect(product).toContainText('El envío se cotiza y cobra por separado');
    await product.getByRole('link', { name: 'Comprar' }).click();
    await expect(page.getByRole('radio', { name: 'US13' })).toBeChecked();
    await expect(page.locator('[data-estimate-total]')).toHaveText('US$179.00');
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(page.viewportSize().width);
    expect(errors).toEqual([]);
    expect(writes).toEqual([]);
});

test('gallery supports keyboard, enlarged image, Escape, backdrop and focus restoration', async ({ page }) => {
    await page.goto('/newlanding');
    const card = page.locator('[data-dragon-details]');
    await card.focus();
    await page.keyboard.press('Enter');
    await expect(page.getByRole('button', { name: 'Cerrar detalles de Dragon Wing' })).toBeFocused();
    const thumbnail = page.getByRole('button', { name: 'Lateral derecho', exact: true });
    await thumbnail.focus();
    await page.keyboard.press('Space');
    await expect(thumbnail).toHaveAttribute('aria-pressed', 'true');
    const enlarge = page.getByRole('link', { name: 'Ampliar foto del Dragon Wing Sneaker' });
    const dialog = page.locator('#merch-dialog');
    await enlarge.focus();
    await page.keyboard.press('Enter');
    await expect(dialog).toBeVisible();
    await expect(dialog.locator('img')).toHaveAttribute('alt', 'Dragon Wing Sneaker: Lateral derecho');
    await expect(page.getByRole('button', { name: 'Cerrar foto' })).toBeFocused();
    await page.keyboard.press('Escape');
    await expect(dialog).toBeHidden();
    await expect(enlarge).toBeFocused();
    await enlarge.click();
    await page.getByRole('button', { name: 'Cerrar foto' }).click();
    await expect(dialog).toBeHidden();
    await expect(enlarge).toBeFocused();
    await enlarge.click();
    await page.mouse.click(2, 2);
    await expect(dialog).toBeHidden();
    await expect(enlarge).toBeFocused();
    await expect(page.locator('#dragon-dialog')).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(page.locator('#dragon-dialog')).toBeHidden();
    await expect(card).toBeFocused();
    await card.click();
    await page.getByRole('button', { name: 'Cerrar detalles de Dragon Wing' }).click();
    await expect(card).toBeFocused();
    await card.click();
    await page.mouse.click(2, 2);
    await expect(page.locator('#dragon-dialog')).toBeHidden();
    await expect(card).toBeFocused();
});

test('without JavaScript the shoe card keeps its price and opens the approved catalog artwork', async ({ browser, baseURL }) => {
    const context = await browser.newContext({ javaScriptEnabled: false });
    const page = await context.newPage();
    try {
        await page.goto(`${baseURL}/newlanding`);
        await expect(page.locator('[data-product-code="DRAGON-WING"]')).toContainText('US$179');
        await expect(page.locator('[data-product-code="DRAGON-WING"]')).toContainText('Comprar');
        await page.locator('[data-dragon-details]').click();
        await expect(page).toHaveURL(/catalog-1536\.webp$/);
    } finally {
        await context.close();
    }
});
