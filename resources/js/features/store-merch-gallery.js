// Delegation also supports the site's persistent public navigation.
document.addEventListener('click', (event) => {
    const link = event.target.closest('[data-store-merch-image]');
    const dialog = document.querySelector('.store-merch-dialog');
    if (!dialog) return;

    if (link && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey && event.button === 0) {
        if (typeof dialog.showModal !== 'function') return;
        event.preventDefault();
        const image = dialog.querySelector('img');
        image.src = link.href;
        image.alt = link.dataset.productName;
        dialog.querySelector('h2').textContent = link.dataset.productName;
        dialog.addEventListener('close', () => link.focus(), { once: true });
        dialog.showModal();
    } else if (event.target.closest('[data-close-store-merch]')) {
        dialog.close();
    } else if (event.target === dialog) {
        const bounds = dialog.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) {
            dialog.close();
        }
    }
});

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-piece-photo]');
    if (!button) return;
    const section = button.closest('section');
    const link = section.querySelector('[data-store-merch-image]');
    const image = link.querySelector('img');
    for (const item of section.querySelectorAll('[data-piece-photo]')) {
        item.setAttribute('aria-pressed', String(item === button));
    }
    link.href = button.dataset.piecePhoto;
    image.removeAttribute('srcset');
    image.removeAttribute('sizes');
    image.src = link.href;
    image.alt = link.dataset.productName + ', ' + button.getAttribute('aria-label');
});
