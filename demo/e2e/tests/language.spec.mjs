import { expect, test } from '@playwright/test';
import { openDemo } from './demo.mjs';

test('the language switch applies to both editors and to the conflict messages', async ({ page }) => {
    await openDemo(page);

    await page.getByRole('link', { name: 'English' }).click();
    await page.getByRole('button', { name: 'Reset the demo' }).click();

    const alice = page.frameLocator('iframe[name=alice]');
    const bob = page.frameLocator('iframe[name=bob]');

    await bob.getByLabel('Price', { exact: true }).fill('99.00');
    await bob.getByRole('button', { name: 'Save' }).click();
    await expect(bob.getByText('Saved.')).toBeVisible();

    await alice.getByLabel('Name', { exact: true }).fill('Wireless mechanical keyboard');
    await alice.getByRole('button', { name: 'Save' }).click();

    await expect(alice.getByText('Current value: 99.00')).toBeVisible();
});
