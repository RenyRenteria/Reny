import { execFileSync } from 'node:child_process';
import { writeFileSync } from 'node:fs';
import { pathToFileURL } from 'node:url';
import { test, expect } from '@playwright/test';

// Exercise the exported HTML from disk, offline, exactly as a reviewer would.
// A browser-only runner can use the same file generated in a PHP environment.
test.beforeEach(async ({ page, context }, testInfo) => {
    const file = process.env.RENY_QA_PREVIEW || testInfo.outputPath('tienda.html');
    if (!process.env.RENY_QA_PREVIEW) {
        writeFileSync(file, execFileSync('php', ['tests/browser/fixtures/tienda/preview.php'], { maxBuffer: 4_000_000 }));
    }
    await context.setOffline(true);
    await page.goto(pathToFileURL(file).href);
    await page.evaluate(() => document.fonts.ready);
    await page.keyboard.press('Tab');
    await expect(page.getByRole('link', { name: 'Saltar al contenido' })).toBeFocused();
    await page.keyboard.press('Enter');
    await page.keyboard.press('Tab');
    await expect(page.getByRole('link', { name: 'Ver tienda' })).toBeFocused();
    await page.keyboard.press('Enter');
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('Tienda oficial');
    await expect(page.getByRole('link', { name: /Comprar$/ })).toHaveCount(9);
});

test('preview requires a size and updates the price before the address step', async ({ page }) => {
    await page.getByRole('link', { name: /^Camiseta Marfil vivo US\$40 Comprar$/ }).click();
    await expect(page.getByRole('radio', { checked: true })).toHaveCount(0);
    const next = page.getByRole('button', { name: 'Ingresar mi dirección' });
    await next.click();
    await expect(page.getByRole('alert')).toContainText('Selecciona una talla');
    await expect(page.getByRole('dialog')).toHaveCount(0);
    await expect(page.getByRole('radio').first()).toBeFocused();
    await page.keyboard.press('ArrowRight');
    await expect(page.getByRole('radio', { name: 'M', exact: true })).toBeChecked();
    const guide = page.getByRole('button', { name: 'Guía de tallas' });
    await guide.click();
    await expect(page.getByRole('dialog').locator('tr.current > *')).toHaveText(['M', '99', '76']);
    await page.keyboard.press('Escape');
    await expect(guide).toBeFocused();
    await expect(page.locator('#total')).toHaveText('US$51.92');
    await page.getByRole('button', { name: 'Añadir una unidad' }).click();
    await expect(page.locator('#shipping')).toHaveText('US$17.87');
    await expect(page.locator('#total')).toHaveText('US$97.87');
    await page.getByLabel('Enviar a').selectOption('US');
    await expect(page.locator('#total')).toHaveText('US$97.05');
    await next.click();
    await expect(page.getByRole('dialog')).toContainText('US$97.05');
    await expect(page.getByRole('dialog')).toContainText('Talla M');
    await expect(page.locator('form, input:not([type="radio"]), iframe')).toHaveCount(0);
});

test('preview preserves the catalog on return and shows Dragon Wing with shipping paid separately', async ({ page }) => {
    const cards = page.locator('.card');
    await expect(cards).toHaveCount(9);
    for (const card of await cards.all()) {
        const href = await card.getAttribute('href');
        await card.scrollIntoViewIfNeeded();
        const y = await page.evaluate(() => scrollY);
        await card.click();
        await expect(page.locator('#photo')).toBeVisible();
        expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(page.viewportSize().width);
        if (href !== '#pieza-GORRA-DRAGON-GRIS' && href !== '#pieza-DRAGON-WING') {
            await expect(page.getByRole('radio', { checked: true })).toHaveCount(0);
            await expect(page.getByRole('button', { name: 'Guía de tallas' })).toBeVisible();
        } else if (href === '#pieza-GORRA-DRAGON-GRIS') {
            await expect(page.getByRole('radio', { name: 'M' })).toBeChecked();
        } else {
            await expect(page.getByRole('radio')).toHaveCount(11);
            await expect(page.locator('#total')).toHaveText('US$179.00');
            await expect(page.locator('#shipping')).toHaveText('Se paga aparte');
            await expect(page.locator('#gallery button')).toHaveCount(5);
        }
        await page.getByRole('link', { name: 'Volver a la tienda' }).click();
        await expect(card).toBeFocused();
        await expect.poll(() => page.evaluate(() => scrollY)).toBe(y);
    }
});
