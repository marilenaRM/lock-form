import { expect, test } from '@playwright/test';
import { acknowledgement, openDemo, save } from './demo.mjs';

test.describe('Classic forms', () => {
    test('without the protection, Alice silently puts the old price back', async ({ page }) => {
        const { alice, bob, lastSave } = await openDemo(page, { protection: false });

        await bob.getByLabel('Prix', { exact: true }).fill('99,00');
        await save(bob);
        await expect(bob.getByText('Enregistré.')).toBeVisible();

        await alice.getByLabel('Nom', { exact: true }).fill('Clavier mécanique sans fil');
        await save(alice);

        await expect(alice.getByText('Enregistré.')).toBeVisible();
        await expect(lastSave).toContainText('Alice');
        await expect(lastSave).toContainText('89.90');
    });

    test('with the protection, Alice is told what Bob changed and saves only once she acknowledges it', async ({ page }) => {
        const { alice, bob, lastSave } = await openDemo(page);

        await bob.getByLabel('Prix', { exact: true }).fill('99,00');
        await save(bob);
        await expect(bob.getByText('Enregistré.')).toBeVisible();

        await alice.getByLabel('Nom', { exact: true }).fill('Clavier mécanique sans fil');
        await save(alice);

        await expect(alice.getByText('Valeur actuelle : 99,00')).toBeVisible();
        await expect(alice.getByLabel('Nom', { exact: true })).toHaveValue('Clavier mécanique sans fil');
        await expect(lastSave).toContainText('Bob');

        await save(alice);
        await expect(alice.getByText('Valeur actuelle : 99,00')).toBeVisible();
        await expect(lastSave).not.toContainText('Alice');

        await acknowledgement(alice).check();
        await save(alice);

        await expect(alice.getByText('Enregistré.')).toBeVisible();
        await expect(lastSave).toContainText('Alice');
    });

    test('once refused, taking Bob’s price saves without acknowledging', async ({ page }) => {
        const { alice, bob, lastSave } = await openDemo(page);

        await bob.getByLabel('Prix', { exact: true }).fill('99,00');
        await save(bob);
        await expect(bob.getByText('Enregistré.')).toBeVisible();

        await alice.getByLabel('Nom', { exact: true }).fill('Clavier mécanique sans fil');
        await save(alice);
        await expect(alice.getByText('Valeur actuelle : 99,00')).toBeVisible();

        await alice.getByLabel('Prix', { exact: true }).fill('99,00');
        await save(alice);

        await expect(alice.getByText('Enregistré.')).toBeVisible();
        await expect(lastSave).toContainText('Alice');
    });

    test('a stock adjusted by Bob is not a conflict for Alice', async ({ page }) => {
        const { alice, bob, lastSave } = await openDemo(page);

        await page.getByRole('link', { name: 'Ajuster plutôt le stock' }).last().click();
        await bob.getByLabel('Stock', { exact: true }).fill('3');
        await save(bob);
        await expect(bob.getByText('Enregistré.')).toBeVisible();

        await alice.getByLabel('Nom', { exact: true }).fill('Clavier mécanique sans fil');
        await save(alice);

        await expect(alice.getByText('Enregistré.')).toBeVisible();
        await expect(lastSave).toContainText('Alice');
    });

    test('a tag added by Bob is reported on Alice’s tag list', async ({ page }) => {
        const { alice, bob } = await openDemo(page);

        await bob.getByRole('button', { name: 'Ajouter un tag' }).click();
        await bob.locator('[data-tags-list] li').last().locator('input').fill('sans-fil');
        await save(bob);
        await expect(bob.getByText('Enregistré.')).toBeVisible();

        await alice.getByLabel('Nom', { exact: true }).fill('Clavier mécanique sans fil');
        await save(alice);

        await expect(alice.getByText('des éléments ont été ajoutés ou supprimés par quelqu’un d’autre')).toBeVisible();
    });
});
