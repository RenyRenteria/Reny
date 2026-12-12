import { test, expect } from '@playwright/test';

test('shop and merch show the approved eight-piece grid with an accessible gallery', async ({ page }) => {
    for (const path of ['/store', '/merch']) {
        await page.goto(path);
        const collection = page.locator('.store-collection');
        await expect(collection.locator('[data-official-product]')).toHaveCount(8);
        await expect(page.locator('[data-buy="merch"]')).toHaveCount(0);
        await expect(collection.locator('[data-official-product="DRAGON-WING"]')).toContainText('US$179');
        await expect(collection.locator('[data-merch-sizes]')).toHaveCount(7);
        await expect(collection.locator('[data-official-product="V3-T07"] [data-merch-sizes]')).toHaveText('Tallas: S · M · L · XL · 2XL · 3XL · 4XL · 5XL');
        await expect(collection.locator('[data-official-product="H07"] [data-merch-sizes]')).toHaveText('Tallas: XS · S · M · L · XL · 2XL · 3XL · 4XL · 5XL · 6XL');
        await expect(collection.locator('[data-official-product="V3-J09"] [data-merch-product-note]')).toHaveText('Forro interior naranja');
        await expect(collection.locator('[data-official-product="GORRA-DRAGON-GRIS"] [data-merch-sizes]')).toHaveText('Talla: M');
        const images = collection.locator('img');
        for (const image of await images.all()) {
            await image.scrollIntoViewIfNeeded();
            await expect(image).toHaveJSProperty('complete', true);
            expect(await image.evaluate(el => el.naturalWidth)).toBeGreaterThan(0);
        }
        const columns = await collection.locator('.store-collection-grid').evaluate(el => getComputedStyle(el).gridTemplateColumns.split(' ').length);
        expect(columns).toBe(page.viewportSize().width <= 700 ? 2 : 3);
        expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);

        const trigger = collection.locator('[data-store-merch-image]').last();
        await trigger.focus();
        await page.keyboard.press('Enter');
        const dialog = page.locator('.store-merch-dialog');
        await expect(dialog).toBeVisible();
        await expect(dialog.locator('h2')).toHaveText('Dragon Wing Sneaker');
        await expect(dialog.locator('img')).toHaveAttribute('src', /catalog-1536.webp$/);
        await page.keyboard.press('Escape');
        await expect(dialog).not.toBeVisible();
        await expect(trigger).toBeFocused();
        await trigger.click();
        await dialog.getByRole('button', { name: 'Cerrar foto' }).click();
        await expect(dialog).not.toBeVisible();
        await expect(trigger).toBeFocused();
    }
});

test('merch image links work without JavaScript', async ({ browser, baseURL }) => {
    const context = await browser.newContext({ javaScriptEnabled: false });
    const page = await context.newPage();
    await page.goto(`${baseURL}/store`);
    await expect(page.locator('[data-official-product="GORRA-DRAGON-GRIS"] [data-merch-sizes]')).toHaveText('Talla: M');
    await page.locator('[data-official-product="DRAGON-WING"] [data-store-merch-image]').click();
    await expect(page).toHaveURL(/dragon-wing\/catalog-1536.webp$/);
    await context.close();
});

test('the seven rated designs open manual PayPal checkout and Wing links to contact', async ({ page }) => {
    for (const path of ['/', '/newlanding', '/store', '/merch']) {
        await page.goto(path);
        const collection = page.locator('#coleccion');
        await expect(collection).not.toContainText('Próximamente');
        await expect(collection.getByRole('link', { name: /^Comprar / })).toHaveCount(7);
        await expect(collection.getByRole('link', { name: 'Consultar Dragon Wing Sneaker' })).toHaveAttribute('href', /\/contacto$/);
        await collection.getByRole('link', { name: 'Comprar Camiseta Marfil vivo' }).click();
        await expect(page).toHaveURL(/\/store\/checkout\/merch-V3-T07$/);
        await expect(page.locator('[data-shipping-form]')).toBeVisible();
        await page.locator('select[name="country"]').selectOption('PA');
        await expect(page.locator('[data-standard-rates]')).toContainText('$11.92');
    }
});
