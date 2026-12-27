const normalize = (value) => value.trim().toLowerCase().normalize('NFD').replace(/\p{M}/gu, '');

export const postFilter = (search, state) => {
    const query = normalize(search);

    return (title, status) => (!state || state === status) && normalize(title).includes(query);
};

export const initializeCommunityCms = () => {
    const manager = document.querySelector('[data-community-cms] .community-manager');

    if (!manager) {
        return;
    }

    const preview = manager.querySelector('[data-community-live-preview]');
    const refresh = () => {
        preview.src = preview.dataset.src;
    };
    const openDialog = (dialog) => {
        dialog.showModal();
        if (dialog.contains(preview)) {
            refresh();
        }
    };

    manager.querySelectorAll('[aria-haspopup="dialog"]').forEach((button) => {
        button.addEventListener('click', () => openDialog(document.getElementById(button.getAttribute('aria-controls'))));
    });
    manager.querySelectorAll('dialog').forEach((dialog) => {
        dialog.querySelector('[data-community-close]').addEventListener('click', () => dialog.close());
        dialog.addEventListener('close', () => {
            dialog.querySelectorAll('video').forEach((video) => video.pause());
            dialog.querySelector('[data-community-live-preview]')?.removeAttribute('src');
        });
    });
    manager.querySelector('[data-community-preview-refresh]')?.addEventListener('click', refresh);

    const initial = manager.querySelector('dialog[data-open-on-load="true"]');
    if (initial) {
        openDialog(initial);
    }

    const search = manager.querySelector('[data-post-search]');
    const state = manager.querySelector('[data-post-state]');
    if (!search || !state) {
        return;
    }

    const cards = Array.from(manager.querySelectorAll('[data-post-status]'), (card) => ({
        card,
        title: card.querySelector('[data-post-title]').textContent,
    }));
    const filter = () => {
        const matchesFilter = postFilter(search.value, state.value);
        let matches = 0;
        cards.forEach(({ card, title }) => {
            card.hidden = !matchesFilter(title, card.dataset.postStatus);
            if (!card.hidden) {
                matches++;
            }
        });
        manager.querySelector('[data-post-empty]').hidden = matches > 0;
    };
    const showState = (status) => {
        search.value = '';
        state.value = status;
        filter();
        search.focus();
    };

    search.addEventListener('input', filter);
    state.addEventListener('change', filter);
    manager.querySelector('[data-post-reset]').addEventListener('click', () => showState(''));
    manager.querySelector('[data-post-scheduled]')?.addEventListener('click', () => showState('scheduled'));
    filter();
};
