import { test, expect } from '@playwright/test';

test('shop and merch show all pieces and preserve focus and the player on return', async ({ page }) => {
    for (const path of ['/store', '/merch']) {
        await page.goto(path);
        const collection = page.locator('.store-collection');
        const cards = collection.locator('.collection-card');
        await expect(cards).toHaveCount(9);
        await expect(collection.getByRole('link', { name: /^Comprar / })).toHaveCount(9);
        await expect(page.locator('[data-buy="merch"]')).toHaveCount(0);
        await expect(cards.last()).toContainText('US$179');
        await expect(collection.locator('[data-merch-sizes]')).toHaveCount(8);
        await expect(collection.locator('[data-merch-product-note]')).toHaveText('Forro interior naranja');
        const width = page.viewportSize().width;
        const columns = await collection.locator('.store-collection-grid').evaluate(el => getComputedStyle(el).gridTemplateColumns.split(' ').length);
        expect(columns).toBe(width <= 700 ? 2 : width <= 960 ? 3 : 4);
        await page.evaluate(() => { document.querySelector('[data-global-music-player]').dataset.test = 'playing'; });
        for (const [index, card] of (await cards.all()).entries()) {
            const id = await card.getAttribute('id');
            await card.focus();
            await expect.poll(() => card.locator('img').evaluate(img => img.complete && img.naturalWidth > 0)).toBe(true);
            const y = await page.evaluate(() => scrollY);
            await page.keyboard.press('Enter');
            await expect(page.locator('.piece-photo')).toBeVisible();
            expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
            if (id !== 'piece-GORRA-DRAGON-GRIS' && id !== 'piece-DRAGON-WING') {
                await expect(page.getByRole('radio', { checked: true })).toHaveCount(0);
                await expect(page.getByRole('button', { name: 'Guía de tallas' })).toBeVisible();
            } else if (id === 'piece-GORRA-DRAGON-GRIS') {
                await expect(page.getByRole('radio', { name: 'M' })).toBeChecked();
                await expect(page.locator('.piece-guide')).toHaveCount(0);
            } else {
                await expect(page.getByRole('radio')).toHaveCount(11);
                await expect(page.getByRole('radio', { checked: true })).toHaveCount(0);
                await expect(page.locator('[data-estimate-shipping]')).toHaveText('Se paga aparte');
                await expect(page.locator('[data-estimate-total]')).toHaveText('US$179.00');
                const thumbnails = page.locator('[data-piece-photo]');
                await expect(thumbnails).toHaveCount(5);
                for (const thumbnail of await thumbnails.all()) {
                    await thumbnail.focus();
                    await page.keyboard.press('Space');
                    await expect(thumbnail).toHaveAttribute('aria-pressed', 'true');
                    await expect(page.locator('.piece-photo')).toHaveAttribute('href', await thumbnail.getAttribute('data-piece-photo'));
                    await expect.poll(() => page.locator('.piece-photo img').evaluate(img => img.complete && img.naturalWidth > 0 && img.currentSrc === img.parentElement.href)).toBe(true);
                }
                await page.locator('.piece-photo').click();
                await expect(page.getByRole('dialog').locator('img')).toHaveAttribute('src', /pair-alternate-1200.webp$/);
                await page.keyboard.press('Escape');
                await expect(page.locator('.piece-photo')).toBeFocused();
            }
            await expect(page.locator('[data-global-music-player]')).toHaveAttribute('data-test', 'playing');
            if (index === 0) await page.goBack();
            else await page.getByRole('link', { name: 'Volver a la tienda' }).click();
            await expect(card).toBeFocused();
            await expect.poll(() => page.evaluate(() => scrollY)).toBe(y);
        }
        expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
    }
});

