// A local interaction fixture. No checkout requests, form submissions or stored customer data.
const byId = id => document.getElementById(id);
const { catalog, countries, rates } = JSON.parse(byId('data').textContent);
const locationNames = new Intl.DisplayNames('es', { type: 'region' });
const money = cents => 'US$' + (cents / 100).toFixed(2);
const modal = byId('modal');
const menu = byId('menu');
const country = byId('country');
let current;
let quantity;
let originCard;
let scrollPosition = 0;

// Reference garment measurements (chest circumference, length) in cm from the
// respective Yoycol base pages, 2026-12-12. Keys are sizes, never array positions.
const measurements = {
    '3MTXZB23': {
        S: [91.5, 74], M: [99, 76], L: [111.8, 79], XL: [119, 81],
        '2XL': [127, 84], '3XL': [134.6, 86], '4XL': [142, 88], '5XL': [150, 90],
    },
    '3MHZDM16': {
        XS: [96, 66], S: [104, 69], M: [112, 71], L: [120, 74], XL: [130, 76],
        '2XL': [140, 79], '3XL': [150, 81], '4XL': [160, 84], '5XL': [170, 86], '6XL': [180, 89],
    },
    '3MJKJM03': {
        XS: [112, 69], S: [120, 70], M: [128, 71], L: [136, 72], XL: [143, 74],
        '2XL': [150, 76], '3XL': [158, 78], '4XL': [165, 79], '5XL': [170, 80],
    },
};

function element(tag, text) {
    const node = document.createElement(tag);
    node.textContent = text;
    return node;
}

function showPanel(title, ...content) {
    byId('title').textContent = title;
    byId('panel').replaceChildren(...content);
    if (!modal.open) modal.showModal();
    modal.scrollTop = 0;
    modal.querySelector('.close').focus();
}

function chosenSize() {
    return byId('sizes').querySelector('input:checked')?.value;
}

function showGuide() {
    const rows = measurements[current.base];
    const table = document.createElement('table');
    const header = table.createTHead().insertRow();
    for (const title of ['Talla', 'Pecho', 'Largo']) header.append(element('th', title));
    const body = table.createTBody();
    for (const size of current.sizes) {
        const row = body.insertRow();
        row.classList.toggle('current', size === chosenSize());
        row.append(element('th', size));
        for (const value of rows[size]) row.insertCell().textContent = value.toLocaleString('es');
    }
    const margin = current.base === '3MJKJM03' ? 3 : 5;
    const source = element('a', 'Ver ficha de referencia en Yoycol');
    source.href = 'https://www.yoycol.com/product_detail/' + current.base;
    source.target = '_blank';
    source.rel = 'noopener';
    showPanel('Guía de tallas', element('strong', current.name),
        element('p', 'Compara con una prenda extendida. Mide de axila a axila y multiplica por dos para obtener el contorno de pecho. Mide el largo desde el hombro hasta el borde inferior.'),
        table, element('p', 'Medidas orientativas en cm. Pueden variar hasta ' + margin + ' cm.'), source);
}

function updateEstimate() {
    const [first, extra] = current.separate ? [0, 0] : rates[current.base][countries[country.value]];
    const shipping = first + (quantity - 1) * extra;
    const subtotal = current.cents * quantity;
    byId('count').textContent = quantity;
    byId('minus').disabled = quantity <= 1;
    byId('plus').disabled = quantity >= 10;
    byId('items').textContent = quantity + ' ' + current.name.split(' ')[0].toLowerCase() + (quantity > 1 ? 's' : '');
    byId('subtotal').textContent = money(subtotal);
    byId('shippingLabel').textContent = current.separate ? 'Envío' : 'Envío estándar';
    byId('shipping').textContent = current.separate ? 'Se paga aparte' : money(shipping);
    byId('totalLabel').textContent = current.separate ? 'Total sin envío' : 'Total estimado';
    byId('total').textContent = money(subtotal + shipping);
}

