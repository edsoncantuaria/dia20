import { test, expect } from '@playwright/test';
import { viewports, setTheme, assertNoHorizontalOverflow, runAxeStrict, loginAsDemo } from './helpers';

const pages = [
  { name: 'landing', path: '/', public: true },
  { name: 'simulador', path: '/simulador', public: true },
  { name: 'login', path: '/entrar', public: true },
  { name: 'registro', path: '/registro', public: true },
  { name: 'recuperacao', path: '/esqueci-senha', public: true },
];

for (const theme of ['light', 'dark'] as const) {
  for (const vp of viewports) {
    test.describe(`${theme} ${vp.name}px`, () => {
      test.use({ viewport: { width: vp.width, height: vp.height } });

      for (const p of pages) {
        test(`${p.name} sem overflow e sem violações axe`, async ({ page }) => {
          await setTheme(page, theme);
          await page.goto(p.path);
          await page.waitForLoadState('networkidle');
          await assertNoHorizontalOverflow(page);
          await runAxeStrict(page, `${p.name} ${theme} ${vp.name}`);
        });
      }

      test('ano sem grade de calendário, sem overflow e sem violações axe', async ({ page }) => {
        await setTheme(page, theme);
        await loginAsDemo(page);
        await page.waitForLoadState('networkidle');
        await assertNoHorizontalOverflow(page);
        await runAxeStrict(page, `ano ${theme} ${vp.name}`);
        await expect(page.getByRole('heading', { name: /Ano \d{4}/ })).toBeVisible();
        expect(await page.locator('.cal-grid, .mini-cal').count()).toBe(0);
      });

      test('mês sem overflow e sem violações axe', async ({ page }) => {
        await setTheme(page, theme);
        await loginAsDemo(page);
        await page.goto('/ano/2026/6');
        await page.waitForLoadState('networkidle');
        await assertNoHorizontalOverflow(page);
        await runAxeStrict(page, `mês ${theme} ${vp.name}`);
        await expect(page.getByRole('heading', { name: /Junho de 2026/ })).toBeVisible();
      });

      test('conta sem overflow e sem violações axe', async ({ page }) => {
        await setTheme(page, theme);
        await loginAsDemo(page);
        await page.goto('/conta');
        await page.waitForLoadState('networkidle');
        await assertNoHorizontalOverflow(page);
        await runAxeStrict(page, `conta ${theme} ${vp.name}`);
        await expect(page.getByRole('heading', { name: 'Sua conta' })).toBeVisible();
      });

      test('modal aberto sem violações axe', async ({ page }) => {
        await setTheme(page, theme);
        await loginAsDemo(page);
        await page.goto('/ano/2026/12');
        await page.waitForLoadState('networkidle');
        const mark = page.getByRole('button', { name: 'Marcar como pago' }).first();
        await expect(mark).toBeVisible();
        await mark.click();
        const dialog = page.getByRole('dialog');
        await expect(dialog).toBeVisible();
        await expect(page.getByRole('heading', { name: /DAS-MEI|DASN-SIMEI/ })).toBeVisible();
        await assertNoHorizontalOverflow(page);
        await runAxeStrict(page, `modal ${theme} ${vp.name}`);
      });
    });
  }
}
