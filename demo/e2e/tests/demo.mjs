import { expect } from '@playwright/test';

/**
 * Opens the demo page with both editors, after putting the product back to its starting point.
 *
 * @param {import('@playwright/test').Page} page
 * @param {{protection?: boolean, live?: boolean}} options
 */
export async function openDemo(page, { protection = true, live = false } = {}) {
    await page.goto(`/?protection=${protection ? 1 : 0}&live=${live ? 1 : 0}`);
    await page.getByRole('button', { name: 'Réinitialiser la démo' }).click();
    await page.waitForURL(/protection=/);

    const demo = {
        alice: page.frameLocator('iframe[name=alice]'),
        bob: page.frameLocator('iframe[name=bob]'),
        lastSave: page.frameLocator('iframe[name=history]').locator('tbody tr').first(),
    };
    await expect(demo.alice.getByRole('button', { name: 'Enregistrer' })).toBeVisible();
    await expect(demo.bob.getByRole('button', { name: 'Enregistrer' })).toBeVisible();

    return demo;
}

/**
 * @param {import('@playwright/test').FrameLocator} editor
 */
export async function save(editor) {
    await editor.getByRole('button', { name: 'Enregistrer' }).click();
}

export const acknowledgement = (editor) => editor.getByLabel('J’ai pris connaissance de ces changements', { exact: false });
