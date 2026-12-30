import { expect, Page } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

export const viewports = [
  { name: '1440', width: 1440, height: 900 },
  { name: '768', width: 768, height: 1024 },
  { name: '360', width: 360, height: 800 },
] as const;

export async function setTheme(page: Page, theme: 'light' | 'dark') {
  await page.addInitScript((t) => {
    try { localStorage.setItem('dia20-theme', t); } catch {}
  }, theme);
}

export async function assertNoHorizontalOverflow(page: Page) {
  const overflow = await page.evaluate(() => {
    const el = document.documentElement;
    return { scrollWidth: el.scrollWidth, clientWidth: el.clientWidth, diff: el.scrollWidth - el.clientWidth };
  });
  expect(overflow.diff, `overflow horizontal: scrollWidth=${overflow.scrollWidth} clientWidth=${overflow.clientWidth}`).toBeLessThanOrEqual(2);
}

export async function runAxe(page: Page, context: string) {
  const results = await new AxeBuilder({ page }).analyze();
  const serious = results.violations.filter((v) => ['serious', 'critical', 'moderate'].includes(v.impact ?? ''));
  expect(serious, `Axe violações (${context}): ${JSON.stringify(serious.map(v => ({ id: v.id, impact: v.impact, nodes: v.nodes.length, help: v.help })), null, 2)}`).toEqual([]);
}

export async function runAxeStrict(page: Page, context: string) {
  const results = await new AxeBuilder({ page }).analyze();
  const bad = results.violations.filter((v) => ['serious', 'critical', 'moderate'].includes(v.impact ?? ''));
  expect(bad, `Axe violações (${context}): ${JSON.stringify(bad.map(v => ({ id: v.id, impact: v.impact, nodes: v.nodes.length, help: v.help })), null, 2)}`).toEqual([]);
}

export async function loginAsDemo(page: Page) {
  await page.goto('/entrar');
  await page.getByLabel('E-mail').fill('demo@dia20.example');
  await page.getByLabel('Senha').fill('senha-demo-1234');
  await page.getByRole('button', { name: 'Entrar' }).click();
  await page.waitForURL(/\/ano\/\d{4}/);
}

/** Navega pela área logada: sidebar no desktop; barra inferior (com "Mais") no celular. */
export async function navTo(page: Page, name: string) {
  const sidebar = page.locator('.lateral-nav');
  if (await sidebar.isVisible()) {
    await sidebar.getByRole('link', { name, exact: true }).click();
    return;
  }
  const bar = page.locator('.barra-inferior');
  const direct = bar.getByRole('link', { name, exact: true });
  if (await direct.isVisible()) {
    await direct.click();
    return;
  }
  await bar.locator('summary').click();
  await bar.getByRole('link', { name, exact: true }).click();
}
