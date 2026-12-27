const manager = document.querySelector('.merch-manager');
const get = selector => manager.querySelector(selector);
const all = selector => [...manager.querySelectorAll(selector)];
const normalize = text => text.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');

function setupCatalog() {
    const cards = all('[data-card]');
    const search = get('[data-search]');
    const type = get('[data-type]');
    const state = get('[data-state]');
    function filter() {
        for (const card of cards) {
            const match = state.value === 'changed' ? card.dataset.changed === '1'
                : !state.value || card.dataset.visibility === state.value;
            card.hidden = !match || (type.value && card.dataset.base !== type.value)
                || !normalize(card.dataset.card + ' ' + card.textContent).includes(normalize(search.value.trim()));
        }
        get('[data-empty]').hidden = cards.some(card => !card.hidden);
    }
    function reset() {
        search.value = type.value = state.value = '';
        filter();
    }
    [search, type, state].forEach(control => control.addEventListener('input', filter));
    get('[data-reset]').addEventListener('click', reset);
    get('[data-sort]').addEventListener('click', () => {
        reset();
        get('.mm-tools').hidden = true;
        get('[data-sort-actions]').hidden = false;
        all('.mm-move').forEach(group => { group.hidden = false; });
        cards.forEach(card => { card.querySelector('.mm-tile').disabled = true; });
        get('[data-sort-actions] button').focus();
    });
    for (const button of all('[data-move]')) {
        button.addEventListener('click', () => {
            const card = button.closest('[data-card]');
            if (button.dataset.move === '-1') card.previousElementSibling?.before(card);
            else card.nextElementSibling?.after(card);
            button.focus();
        });
    }
}

function setupEditor() {
    const editor = get('#editor');
    const form = editor.querySelector('form');
    const fields = form.elements;
    const endpoint = form.action;
    const items = JSON.parse(form.dataset.products);
    const sizes = JSON.parse(form.dataset.sizes);
    const image = get('.mm-example img');
    function options(selected) {
        const list = get('[data-options]');
        list.replaceChildren();
        for (const size of sizes[fields.base.value]) {
            const label = document.createElement('label');
            const input = document.createElement('input');
            const text = document.createElement('span');
            input.type = 'checkbox';
            input.name = 'sizes[]';
            input.value = text.textContent = size;
            input.checked = !selected || selected.includes(size);
            label.append(input, text);
            list.append(label);
        }
    }
    function update() {
        get('[data-design]').textContent = fields.design.value || 'Nombre del diseño';
        get('[data-price]').textContent = fields.price.value ? 'US$' + fields.price.value : '';
        get('[data-hint]').textContent = {
            sale: 'La compra depende de la configuración de pago y envío.',
            paused: 'Visible en la tienda, solo para consultas.',
            hidden: 'Se retira del catálogo y de los marcadores. Se conserva el historial.',
        }[fields.state.value];
        image.alt = fields.alt.value;
    }
    function open(item) {
        form.reset();
        form.querySelector('[role=alert]').hidden = true;
        form.action = endpoint + (item ? '/' + item.code : '');
        get('#edit-title').textContent = item ? 'Editar producto' : 'Nuevo producto';
        fields.design.value = item?.base === 'shoe' ? item.name : (item?.design ?? '');
        fields.price.value = item?.price ?? '';
        fields.code.value = item?.code ?? '';
        fields.code.readOnly = Boolean(item);
        fields.alt.value = item?.alt ?? '';
        fields.state.value = item?.state ?? 'sale';
        for (const option of fields.base.options) {
            option.disabled = item ? option.value !== item.base : option.value === 'shoe';
            option.hidden = option.disabled;
        }
        fields.base.value = item?.base ?? fields.base.options[0].value;
        fields.photo.required = !item;
        image.hidden = !item;
        if (item) image.src = item.photo;
        else image.removeAttribute('src');
        options(item?.sizes);
        update();
        editor.showModal();
    }
    form.addEventListener('input', update);
    fields.base.addEventListener('change', () => options());
    fields.code.addEventListener('input', () => { fields.code.value = fields.code.value.toUpperCase().replaceAll(' ', '-'); });
    get('[data-new]').addEventListener('click', () => open());
    for (const button of all('[data-edit]')) {
        button.addEventListener('click', () => open(items[button.dataset.edit]));
    }
}

function setupCover() {
    const form = get('.mm-cover');
    form.addEventListener('input', () => {
        const fields = form.elements;
        get('.mm-hero strong').textContent = fields.title.value;
        get('[data-line]').textContent = fields.line.value;
        get('.mm-hero img').alt = fields.alt.value;
        for (const pin of all('[data-pin]')) pin.hidden = !fields[pin.dataset.pin].value;
    });
}

function setupReview() {
    const review = get('#review');
    function preview(selected) {
        get('iframe').src = get('[data-full]').href = selected.dataset.preview;
        for (const tab of all('[data-preview]')) tab.setAttribute('aria-pressed', String(tab === selected));
    }
    get('[data-open="review"]').addEventListener('click', () => {
        review.showModal();
        preview(get('[data-preview][aria-pressed=true]'));
    });
    for (const tab of all('[data-preview]')) tab.addEventListener('click', () => preview(tab));
    for (const close of all('[data-close]')) close.addEventListener('click', () => close.closest('dialog').close());
}

function setupForms() {
    for (const input of all('input[type=file]')) {
        const image = input.form.querySelector('img');
        let objectURL;
        input.addEventListener('change', () => {
            const file = input.files[0];
            if (!file) return;
            if (objectURL) URL.revokeObjectURL(objectURL);
            objectURL = URL.createObjectURL(file);
            image.src = objectURL;
            image.hidden = false;
        });
    }
    for (const form of all('[data-save]')) {
        form.addEventListener('submit', async event => {
            event.preventDefault();
            const alert = form.querySelector('[role=alert]');
            const submit = event.submitter;
            if (submit) submit.disabled = true;
            alert.hidden = true;
            try {
                const result = await fetch(form.action, {
                    method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' },
                });
                const data = await result.json().catch(() => ({}));
                if (result.ok && data.url) {
                    window.location.assign(data.url);
                    return;
                }
                alert.textContent = result.status === 409 ? 'Otra persona cambió el borrador. Recarga la página para revisar su versión.'
                    : Object.values(data.errors || {}).flat()[0] || 'No se pudo guardar. Revisa tu sesión y vuelve a intentarlo.';
            } catch {
                alert.textContent = 'No se pudo confirmar el cambio. Comprueba tu conexión y recarga la página.';
            }
            if (submit) submit.disabled = false;
            alert.hidden = false;
            alert.scrollIntoView({ block: 'nearest' });
        });
    }
}

if (get('[data-reorder]')) setupCatalog();
if (get('.mm-cover')) setupCover();
setupEditor();
setupReview();
setupForms();
