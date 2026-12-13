import { test, expect } from '@playwright/test';
import { setTheme, assertNoHorizontalOverflow, runAxeStrict } from './helpers';

function generateValidCnpj(): string {
  const seed = String(Date.now()).slice(-8);
  const base = (`42${seed}0001`).slice(0, 12).split('').map(Number);
  const w1 = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
  const s1 = base.reduce((acc, d, i) => acc + d * w1[i], 0);
  const r1 = s1 % 11;
  base.push(r1 < 2 ? 0 : 11 - r1);

  const w2 = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
  const s2 = base.reduce((acc, d, i) => acc + d * w2[i], 0);
  const r2 = s2 % 11;
  base.push(r2 < 2 ? 0 : 11 - r2);

  return base.join('');
}

test.describe('parcelamento de DAS em atraso', () => {
  test('lista 6 DAS atrasados, soma R$ 492,30, recalcula parcelas e passa axe + 360px sem overflow', async ({ page }) => {
    const consoleErrors: string[] = [];
    page.on('console', (msg) => {
      if (msg.type() === 'error') consoleErrors.push(msg.text());
    });

    await setTheme(page, 'light');
    await page.setViewportSize({ width: 1440, height: 900 });

    const email = `parcelamento-${Date.now()}@dia20.example`;
    await page.goto('/registro');
    await page.getByLabel('Nome').fill('Teste Parcelamento');
    await page.getByLabel('E-mail').fill(email);
    await page.getByLabel('Senha', { exact: true }).fill('senha-parcelamento-1234');
    await page.getByLabel('Confirmar senha').fill('senha-parcelamento-1234');
    await page.getByRole('button', { name: /Criar conta/ }).click();
    await page.waitForURL(/\/onboarding/);

    await page.getByLabel(/Nome do negócio/).fill('Oficina Parcelamento');
    await page.getByLabel(/CNPJ/).fill(generateValidCnpj());
    await page.getByLabel(/Data de abertura/).fill('2026-01-10');
    await page.getByRole('button', { name: 'Atividade' }).click();
    await page.getByRole('option', { name: 'Comércio ou indústria' }).click();
    await page.getByRole('button', { name: 'Salvar e ver prazos' }).click();
    await page.waitForURL(/\/ano\/2026/);
    await page.waitForLoadState('networkidle');

    // Marca os 4 primeiros vencimentos (competências 2026-01 a 2026-04) como pagos,
    // deixando 6 DAS atrasados (2026-05 a 2026-10) = R$ 492,30.
    for (const monthLabel of ['Fevereiro', 'Março', 'Abril', 'Maio']) {
      const row = page.locator('tbody tr', { hasText: monthLabel }).first();
      await row.getByRole('button', { name: 'Marcar como pago' }).click();
      const dialog = page.getByRole('dialog');
      await expect(dialog).toBeVisible();
      await dialog.getByRole('button', { name: 'Confirmar pagamento' }).click();
      await page.waitForLoadState('networkidle');
    }

    await expect(page.locator('.resumo-linha')).toContainText('6 atrasados — ver como parcelar');
    await page.locator('.resumo-linha a', { hasText: 'ver como parcelar' }).click();
    await page.waitForURL(/\/negocio\/\d+\/parcelamento/);
    await page.waitForLoadState('networkidle');

    await expect(page.getByRole('heading', { name: 'Parcelamento de DAS em atraso.' })).toBeVisible();
    await expect(page.getByText('Maio de 2026')).toBeVisible();
    await expect(page.getByText('Outubro de 2026')).toBeVisible();
    await expect(page.locator('.sim-grid')).toContainText('R$ 492,30');

    // Simulador: padrão 9x (R$ 54,70), troca para 6x (R$ 82,05) e 3x (R$ 164,10)
    await expect(page.locator('.valor-parc')).toContainText('R$ 54,70');
    await page.locator('#parc-numero').click();
    await page.getByRole('option', { name: /6x de/ }).click();
    await expect(page.locator('.valor-parc')).toContainText('R$ 82,05');
    await page.locator('#parc-numero').click();
    await page.getByRole('option', { name: /3x de/ }).click();
    await expect(page.locator('.valor-parc')).toContainText('R$ 164,10');

    await assertNoHorizontalOverflow(page);
    await runAxeStrict(page, 'parcelamento light 1440');

    await page.setViewportSize({ width: 360, height: 800 });
    await page.waitForTimeout(150);
    await assertNoHorizontalOverflow(page);
    await runAxeStrict(page, 'parcelamento light 360');

    expect(consoleErrors).toEqual([]);
  });
});
