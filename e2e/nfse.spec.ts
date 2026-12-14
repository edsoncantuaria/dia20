import { expect, test } from '@playwright/test';
import path from 'node:path';
import { assertNoHorizontalOverflow, loginAsDemo, runAxe } from './helpers';

test.describe('organizador de NFS-e', () => {
  test('upload de XML organiza, detalha e busca', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await loginAsDemo(page);

    await page.getByText('Mais ▾').click();
    await page.getByRole('link', { name: /Notas fiscais/ }).click();
    await expect(page.getByRole('heading', { name: 'Notas fiscais, organizadas.' })).toBeVisible();

    await page.locator('#nfse-xml').setInputFiles(path.join(process.cwd(), 'fixtures/nfse/nacional-valida.xml'));
    await page.getByRole('button', { name: 'Organizar XML' }).click();

    await expect(page.getByRole('heading', { name: /NFS-e 42/ })).toBeVisible();
    await expect(page.getByText('Padaria do Cedro LTDA')).toBeVisible();
    await expect(page.getByText('11.222.333/0001-81', { exact: true })).toBeVisible();
    await expect(page.getByText('R$ 30,00')).toBeVisible();
    await assertNoHorizontalOverflow(page);
    await page.waitForTimeout(700);
    await runAxe(page, 'detalhe NFS-e 1440');

    await page.getByRole('link', { name: 'Notas fiscais' }).first().click();
    await page.getByLabel('Buscar nota').fill('Cedro');
    await page.getByRole('button', { name: 'Filtrar' }).click();
    await expect(page.getByRole('link', { name: /NFS-e 42/ })).toBeVisible();
    await expect(page.getByText('ISS somado: R$ 30,00')).toBeVisible();
  });

  test('XML inválido cai em revisar e completa no celular', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await loginAsDemo(page);

    await page.getByText('Mais ▾').click();
    await page.getByRole('link', { name: /Notas fiscais/ }).click();

    await page.locator('#nfse-xml').setInputFiles(path.join(process.cwd(), 'fixtures/nfse/invalida.xml'));
    await page.getByRole('button', { name: 'Organizar XML' }).click();

    await expect(page.getByText('XML em revisar.')).toBeVisible();
    await page.getByLabel('Número da nota').fill('999');
    await page.getByLabel('Competência').fill('2026-06-01');
    await page.getByLabel('Valor do serviço (R$)').fill('1.500,00');
    await page.getByLabel('ISS (R$)').fill('30,00');
    await page.getByRole('button', { name: 'Organizar nota' }).click();

    await expect(page.getByRole('heading', { name: /NFS-e 999/ })).toBeVisible();
    await expect(page.getByText('Organizada').first()).toBeVisible();
    await assertNoHorizontalOverflow(page);
    await page.waitForTimeout(700);
    await runAxe(page, 'detalhe NFS-e 390');
  });
});
