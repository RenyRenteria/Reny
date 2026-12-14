// MediaError does not expose the HTTP status. Check headers without downloading
// another copy of the video and only poll while the server says it is preparing.
const waitForPreview = (video, signal, onReady, onFailure) => {
    // The dialog's close event is asynchronous. A timer can fire before it runs.
    const active = () => !signal.aborted && video.isConnected && video.closest('dialog[open]');
    let timer;
    signal.addEventListener('abort', () => clearTimeout(timer), { once: true });
    const check = async (remaining) => {
        if (!active()) return;
        try {
            const response = await fetch(video.dataset.src, { method: 'HEAD', cache: 'no-store', signal });
            if (!active()) return;
            if (response.ok && response.headers.get('Content-Type')?.startsWith('video/')) return onReady();
            const seconds = Number(response.headers.get('Retry-After'));
            if (response.status === 503 && seconds > 0 && seconds <= 10 && remaining > 0) {
                timer = setTimeout(() => check(remaining - 1), seconds * 1000);
                return;
            }
        } catch {
            if (!active()) return;
        }
        onFailure();
    };
    check(13); // At 5s intervals, cover the encoder's 60s timeout.
};

const initializeRoyalVideos = (root = document) => {
    root.querySelectorAll('[data-royal-video-dialog]').forEach((dialog) => {
        if (dialog.dataset.initialized) return;
        dialog.dataset.initialized = 'true';
        const video = dialog.querySelector('video');
        const embed = dialog.querySelector('iframe');
        const trigger = root.querySelector(`[data-royal-video-open="${dialog.id}"]`);
        const error = dialog.querySelector('[data-royal-video-error]');
        const message = dialog.querySelector('[data-royal-video-message]');
        const initialMessage = message?.textContent;
        let recovery;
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
            if (message) {
                message.hidden = false;
                message.textContent = initialMessage;
            }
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
            recovery?.abort();
            recovery = null;
            allowPreload = false;
            video?.pause();
            if (video) { video.removeAttribute('src'); video.preload = 'none'; video.load(); }
            if (embed) embed.removeAttribute('src');
            trigger?.focus();
        });
        video?.addEventListener('ended', () => {
            if (video.dataset.preview !== 'true') return;
            message.textContent = 'Tu adelanto terminó. Sigue viendo con Royal Pass.';
            dialog.querySelector('.royal-unlock-link')?.focus();
        });
        const showError = () => {
            if (message) message.hidden = true;
            if (error) error.hidden = false;
        };
        video?.addEventListener('error', () => {
            if (!dialog.open || !video.hasAttribute('src')) return;
            if (video.dataset.preview !== 'true' || recovery) return showError();
            recovery = new AbortController();
            message.textContent = 'Estamos preparando el adelanto. Se reproducirá en un momento.';
            waitForPreview(video, recovery.signal, () => {
                message.textContent = initialMessage;
                video.load();
                video.play().catch(() => {}); // Autoplay may require another user gesture.
            }, showError);
        });
    });
};

export { initializeRoyalVideos };
