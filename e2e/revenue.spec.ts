import { test, expect } from '@playwright/test';
import { viewports, setTheme, assertNoHorizontalOverflow, runAxeStrict, loginAsDemo } from './helpers';

for (const theme of ['light', 'dark'] as const) {
  for (const vp of viewports) {
    test.describe(`faturamento ${theme} ${vp.name}px`, () => {
      test.use({ viewport: { width: vp.width, height: vp.height } });

      test('sem overflow e sem violações axe', async ({ page }) => {
        await setTheme(page, theme);
        await loginAsDemo(page);
        await page.getByRole('link', { name: 'Ver faturamento' }).click();
        await page.waitForLoadState('networkidle');
        await expect(page.getByRole('heading', { name: /Faturamento de \d{4}/ })).toBeVisible();
        await assertNoHorizontalOverflow(page);
        await runAxeStrict(page, `faturamento ${theme} ${vp.name}`);
      });
    });
  }
}

test.describe('fluxos de faturamento e CNPJ', () => {
  test.use({ viewport: { width: 1280, height: 900 } });

  test('adicionar receita, ver acumulado mudar e excluir pelo modal', async ({ page }) => {
    await setTheme(page, 'light');
    await loginAsDemo(page);
    await page.getByRole('link', { name: 'Ver faturamento' }).click();
    await page.waitForLoadState('networkidle');

    const total = page.locator('text=Receita bruta no ano').locator('..').locator('.mono').first();
    await expect(total).toContainText('R$ 24.000,00');

    await page.getByRole('button', { name: 'Nova receita' }).click();
    await page.getByLabel('Data do recebimento *').fill('2026-07-10');
    await page.getByLabel('Valor recebido *').fill('100000');
    await expect(page.getByLabel('Valor recebido *')).toHaveValue(/R\$\s?1\.000,00/);
    await page.getByRole('button', { name: 'Atividade' }).click();
    await page.getByRole('option', { name: 'Serviços' }).click();
    await page.getByRole('button', { name: 'Documento fiscal' }).click();
    await page.getByRole('option', { name: 'Com nota' }).click();
    await page.getByLabel('Número da nota (opcional)').fill('NF-100');
    await page.getByLabel('CPF ou CNPJ do cliente (opcional)').fill('52998224725');
    await page.locator('#note').fill('Serviço de teste');
    await page.getByRole('button', { name: 'Registrar receita' }).click();

    await expect(page.getByRole('status').first()).toContainText('Receita registrada.');
    await expect(page.locator('text=Receita bruta no ano').locator('..').locator('.mono').first()).toContainText('R$ 25.000,00');

    await page.locator('.ledger-table-wrap').getByRole('button', { name: 'Remover' }).first().click();
    const dialog = page.getByRole('dialog');
    await expect(dialog).toBeVisible();
    await expect(dialog.getByText('Essa ação não pode ser desfeita.')).toBeVisible();
    await dialog.getByRole('button', { name: 'Remover receita' }).click();

    await expect(page.getByRole('status').first()).toContainText('Receita removida.');
    await expect(page.locator('text=Receita bruta no ano').locator('..').locator('.mono').first()).toContainText('R$ 24.000,00');
  });

  test('onboarding consulta CNPJ e preenche o nome', async ({ page }) => {
    const email = `cnpj-${Date.now()}@dia20.example`;

    await page.goto('/registro');
    await page.getByLabel('Nome').fill('Teste CNPJ');
    await page.getByLabel('E-mail').fill(email);
    await page.getByLabel('Senha', { exact: true }).fill('senha-teste-1234');
    await page.getByLabel('Confirmar senha').fill('senha-teste-1234');
    await page.getByRole('button', { name: /Criar conta/ }).click();
    await page.waitForURL(/\/onboarding/);

    await page.route('**/consulta/cnpj/*', async (route) => {
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          cnpj: '11.222.333/0001-81',
          razao_social: 'PADARIA DO CEDRO LTDA',
          nome_fantasia: 'Padaria do Cedro',
          situacao: 'ATIVA',
          municipio: 'NITEROI',
          uf: 'RJ',
          logradouro: 'RUA DAS FLORES',
        }),
      });
    });

    await page.getByLabel('CNPJ *').fill('11222333000181');
    const buscar = page.getByRole('button', { name: 'Buscar CNPJ' });
    await expect(buscar).toBeVisible();
    await buscar.click();

    await expect(page.getByText('PADARIA DO CEDRO LTDA — situação ativa — NITEROI/RJ')).toBeVisible();
    await expect(page.getByLabel('Nome do negócio *')).toHaveValue('Padaria do Cedro');
  });
});
