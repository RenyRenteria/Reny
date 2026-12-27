import { test, expect } from '@playwright/test';

const signIn = async (page, account) => {
    await page.goto('/login');
    await page.getByLabel('Email or phone', { exact: true }).fill(`qa+${account}@renyrenteria.test`);
    await page.getByLabel('Password', { exact: true }).fill(process.env.RENY_QA_PASSWORD);
    await page.getByRole('button', { name: 'Sign in', exact: true }).click();
    await expect(page).toHaveURL(/\/account$/);
};

const openVideo = async (page) => {
    await page.goto('/royals');
    await expect(page.locator('[data-video-view-count]')).toHaveCount(0);
    await page.locator('[data-royal-video-open]').first().click();
    const video = page.locator('[data-royal-video]').first();
    await video.evaluate((node) => { node.muted = true; return node.play(); });
    await expect.poll(() => video.evaluate((node) => node.readyState)).toBeGreaterThanOrEqual(2);
    return video;
};

test('the Royal video dialog stays centered when the viewport height changes', async ({ page }) => {
    await page.goto('/royals');
    await page.locator('[data-royal-video-open]').last().click();
    const dialog = page.locator('[data-royal-video-dialog][open]');
    await expect(dialog).toBeVisible();

    const viewport = page.viewportSize();
    for (const height of [viewport.height, 360]) {
        await page.setViewportSize({ width: viewport.width, height });
        const box = await dialog.boundingBox();
        expect(Math.abs(box.x + box.width / 2 - viewport.width / 2)).toBeLessThan(1);
        expect(Math.abs(box.y + box.height / 2 - height / 2)).toBeLessThan(1);
    }
});

test('a qualifying preview is recorded without returning or displaying total views', async ({ page }) => {
    const recorded = page.waitForResponse(response =>
        response.request().method() === 'POST' && response.url().endsWith('/views'));
    const video = await openVideo(page);
    expect(await (await recorded).json()).toEqual({ status: 'ok', counted: true });
    await expect(video).toHaveAttribute('data-view-recorded', 'true');
    await page.keyboard.press('Escape');
    await expect(page.locator('.royal-video-grid')).not.toContainText(/\d+ vistas?\b/);
});

test('guest gets a 15 second preview, upgrade link and keyboard accessible gallery', async ({ page }) => {
    const video = await openVideo(page);
    expect(await video.evaluate((node) => node.duration)).toBeLessThanOrEqual(15.1);
    await expect(page.locator('[data-community-live-chat]')).toHaveCount(0);
    // The media itself ends at 15s, even if the native seek control is used.
    await video.evaluate((node) => { node.currentTime = 14.8; });
    await expect(page.locator('dialog[open] [data-royal-video-message]')).toContainText('Tu adelanto terminó');
    await expect(page.locator('dialog[open] .royal-unlock-link')).toBeFocused();
    await expect(page.locator('dialog[open] .royal-unlock-link')).toHaveAttribute('href', /\/store\/checkout\/royal$/);
    await page.keyboard.press('Escape');
    await expect(page.locator('dialog[open]')).toHaveCount(0);
    await expect(page.locator('[data-royal-video-open]').first()).toBeFocused();
    expect(await video.evaluate((node) => node.paused)).toBe(true);
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(page.viewportSize().width + 1);
    await page.keyboard.press('Enter');
    await expect(page.locator('dialog[open]')).toHaveCount(1);
});

test('Royal member plays past 15 seconds and can switch videos', async ({ page }) => {
    await signIn(page, 'royal-active');
    const video = await openVideo(page);
    expect(await video.evaluate((node) => node.duration)).toBeGreaterThan(20);
    await expect(video).toHaveAttribute('data-preview', 'false');
    await video.evaluate((node) => { node.currentTime = 16; return node.play(); });
    await expect.poll(() => video.evaluate((node) => node.currentTime)).toBeGreaterThan(16.2);
    await expect(page.locator('dialog[open] .royal-video-upsell')).toHaveCount(0);
    await page.locator('dialog[open] [data-royal-video-close]').click();
    await page.locator('[data-royal-video-open]').nth(1).click();
    await expect(page.locator('dialog[open]')).toHaveCount(1);
});

test('expired pass gets the same limited preview as a guest', async ({ page }) => {
    await signIn(page, 'royal-expired');
    const video = await openVideo(page);
    expect(await video.evaluate((node) => node.duration)).toBeLessThanOrEqual(15.1);
    await expect(video).toHaveAttribute('data-preview', 'true');
    await expect(page.locator('dialog[open] .royal-unlock-link')).toBeVisible();
});

