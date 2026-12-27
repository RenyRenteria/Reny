// Product photography is enhanced from regular image links.
const gallery = document.querySelector('.dragon-gallery');
const merchDialog = document.getElementById('merch-dialog');
const plainClick = (event) => !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey && event.button === 0;
const dragonDialog = document.getElementById('dragon-dialog');
// With no dialog support, the pins still point at their catalog cards.
for (const link of document.querySelectorAll('[data-piece-dialog], [data-dragon-details]')) {
  const dialog = link.hasAttribute('data-dragon-details') ? dragonDialog : document.getElementById(link.dataset.pieceDialog);
  if (typeof dialog?.showModal !== 'function') continue;
  link.setAttribute('aria-haspopup', 'dialog');
  link.setAttribute('aria-controls', dialog.id);
  link.addEventListener('click', (event) => {
    if (!plainClick(event)) return;
    event.preventDefault();
    dialog.showModal();
    dialog.scrollTop = 0;
  });
  dialog.querySelector('.merch-close').addEventListener('click', () => dialog.close());
  dialog.addEventListener('close', () => link.focus({ preventScroll: true }));
  dialog.addEventListener('click', (event) => {
    if (event.target !== dialog) return;
    const bounds = dialog.getBoundingClientRect();
    if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) dialog.close();
  });
}
if (gallery) {
  const photo = gallery.querySelector('.dragon-photo');
  const enlarge = gallery.querySelector('.dragon-enlarge');
  const thumbnails = [...gallery.querySelectorAll('[data-dragon-photo]')];
  for (const [index, link] of thumbnails.entries()) {
    // Only expose button semantics when in-page switching is available.
    link.setAttribute('role', 'button');
    link.setAttribute('aria-pressed', String(index === 0));
    link.addEventListener('keydown', (event) => {
      if (event.key === ' ') {
        event.preventDefault();
        link.click();
      }
    });
    link.addEventListener('click', (event) => {
      if (!plainClick(event)) return;
      event.preventDefault();
      photo.srcset = link.dataset.srcset;
      photo.src = link.dataset.src;
      photo.alt = `${document.getElementById('dragon-title').textContent}: ${link.getAttribute('aria-label')}`;
      enlarge.href = link.href;
      for (const item of thumbnails) item.setAttribute('aria-pressed', String(item === link));
    });
  }
}
if (merchDialog && typeof merchDialog.showModal === 'function') {
  let openedFrom = null;
  for (const enlarge of document.querySelectorAll('[data-merch-enlarge]')) {
    enlarge.setAttribute('aria-haspopup', 'dialog');
    enlarge.setAttribute('aria-controls', 'merch-dialog');
    enlarge.addEventListener('click', (event) => {
      if (!plainClick(event)) return;
      event.preventDefault();
      const image = merchDialog.querySelector('.merch-dialog-image');
      image.src = enlarge.href;
      const source = enlarge.querySelector('img');
      image.alt = source.alt;
      image.width = Number(source.getAttribute('width'));
      image.height = Number(source.getAttribute('height'));
      merchDialog.setAttribute('aria-label', source.alt);
      openedFrom = enlarge;
      merchDialog.showModal();
    });
  }
  merchDialog.querySelector('.merch-close').addEventListener('click', () => merchDialog.close());
  merchDialog.addEventListener('close', () => openedFrom?.focus({ preventScroll: true }));
  merchDialog.addEventListener('click', (event) => {
    if (event.target !== merchDialog) return;
    const bounds = merchDialog.getBoundingClientRect();
    if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) merchDialog.close();
  });
}
for (const size of document.querySelectorAll('[name="dragon-size"]')) {
  size.addEventListener('change', () => {
    const buy = dragonDialog.querySelector('a[data-dragon-checkout]');
    if (buy) {
      const url = new URL(buy.href);
      url.searchParams.set('size', size.value);
      buy.href = url;
    }
    document.querySelector('.dragon-choice').textContent = `Talla ${size.value} seleccionada`;
  });
}

// Native disclosures also work without JavaScript. Escape, outside clicks and
// navigation close an open panel; Escape returns focus to its own control.
for (const disclosure of document.querySelectorAll('[data-disclosure]')) {
  const summary = disclosure.querySelector('summary');
  disclosure.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape' || !disclosure.open) return;
    event.preventDefault();
    event.stopPropagation();
    disclosure.open = false;
    summary.focus();
  });
  disclosure.addEventListener('click', (event) => {
    const link = event.target.closest('a');
    if (!link) return;
    disclosure.open = false;
    const hash = link.getAttribute('href');
    if (hash?.startsWith('#')) {
      const destination = document.querySelector(hash);
      if (destination) {
        destination.setAttribute('tabindex', '-1');
        destination.focus({ preventScroll: true });
      }
    } else {
      summary.focus({ preventScroll: true });
    }
  });
  document.addEventListener('pointerdown', (event) => {
    if (!disclosure.contains(event.target)) disclosure.open = false;
  });
  disclosure.addEventListener('focusout', (event) => {
    if (event.relatedTarget && !disclosure.contains(event.relatedTarget)) disclosure.open = false;
  });
}
const desktopViewport = window.matchMedia('(min-width: 901px)');
desktopViewport.addEventListener('change', (event) => {
  if (event.matches) document.querySelector('.mobile-nav')?.removeAttribute('open');
});
