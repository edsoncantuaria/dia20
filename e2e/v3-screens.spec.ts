import { test, expect } from '@playwright/test';
import { setTheme, assertNoHorizontalOverflow, runAxeStrict, loginAsDemo } from './helpers';

const v3Viewports = [
  { name: '1440', width: 1440, height: 900 },
  { name: '390', width: 390, height: 844 },
] as const;

for (const theme of ['light', 'dark'] as const) {
  for (const vp of v3Viewports) {
    test.describe(`novas telas v3 ${theme} ${vp.name}px`, () => {
      test.use({ viewport: { width: vp.width, height: vp.height } });

      test('financeiro, dasn, notas, documentos, relatórios e imposto sem overflow nem axe', async ({ page }) => {
        const consoleErrors: string[] = [];
        page.on('console', (msg) => {
          if (msg.type() === 'error') consoleErrors.push(msg.text());
        });

        await setTheme(page, theme);
        await loginAsDemo(page);

        const navLinks = [
          { label: 'Financeiro', heading: 'O que entrou e o que saiu.' },
          { label: 'DASN', heading: 'A declaração anual, sem correria.' },
        ];

        for (const item of navLinks) {
          await page.locator('header.topo nav').getByRole('link', { name: item.label, exact: true }).click();
          await page.waitForLoadState('networkidle');
          await expect(page.getByRole('heading', { name: item.heading })).toBeVisible();
          await assertNoHorizontalOverflow(page);
          await runAxeStrict(page, `${item.label} ${theme} ${vp.name}`);
          expect(await page.content()).not.toMatch(/1º de junho|1o de junho|primeiro de junho/i);
        }

        const maisItems = [
          { text: 'Notas fiscais', heading: 'Suas notas, registradas.' },
          { text: 'Documentos', heading: 'Os papéis do MEI, num só lugar.' },
          { text: 'Relatórios', heading: 'Os números, prontos pro contador.' },
          { text: 'Imposto de Renda', heading: 'O MEI também declara IRPF.' },
        ];

        for (const item of maisItems) {
          await page.locator('#menu-mais summary').click();
          await page.locator('#menu-mais .menu').getByRole('link', { name: new RegExp(item.text) }).click();
          await page.waitForLoadState('networkidle');
          await expect(page.getByRole('heading', { name: item.heading })).toBeVisible();
          await assertNoHorizontalOverflow(page);
          await runAxeStrict(page, `${item.text} ${theme} ${vp.name}`);
          expect(await page.content()).not.toMatch(/1º de junho|1o de junho|primeiro de junho/i);
        }

        expect(consoleErrors).toEqual([]);
      });
    });
  }
}

test.describe('interações v3 (financeiro, simulador, imposto)', () => {
  test.use({ viewport: { width: 1280, height: 900 } });

  test('simulador de crédito recalcula parcela na hora', async ({ page }) => {
    await setTheme(page, 'light');
    await page.goto('/simulador');
    await page.waitForLoadState('networkidle');

    await expect(page.locator('.valor-parc')).toContainText('R$ 469,61');
    await page.locator('#sim-parcelas').click();
    await page.getByRole('option', { name: '24x' }).click();
    await expect(page.locator('.valor-parc')).toContainText('R$ 261,07');
  });

  test('imposto de renda recalcula isenta x tributável e muda veredito', async ({ page }) => {
    await setTheme(page, 'light');
    await loginAsDemo(page);
    await page.locator('#menu-mais summary').click();
    await page.locator('#menu-mais .menu').getByRole('link', { name: /Imposto de Renda/ }).click();
    await page.waitForLoadState('networkidle');

    await page.locator('#ir-faturamento').fill('80000,00');
    await page.locator('#ir-despesas').fill('5000,00');
    await page.getByRole('button', { name: /Comércio · 8%/ }).click();

    await expect(page.locator('.veredito')).toContainText('Acima do limite de R$ 35.584,00');

    // Popover de confirmação da DASN abre e fecha com Esc
    const dasnBtn = page.getByRole('button', { name: 'Confirmar o prazo da DASN' });
    await dasnBtn.click();
    await expect(dasnBtn).toHaveAttribute('aria-expanded', 'true');
    await page.keyboard.press('Escape');
    await expect(dasnBtn).toHaveAttribute('aria-expanded', 'false');
  });

  test('financeiro registra despesa e remove pelo modal', async ({ page }) => {
    await setTheme(page, 'light');
    await loginAsDemo(page);
    await page.locator('header.topo nav').getByRole('link', { name: 'Financeiro', exact: true }).click();
    await page.waitForLoadState('networkidle');

    await page.getByRole('button', { name: 'Novo lançamento' }).click();
    await page.getByRole('button', { name: 'Despesa', exact: true }).click();
    await page.getByLabel('Descrição').fill('Despesa teste e2e');
    await page.getByLabel('Valor (R$)').fill('125,00');
    await page.getByRole('button', { name: 'Adicionar' }).click();

    await expect(page.getByRole('status').first()).toContainText('Despesa registrada.');
    await expect(page.getByText('Despesa teste e2e')).toBeVisible();

    const row = page.locator('tr', { hasText: 'Despesa teste e2e' });
    await row.getByRole('button', { name: 'Remover' }).click();
    const dialog = page.getByRole('dialog');
    await expect(dialog).toBeVisible();
    await dialog.getByRole('button', { name: 'Remover' }).click();

    await expect(page.getByRole('status').first()).toContainText('Despesa removida.');
  });
});
