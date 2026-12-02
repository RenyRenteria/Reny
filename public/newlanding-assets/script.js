// Hora publicada en el catálogo de Reny Renteria Takeover (America/Panama).
const target = new Date('2027-10-02T20:30:00-05:00').getTime();
function countdownParts(now) {
  const total = Math.max(0, Math.floor((target - now) / 1000));
  return {
    days: Math.floor(total / 86400),
    hours: Math.floor(total / 3600) % 24,
    minutes: Math.floor(total / 60) % 60,
    seconds: total % 60,
  };
}
function tick() {
  const now = Date.now();
  const parts = countdownParts(now);
  for (const [unit, value] of Object.entries(parts)) {
    document.querySelector(`[data-unit="${unit}"]`).textContent = String(value).padStart(2, '0');
  }
  if (now >= target) {
    document.getElementById('countdown-note').textContent = 'Llegó la fecha · Consulta la información del concierto';
  }
}
tick();
setInterval(tick, 1000);

// Product photography is enhanced from regular image links; checkout stays closed.
const gallery = document.querySelector('.dragon-gallery');
const merchDialog = document.getElementById('merch-dialog');
const plainClick = (event) => !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey && event.button === 0;
const dragonDialog = document.getElementById('dragon-dialog');
if (dragonDialog && typeof dragonDialog.showModal === 'function') {
  let openedFrom = null;
  for (const link of document.querySelectorAll('[data-dragon-details]')) {
    link.setAttribute('aria-haspopup', 'dialog');
    link.setAttribute('aria-controls', 'dragon-dialog');
    link.addEventListener('click', (event) => {
      if (!plainClick(event)) return;
      event.preventDefault();
      openedFrom = link;
      dragonDialog.showModal();
    });
  }
  dragonDialog.querySelector('.merch-close').addEventListener('click', () => dragonDialog.close());
  dragonDialog.addEventListener('close', () => openedFrom?.focus({ preventScroll: true }));
  dragonDialog.addEventListener('click', (event) => {
    if (event.target !== dragonDialog) return;
    const bounds = dragonDialog.getBoundingClientRect();
    if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) dragonDialog.close();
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
      photo.alt = `Dragon Wing Sneaker: ${link.getAttribute('aria-label')}`;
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