test('merch details, checkout and image links work without JavaScript', async ({ browser, baseURL }) => {
    const context = await browser.newContext({ javaScriptEnabled: false });
    const page = await context.newPage();
    await page.goto(baseURL + '/store');
    await page.getByRole('link', { name: 'Comprar Dragon Wing Sneaker' }).click();
    await expect(page).toHaveURL(/\/store\/checkout\/merch-DRAGON-WING$/);
    const notice = page.locator('noscript');
    await expect(notice).toBeVisible();
    await expect(notice).toContainText('Activa JavaScript', { useInnerText: true });
    await page.locator('[data-store-merch-image]').click();
    await expect(page).toHaveURL(/dragon-wing\/catalog-1536.webp$/);
    await context.close();
});

test('the real landing, shop and merch link to the same manual checkout', async ({ page }) => {
    for (const path of ['/', '/newlanding', '/store', '/merch']) {
        await page.goto(path);
        const collection = page.locator('#coleccion');
        await expect(collection).not.toContainText('Próximamente');
        await expect(collection.getByRole('link', { name: /^Comprar / })).toHaveCount(9);
        await expect(collection.getByRole('link', { name: 'Comprar Dragon Wing Sneaker' })).toHaveAttribute('href', /\/store\/checkout\/merch-DRAGON-WING$/);
        await expect(collection.locator('[data-official-product="HOODIE-DRAGON-SOMBRA"] img')).toHaveAttribute('src', /hoodie-dragon-sombra-768\.webp$/);
        await expect(collection.getByRole('link', { name: 'Comprar Sudadera Dragón sombra' })).toHaveAttribute('href', /\/store\/checkout\/merch-HOODIE-DRAGON-SOMBRA$/);
        await expect(collection.getByRole('link', { name: 'Comprar Camiseta Dragón sombra' })).toHaveAttribute('href', /\/store\/checkout\/merch-V3-T02$/);
        await collection.getByRole('link', { name: 'Comprar Camiseta Marfil vivo' }).click();
        await expect(page).toHaveURL(/\/store\/checkout\/merch-V3-T07$/);
        await expect(page.locator('#address')).toBeHidden();
        await expect(page.locator('[data-estimate-shipping]')).toHaveText('US$11.92');
        await expect(page.locator('[data-estimate-total]')).toHaveText('US$51.92');
    }
});

test('size, measurements, limits and estimates precede personal information', async ({ page }) => {
    await page.goto('/');
    await page.getByRole('link', { name: 'Ver toda la tienda', exact: true }).click();
    await page.getByRole('link', { name: 'Comprar Camiseta Marfil vivo' }).click();
    const next = page.getByRole('button', { name: 'Ingresar mi dirección' });
    await next.click();
    await expect(page.getByRole('alert')).toContainText('Selecciona una talla');
    await expect(page.getByRole('radio').first()).toBeFocused();
    await page.keyboard.press('ArrowRight');
    await expect(page.getByRole('radio', { name: 'M', exact: true })).toBeChecked();
    const guide = page.getByRole('button', { name: 'Guía de tallas' });
    await guide.click();
    await expect(page.getByRole('dialog').locator('tr[aria-current=true] > *')).toHaveText(['M', '99', '76']);
    await page.keyboard.press('Escape');
    await expect(guide).toBeFocused();
    const add = page.getByRole('button', { name: 'Añadir una unidad' });
    await expect(page.getByRole('button', { name: 'Quitar una unidad' })).toBeDisabled();
    await add.click();
    await expect(page.locator('[data-estimate-subtotal]')).toHaveText('US$80.00');
    await expect(page.locator('[data-estimate-shipping]')).toHaveText('US$17.87');
    await expect(page.locator('[data-estimate-total]')).toHaveText('US$97.87');
    await page.getByLabel('Enviar a').selectOption('US');
    await expect(page.locator('[data-estimate-total]')).toHaveText('US$97.05');
    for (let n = 2; n < 10; n++) await add.click();
    await expect(add).toBeDisabled();
    await expect(page.locator('#address')).toBeHidden();
    await next.click();
    await expect(page.getByLabel('Nombre', { exact: true })).toBeFocused();
});
