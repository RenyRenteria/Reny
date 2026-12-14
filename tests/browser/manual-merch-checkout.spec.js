import { test, expect } from '@playwright/test';

const address = {
    firstName: 'QA', lastName: 'Local', email: 'qa@example.test', phone: '+50760000000',
    province: 'Panamá', city: 'Panamá', address1: 'Calle de prueba', zip: '0801',
};

test('only the current server quote can reach simulated PayPal after rapid edits', async ({ page }) => {
    const payments = [];
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.route('https://www.paypal.com/**', route => route.abort());
    await page.addInitScript(() => {
        window.renders = [];
        window.paypal = {
            Buttons(options) {
                window.renders.push(options);
                return {
                    render(element) {
                        const button = document.createElement('button');
                        button.textContent = 'Simular PayPal';
                        button.onclick = async () => {
                            const orderID = await options.createOrder();
                            await options.onApprove({ orderID });
                        };
                        element.append(button);
                    },
                };
            },
        };
    });
    await page.route('**/checkout/paypal**', async route => {
        payments.push(route.request().postDataJSON());
        await route.fulfill({ json: { paypal_order_id: 'SIMULATED', account_url: '/account' } });
    });

    // Delay only the US response, after Laravel has already created that quote.
    let release;
    const delayed = new Promise(resolve => { release = resolve; });
    const quotes = [];
    await page.route('**/checkout/merch/V3-T07/quote', async route => {
        const reply = await route.fetch();
        expect(reply.status()).toBe(200);
        quotes.push(await reply.json());
        if (route.request().postDataJSON().address.country === 'US') await delayed;
        await route.fulfill({ response: reply });
    });
    await page.goto('/store/checkout/merch-V3-T07');
    await page.getByRole('radio', { name: 'M', exact: true }).check();
    await page.getByRole('button', { name: 'Ingresar mi dirección' }).click();
    for (const [key, value] of Object.entries(address)) await page.locator('[name="' + key + '"]').fill(value);
    await page.locator('[name="shipping_acknowledged"]').check();
    const confirm = page.getByRole('button', { name: 'Confirmar total' });
    const pay = page.getByRole('button', { name: 'Simular PayPal' });
    const country = page.getByLabel('Enviar a');
    await confirm.click();
    await expect(pay).toBeVisible();
    await expect(page.locator('[data-total]')).toHaveText('$51.92 USD');

    const invalidated = page.waitForResponse('**/checkout/merch/V3-T07/invalidate');
    await country.selectOption('US');
    await expect(pay).toHaveCount(0);
    await expect(page.locator('[data-quote-summary]')).toBeHidden();
    expect((await invalidated).ok()).toBe(true);
    await confirm.click();
    await expect.poll(() => quotes.length).toBe(2);
    await country.selectOption('PA');
    await page.getByRole('button', { name: 'Añadir una unidad' }).click();
    await expect(page.locator('[data-estimate-total]')).toHaveText('US$97.87');
    await confirm.click();
    await expect(pay).toBeVisible();
    const late = page.waitForResponse('**/checkout/merch/V3-T07/quote');
    release();
    await late;
    await expect(page.locator('[data-total]')).toHaveText('$97.87 USD');
    expect(quotes.map(quote => quote.amount_cents)).toEqual([5192, 5099, 9787]);
    expect(await page.evaluate(() => window.renders.length)).toBe(2);
    expect(await page.evaluate(() => window.renders[0].createOrder().then(() => true, () => false))).toBe(false);
    expect(payments).toEqual([]);
    await pay.click();
    await expect(page.getByRole('link', { name: 'Ver mi pedido' })).toHaveAttribute('href', '/account');
    expect(payments).toHaveLength(2);
    expect(payments[0]).toMatchObject({ customer_country: 'PA', manual_merch_quote_id: quotes[2].quote_id, product_keys: ['merch-V3-T07'] });
    expect(payments[1].paypal_order_id).toBe('SIMULATED');
    expect(errors).toEqual([]);
});
