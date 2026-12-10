const initializeRoyalVideos = (root = document) => {
    root.querySelectorAll('[data-royal-video-dialog]').forEach((dialog) => {
        if (dialog.dataset.initialized) return;
        dialog.dataset.initialized = 'true';
        const video = dialog.querySelector('video');
        const embed = dialog.querySelector('iframe');
        const trigger = root.querySelector(`[data-royal-video-open="${dialog.id}"]`);
        const error = dialog.querySelector('[data-royal-video-error]');
        let allowPreload = true;
        const preparePlayback = () => {
            if (!video || video.hasAttribute('src')) return;
            video.preload = 'auto';
            video.src = video.dataset.src;
            video.load();
        };
        // Fetch only the preview the visitor is about to play, not the whole gallery.
        trigger?.addEventListener('pointerenter', () => {
            if (allowPreload && !dialog.open && video?.dataset.preview === 'true' && !navigator.connection?.saveData) preparePlayback();
        });
        trigger?.addEventListener('pointerleave', () => { if (!dialog.open) allowPreload = true; });
        trigger?.addEventListener('click', () => {
            dialog.showModal();
            if (error) error.hidden = true;
            if (video) {
                if (video.error) video.removeAttribute('src');
                preparePlayback();
                video.play().catch(() => {}); // Native controls remain usable if autoplay is blocked.
            }
            if (embed) embed.src = embed.dataset.src;
        });
        dialog.querySelector('[data-royal-video-close]')?.addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', (event) => {
            if (event.target !== dialog) return;
            const bounds = dialog.getBoundingClientRect();
            if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) dialog.close();
        });
        dialog.addEventListener('close', () => {
            allowPreload = false;
            video?.pause();
            if (video) { video.removeAttribute('src'); video.preload = 'none'; video.load(); }
            if (embed) embed.removeAttribute('src');
            trigger?.focus();
        });
        video?.addEventListener('ended', () => {
            if (video.dataset.preview !== 'true') return;
            dialog.querySelector('[data-royal-video-message]').textContent = 'Tu adelanto terminó. Sigue viendo con Royal Pass.';
            dialog.querySelector('.royal-unlock-link')?.focus();
        });
        video?.addEventListener('error', () => { if (error && video.hasAttribute('src')) error.hidden = false; });
    });
};

export { initializeRoyalVideos };
