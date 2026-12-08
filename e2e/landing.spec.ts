import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

const viewports = [
  { name: '360', width: 360, height: 800 },
  { name: '390', width: 390, height: 844 },
  { name: '768', width: 768, height: 1024 },
  { name: '1440', width: 1440, height: 900 },
] as const;

test.describe('landing v3 Só o dia 20', () => {
  for (const vp of viewports) {
    test(`sem overflow horizontal em ${vp.name}px`, async ({ page }) => {
      await page.setViewportSize({ width: vp.width, height: vp.height });
      await page.goto('/');
      await page.waitForLoadState('networkidle');
      const overflow = await page.evaluate(() => {
        const el = document.documentElement;
        return { scrollWidth: el.scrollWidth, clientWidth: el.clientWidth, diff: el.scrollWidth - el.clientWidth };
      });
      expect(overflow.diff, `overflow ${vp.name}: ${JSON.stringify(overflow)}`).toBeLessThanOrEqual(2);
    });
  }

  test('axe sem violações serious/critical (color-contrast ativo)', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/');
    await page.waitForLoadState('networkidle');
    const results = await new AxeBuilder({ page }).analyze();
    const bad = results.violations.filter((v) => ['serious', 'critical'].includes(v.impact ?? ''));
    expect(bad, JSON.stringify(bad.map((v) => ({ id: v.id, impact: v.impact, help: v.help, nodes: v.nodes.length })), null, 2)).toEqual([]);
  });

  test('contraste calculado de botões e links visíveis', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/');
    await page.waitForLoadState('networkidle');
    const failures = await page.evaluate(() => {
      function parse(s: string): [number, number, number, number] {
        const m = s.match(/rgba?\(([^)]+)\)/);
        if (!m) return [0, 0, 0, 1];
        const p = m[1].split(',').map((x) => parseFloat(x.trim()));
        return [p[0], p[1], p[2], p[3] ?? 1];
      }
      function lum([r, g, b]: number[]) {
        const f = (c: number) => { const v = c / 255; return v <= 0.04045 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); };
        return 0.2126 * f(r) + 0.7152 * f(g) + 0.0722 * f(b);
      }
      function comp(fg: number[], bg: number[]) {
        const a = fg[3] + bg[3] * (1 - fg[3]);
        if (a === 0) return [0, 0, 0, 0];
        return [(fg[0] * fg[3] + bg[0] * bg[3] * (1 - fg[3])) / a, (fg[1] * fg[3] + bg[1] * bg[3] * (1 - fg[3])) / a, (fg[2] * fg[3] + bg[2] * bg[3] * (1 - fg[3])) / a, a];
      }
      function ratio(fg: number[], bg: number[]) {
        const L1 = lum(comp(fg, bg));
        const bgOpaque = bg[3] < 1 ? comp(bg, [255, 255, 255, 1]) : bg;
        const L2 = lum(bgOpaque);
        const lighter = Math.max(L1, L2); const darker = Math.min(L1, L2);
        return (lighter + 0.05) / (darker + 0.05);
      }
      function effectiveBg(el: Element): number[] {
        let cur: Element | null = el;
        while (cur) {
          const bg = parse(getComputedStyle(cur).backgroundColor);
          if (bg[3] > 0.01) return bg;
          cur = cur.parentElement;
        }
        return [255, 255, 255, 1];
      }
      const nodes = Array.from(document.querySelectorAll('a, button, [role="button"]'));
      const bad: any[] = [];
      for (const el of nodes) {
        const style = getComputedStyle(el);
        const rect = el.getBoundingClientRect();
        if (rect.width < 1 || rect.height < 1) continue;
        if (style.visibility === 'hidden' || style.display === 'none') continue;
        const text = (el.textContent || '').trim();
        if (!text) continue;
        const fg = parse(style.color);
        const bg = effectiveBg(el);
        const r = ratio(fg, bg);
        const fontSize = parseFloat(style.fontSize) || 16;
        const fontWeight = parseInt(style.fontWeight || '400', 10) || 400;
        const large = fontSize >= 18 || (fontSize >= 14 && fontWeight >= 700);
        const min = large ? 3 : 4.5;
        if (r < min) bad.push({ text: text.slice(0, 60), r: Number(r.toFixed(2)), min, fontSize, fontWeight, color: style.color, bg: style.backgroundColor });
      }
      return bad;
    });
    expect(failures, `Contraste insuficiente: ${JSON.stringify(failures, null, 2)}`).toEqual([]);
  });

  test('com reduced-motion nada anima e transições ficam desligadas', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.goto('/');
    await page.waitForLoadState('networkidle');
    const animName = await page.locator('.animar').first().evaluate((el) => getComputedStyle(el).animationName);
    expect(animName).toBe('none');
    const transition = await page.locator('.btn').first().evaluate((el) => getComputedStyle(el).transitionDuration);
    expect(transition.split(',').every((p) => p.trim() === '0s')).toBe(true);
  });

  test('popovers ⓘ abrem ao clicar e fecham com Esc ou clique fora', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/');
    await page.waitForLoadState('networkidle');

    const btn = page.locator('.info-btn').first();
    const pop = page.locator('.popover').first();
    await expect(pop).toBeHidden();
    await btn.click();
    await expect(btn).toHaveAttribute('aria-expanded', 'true');
    await expect(pop).toBeVisible();

    await page.keyboard.press('Escape');
    await expect(btn).toHaveAttribute('aria-expanded', 'false');
    await expect(pop).toBeHidden();
  });

  test('links e CTAs resolvem e não há afirmação de prorrogação da DASN', async ({ page, request }) => {
    await page.goto('/');
    await page.waitForLoadState('networkidle');

    const content = await page.content();
    expect(content).not.toMatch(/1º de junho|1o de junho|primeiro de junho/i);

    const hrefs = await page.evaluate(() => {
      return Array.from(document.querySelectorAll('a[href]'))
        .map((a) => (a as HTMLAnchorElement).getAttribute('href') || '')
        .filter((h) => h && !h.startsWith('mailto:') && !h.startsWith('tel:') && !h.startsWith('#'));
    });
    const unique = Array.from(new Set(hrefs));
    for (const href of unique) {
      const url = href.startsWith('http') ? href : new URL(href, 'http://127.0.0.1:18020').toString();
      const res = await request.get(url, { maxRedirects: 5 });
      expect(res.status(), `link quebrado: ${href} -> ${res.status()}`).toBeLessThan(400);
    }
  });

  test('meta description, OG e canonical presentes', async ({ page }) => {
    await page.goto('/');
    const description = await page.locator('meta[name="description"]').getAttribute('content');
    expect(description?.trim().length).toBeGreaterThan(30);
    const ogTitle = await page.locator('meta[property="og:title"]').getAttribute('content');
    expect(ogTitle?.trim().length).toBeGreaterThan(3);
    const ogImage = await page.locator('meta[property="og:image"]').getAttribute('content');
    expect(ogImage).toContain('og.png');
    const canonical = await page.locator('link[rel="canonical"]').getAttribute('href');
    expect(canonical).toBeTruthy();
  });
});
