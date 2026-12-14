const usd = cents => 'US$' + (cents / 100).toFixed(2);

export function initializeManualMerch(root, form) {
    const { country, quantity, variant_id: size } = form.elements;
    const warning = form.querySelector('#size-warning');
    const next = form.querySelector('[data-next-step]');
    const address = form.querySelector('#address');
    const guide = root.querySelector('#size-guide');
    const guideButton = form.querySelector('.piece-guide');
    const minus = form.querySelector('[data-step="-1"]');
    const plus = form.querySelector('[data-step="1"]');

    if (typeof Intl.DisplayNames === 'function') {
        const names = new Intl.DisplayNames('es', { type: 'region' });
        const selected = country.value;
        const options = [...country.options];
        for (const option of options) option.text = names.of(option.value) || option.text;
        country.replaceChildren(...options.sort((a, b) => a.text.localeCompare(b.text, 'es')));
        country.value = selected;
    }

    // These are estimates only. The server recalculates the quote from the form.
    const estimate = () => {
        const count = Number(quantity.value);
        const { first, additional } = country.selectedOptions[0].dataset;
        const subtotal = count * Number(root.dataset.unitCents);
        const shipping = root.dataset.shippingMode === 'yoycol_standard'
            ? Number(first) + (count - 1) * Number(additional)
            : Number(root.dataset.shippingCents);
        form.querySelector('[data-count]').textContent = count;
        minus.disabled = count <= 1;
        plus.disabled = count >= 10;
        form.querySelector('[data-estimate-subtotal]').textContent = usd(subtotal);
        form.querySelector('[data-estimate-shipping]').textContent = root.dataset.shippingMode === 'separate'
            ? 'Se paga aparte' : usd(shipping);
        form.querySelector('[data-estimate-total]').textContent = usd(subtotal + shipping);
    };
    for (const button of [minus, plus]) {
        button.addEventListener('click', () => {
            quantity.value = Number(quantity.value) + Number(button.dataset.step);
            quantity.dispatchEvent(new Event('input', { bubbles: true }));
        });
    }
    quantity.addEventListener('input', estimate);
    country.addEventListener('change', estimate);
    estimate();

    guideButton?.addEventListener('click', () => {
        for (const row of guide.querySelectorAll('[data-size]')) {
            row.setAttribute('aria-current', String(row.dataset.size === size.value));
        }
        guide.showModal();
        guide.scrollTop = 0;
    });
    guide?.addEventListener('close', () => guideButton.focus());
    form.querySelector('.piece-sizes').addEventListener('change', () => { warning.textContent = ''; });
    next.querySelector('button').addEventListener('click', () => {
        if (!size.value) {
            warning.textContent = 'Selecciona una talla para continuar.';
            form.querySelector('[name="variant_id"]').focus();
            return;
        }
        next.hidden = true;
        address.hidden = false;
        form.elements.firstName.focus();
    });
}
