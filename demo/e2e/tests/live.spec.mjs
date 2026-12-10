import { expect, test } from '@playwright/test';
import { acknowledgement, openDemo, save } from './demo.mjs';

test.describe('LiveComponent forms', () => {
    test('the conflict is spotted on the first re-render, and the save waits for the acknowledgement', async ({ page }) => {
        const { alice, bob, lastSave } = await openDemo(page, { live: true });

        await bob.getByLabel('Prix', { exact: true }).fill('99,00');
        await save(bob);
        await expect(bob.getByText('Enregistré.')).toBeVisible();
        await expect(lastSave).toContainText('Bob');

        // Leaving the field re-renders the component, which submits the form before anyone clicks Save.
        await alice.getByLabel('Nom', { exact: true }).fill('Clavier mécanique sans fil');
        await alice.getByLabel('Nom', { exact: true }).press('Tab');
        await expect(acknowledgement(alice)).toBeVisible();

        await save(alice);
        await expect(alice.getByText('Valeur actuelle : 99,00')).toBeVisible();
        await expect(lastSave).not.toContainText('Alice');

        await acknowledgement(alice).check();
        await save(alice);

        await expect(alice.getByText('Enregistré.')).toBeVisible();
        await expect(lastSave).toContainText('Alice');
    });

    test('without the protection, the re-render lets Alice put the old price back', async ({ page }) => {
        const { alice, bob, lastSave } = await openDemo(page, { live: true, protection: false });

        await bob.getByLabel('Prix', { exact: true }).fill('99,00');
        await save(bob);
        await expect(lastSave).toContainText('Bob');

        await alice.getByLabel('Nom', { exact: true }).fill('Clavier mécanique sans fil');
        await alice.getByLabel('Nom', { exact: true }).press('Tab');
        await save(alice);

        await expect(alice.getByText('Enregistré.')).toBeVisible();
        await expect(lastSave).toContainText('Alice');
    });

    test('tags added and removed in the component are saved without conflict', async ({ page }) => {
        const { alice, lastSave } = await openDemo(page, { live: true });

        await alice.getByRole('button', { name: 'Retirer' }).first().click();
        await expect(alice.locator('input[name="product[tags][0]"]')).toHaveCount(0);
        await alice.getByRole('button', { name: 'Ajouter un tag' }).click();
        await alice.locator('input[name="product[tags][2]"]').fill('sans-fil');
        await save(alice);

        await expect(alice.getByText('Enregistré.')).toBeVisible();
        await expect(lastSave).toContainText('rétroéclairé, sans-fil');
    });
});
