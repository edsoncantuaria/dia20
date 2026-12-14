import { expect, test } from '@playwright/test';
import { assertNoHorizontalOverflow, loginAsDemo, runAxe } from './helpers';

test.describe('consulta de CNPJ', () => {
  test('tela abre, mascara e rejeita dígito inválido sem rede', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await loginAsDemo(page);

    await page.getByText('Mais ▾').click();
    await page.getByRole('link', { name: /Consulta CNPJ/ }).click();
    await expect(page.getByRole('heading', { name: 'Cliente ou fornecedor, conferido.' })).toBeVisible();
    await expect(page.getByText('Nenhuma consulta nesta sessão ainda.')).toBeVisible();

    await page.getByLabel('CNPJ', { exact: true }).fill('11222333000182');
    await expect(page.getByLabel('CNPJ', { exact: true })).toHaveValue('11.222.333/0001-82');
    await page.getByRole('button', { name: 'Consultar CNPJ' }).click();
    await expect(page.getByText(/O CNPJ informado é inválido/)).toBeVisible();

    await assertNoHorizontalOverflow(page);
    await page.waitForTimeout(700);
    await runAxe(page, 'consulta CNPJ 1440');
  });

  test('consulta cabe no celular', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await loginAsDemo(page);

    await page.getByText('Mais ▾').click();
    await page.getByRole('link', { name: /Consulta CNPJ/ }).click();
    await expect(page.getByRole('button', { name: 'Consultar CNPJ' })).toBeVisible();
    await assertNoHorizontalOverflow(page);
    await page.waitForTimeout(700);
    await runAxe(page, 'consulta CNPJ 390');
  });
});
