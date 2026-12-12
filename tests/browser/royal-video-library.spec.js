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