test('gallery loads only the chosen preview on intent and releases it on close', async ({ page }) => {
    await page.goto('/royals');
    const videos = page.locator('[data-royal-video]');
    expect(await videos.evaluateAll((nodes) => nodes.every((node) => !node.hasAttribute('src')))).toBe(true);
    await page.locator('[data-royal-video-open]').first().hover();
    await expect.poll(() => videos.first().evaluate((node) => node.readyState)).toBeGreaterThanOrEqual(2);
    expect(await videos.nth(1).getAttribute('src')).toBeNull();
    await page.locator('[data-royal-video-open]').first().click();
    await expect(page.locator('dialog[open]')).toHaveCount(1);
    await page.keyboard.press('Escape');
    await expect(videos.first()).not.toHaveAttribute('src', /.+/);
});

test('a pending preview starts in the same dialog once the clip is ready', async ({ page }) => {
    let checks = 0;
    await page.route('**/royals/videos/*/playback.mp4', route => {
        if (route.request().method() === 'HEAD') checks++;
        if (checks >= 2) return route.continue();
        return route.fulfill({ status: 503, headers: { 'Retry-After': '1' } });
    });
    await page.goto('/royals');
    await page.locator('[data-royal-video-open]').first().press('Enter');
    const dialog = page.locator('dialog[open]');
    await expect(dialog.locator('[data-royal-video-message]')).toContainText('preparando');
    const video = dialog.locator('video');
    await expect.poll(() => video.evaluate(node => node.currentTime)).toBeGreaterThan(0);
    expect(await video.evaluate(node => node.duration)).toBeLessThanOrEqual(15.1);
    await expect(dialog.locator('[data-royal-video-error]')).toBeHidden();
    await expect(dialog.locator('[data-royal-video-message]')).toContainText('15 segundos');
    expect(checks).toBe(2);
});

test('closing a pending clip cancels retries and a permanent error stops immediately', async ({ page }) => {
    await page.clock.install();
    let checks = 0;
    let pending = true;
    await page.route('**/royals/videos/*/playback.mp4', route => {
        if (route.request().method() === 'HEAD') checks++;
        return route.fulfill(pending ? { status: 503, headers: { 'Retry-After': '5' } } : { status: 404 });
    });
    await page.goto('/royals');
    const trigger = page.locator('[data-royal-video-open]').first();
    await trigger.press('Enter');
    await expect.poll(() => checks).toBe(1);
    await page.keyboard.press('Escape');
    await expect(trigger).toBeFocused();
    await page.clock.fastForward(10000);
    await expect(page.locator('[data-royal-video]').first()).not.toHaveAttribute('src', /.+/);
    expect(checks).toBe(1);

    pending = false;
    await trigger.press('Enter');
    await expect(page.locator('dialog[open] [data-royal-video-error]')).toBeVisible();
    await expect(page.locator('dialog[open] [data-royal-video-message]')).toBeHidden();
    await page.clock.fastForward(10000);
    expect(checks).toBe(2);
});

test('each advertised Royal preview plays on the first request without a preparation retry', async ({ page }) => {
    const requests = [];
    page.on('response', response => {
        if (response.url().endsWith('/playback.mp4')) {
            requests.push([response.request().method(), response.status()]);
        }
    });

    await page.goto('/royals');
    const cards = page.locator('.royal-video-card').filter({ has: page.locator('video[data-preview="true"]') });
    expect(await cards.count()).toBeGreaterThanOrEqual(3);
    for (const card of await cards.all()) {
        const preview = card.locator('video');
        await card.locator('[data-royal-video-open]').press('Enter');
        await expect.poll(() => preview.evaluate(video => video.currentTime)).toBeGreaterThan(0);
        expect(await preview.evaluate(video => video.duration)).toBeLessThanOrEqual(15);
        await expect(card.locator('[data-royal-video-error]')).toBeHidden();
        await page.keyboard.press('Escape');
        await expect(card.locator('dialog')).not.toBeVisible();
        // The close event restores focus asynchronously before the next Enter.
        await expect(preview).not.toHaveAttribute('src', /.+/);
    }
    expect(requests.length).toBeGreaterThanOrEqual(3);
    for (const [method, status] of requests) {
        expect(method).toBe('GET');
        expect([200, 206]).toContain(status);
    }
});