function showPiece(id) {
    current = catalog[id];
    byId('name').textContent = current.name;
    byId('price').textContent = 'US$' + current.cents / 100;
    byId('note').textContent = current.note;
    byId('photo').src = byId('foto-' + id).src;
    byId('photo').alt = current.name;
    byId('photo').classList.toggle('shoe', id === 'DRAGON-WING');
    byId('gallery').hidden = id !== 'DRAGON-WING';
    byId('gallery').querySelectorAll('button').forEach(button => button.setAttribute('aria-pressed', 'false'));

    const single = current.sizes.length === 1;
    byId('sizeTitle').textContent = single ? 'Talla disponible' : 'Elige tu talla';
    byId('guide').hidden = !measurements[current.base];
    byId('warning').textContent = '';
    byId('sizes').replaceChildren(...current.sizes.map(size => {
        const label = element('label', size);
        const radio = document.createElement('input');
        radio.type = 'radio';
        radio.name = 'size';
        radio.value = size;
        radio.checked = single;
        label.prepend(radio);
        return label;
    }));
    const options = Object.keys(countries)
        .filter(code => current.separate || rates[current.base][countries[code]])
        .map(code => new Option(locationNames.of(code), code))
        .sort((a, b) => a.text.localeCompare(b.text, 'es'));
    country.replaceChildren(...options);
    if (options.some(option => option.value === 'PA')) country.value = 'PA';
    quantity = 1;
    updateEstimate();
}

function render() {
    const hash = location.hash;
    const id = hash.startsWith('#pieza-') ? hash.slice(7) : '';
    const detail = Object.hasOwn(catalog, id);
    const store = hash === '#tienda';
    if (modal.open) modal.close();
    menu.setAttribute('aria-expanded', 'false');
    byId('inicio').hidden = store || detail;
    document.body.classList.toggle('home', !store && !detail);
    document.querySelector('header').hidden = detail;
    byId('tienda').hidden = !store;
    byId('detail').hidden = !detail;
    if (detail) showPiece(id);
    document.title = (detail ? current.name : store ? 'Tienda oficial' : 'Reny Rentería') + ' · Vista de prueba';
    if (store && originCard) {
        window.scrollTo(0, scrollPosition);
        originCard.focus({ preventScroll: true });
        originCard = null;
    } else {
        window.scrollTo(0, 0);
        if (hash) byId('contenido').focus({ preventScroll: true });
    }
}

byId('sizes').onchange = () => { byId('warning').textContent = ''; };
byId('guide').onclick = showGuide;
byId('minus').onclick = () => { quantity--; updateEstimate(); };
byId('plus').onclick = () => { quantity++; updateEstimate(); };
country.onchange = updateEstimate;
byId('next').onclick = () => {
    if (!chosenSize()) {
        byId('warning').textContent = 'Selecciona una talla para continuar.';
        byId('sizes').querySelector('input').focus();
        return;
    }
    const summary = element('p', quantity + ' × ' + current.name + ' · Talla ' + chosenSize());
    const destination = element('p', 'Envío a ' + locationNames.of(country.value) + ' · ' + byId('shipping').textContent);
    const total = element('strong', byId('totalLabel').textContent + ' · ' + byId('total').textContent);
    const finish = element('button', 'Terminar la prueba');
    finish.className = 'button primary';
    finish.onclick = () => modal.close();
    showPanel('Tu dirección', summary, destination, total,
        element('p', 'Aquí ingresarías tus datos de entrega y confirmarías el total antes de ir a PayPal.'),
        element('p', 'Esta prueba termina antes de pedir tus datos. No se crea un pedido ni se realiza un cobro.'), finish);
};

document.querySelector('.image').onclick = () => {
    const image = byId('photo').cloneNode();
    image.removeAttribute('id');
    showPanel(current.name, image);
};
for (const button of byId('gallery').children) {
    button.onclick = () => {
        for (const item of byId('gallery').children) item.setAttribute('aria-pressed', String(item === button));
        byId('photo').src = button.firstElementChild.src;
        byId('photo').alt = current.name + ', ' + button.firstElementChild.alt;
    };
}
modal.querySelector('.close').onclick = () => modal.close();
menu.onclick = () => menu.setAttribute('aria-expanded', String(menu.getAttribute('aria-expanded') !== 'true'));
document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && menu.getAttribute('aria-expanded') === 'true') {
        menu.setAttribute('aria-expanded', 'false');
        menu.focus();
    }
});
document.addEventListener('click', event => {
    if (!menu.contains(event.target)) menu.setAttribute('aria-expanded', 'false');
    if (event.target.closest('.skip')) {
        event.preventDefault();
        byId('contenido').focus();
    }
    const card = event.target.closest('.card');
    if (card) {
        scrollPosition = window.scrollY;
        originCard = card;
    }
});
history.scrollRestoration = 'manual';
window.addEventListener('hashchange', render);
render();
