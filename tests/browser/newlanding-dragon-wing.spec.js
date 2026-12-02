import { test, expect } from '@playwright/test';

test('Dragon Wing shows five photos and selectable sizes without opening sales', async ({ page }) => {
    const errors = [];
    page.on('pageerror', (error) => errors.push(error.message));
    const writes = [];
    page.on('request', (request) => {
        if (request.method() !== 'GET') writes.push(request.url());
    });
    await page.goto('/newlanding');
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
        await expect(page.getByRole('button', { name: 'Próximamente' })).toBeDisabled();
    }
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(page.viewportSize().width);
    expect(errors).toEqual([]);
    expect(writes).toEqual([]);
});

test('gallery supports keyboard, enlarged image, Escape, backdrop and focus restoration', async ({ page }) => {
    await page.goto('/newlanding');
    const thumbnail = page.getByRole('button', { name: 'Lateral derecho', exact: true });
    await thumbnail.focus();
    await page.keyboard.press('Space');
    await expect(thumbnail).toHaveAttribute('aria-pressed', 'true');
    const enlarge = page.getByRole('link', { name: 'Ampliar foto del Dragon Wing Sneaker' });
    const dialog = page.getByRole('dialog');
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
});

test('without JavaScript the photos still open and the product details remain readable', async ({ browser, baseURL }) => {
    const context = await browser.newContext({ javaScriptEnabled: false });
    const page = await context.newPage();
    try {
        await page.goto(`${baseURL}/newlanding`);
        await expect(page.locator('.dragon-product')).toContainText('US$179');
        await expect(page.getByRole('button', { name: 'Próximamente' })).toBeDisabled();
        await page.getByRole('link', { name: 'Lateral izquierdo', exact: true }).click();
        await expect(page).toHaveURL(/left-side-1200\.webp$/);
    } finally {
        await context.close();
    }
});
