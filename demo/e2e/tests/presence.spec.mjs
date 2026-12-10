import { expect, test } from '@playwright/test';
import { openDemo } from './demo.mjs';

// presence.js beats every 15 seconds: whoever beat first only hears about the other at the next beat.
const beat = { timeout: 20_000 };

test.describe('Presence indicator', () => {
    for (const live of [false, true]) {
        test(`Alice and Bob are told about each other, until one leaves${live ? ' (LiveComponent)' : ''}`, async ({ page }) => {
            const { alice, bob } = await openDemo(page, { live });

            await expect(alice.locator('.concurrency-presence')).toHaveText('Bob modifie aussi cette fiche.', beat);
            await expect(bob.locator('.concurrency-presence')).toHaveText('Alice modifie aussi cette fiche.', beat);

            if (live) {
                // A re-render of the component keeps the banner above the form.
                await alice.getByLabel('Nom', { exact: true }).fill('Clavier mécanique sans fil');
                await alice.getByLabel('Nom', { exact: true }).press('Tab');
                await expect(alice.locator('.concurrency-presence')).toHaveText('Bob modifie aussi cette fiche.');
            }

            // Alice leaves the product form for the stock one: her tab says goodbye at once.
            await page.getByRole('link', { name: 'Ajuster plutôt le stock' }).first().click();
            await expect(alice.getByLabel('Stock', { exact: true })).toBeVisible();

            await expect(bob.locator('.concurrency-presence')).toHaveCount(0, beat);
        });
    }
});
