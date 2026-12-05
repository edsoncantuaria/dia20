import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

const viewports = [
  { name: '360', width: 360, height: 800 },
  { name: '768', width: 768, height: 1024 },
  { name: '1440', width: 1440, height: 900 },
] as const;

function parseColor(value: string): [number, number, number, number] {
  const m = value.match(/rgba?\(([^)]+)\)/);
  if (!m) return [0, 0, 0, 1];
  const parts = m[1].split(',').map((p) => p.trim());
  const [r, g, b, a] = [Number(parts[0]), Number(parts[1]), Number(parts[2]), parts[3] === undefined ? 1 : Number(parts[3])];
  return [r, g, b, isNaN(a) ? 1 : a];
}
function srgbToLin(c: number) {
  const v = c / 255;
  return v <= 0.04045 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
}
function luminance([r, g, b]: [number, number, number, number]) {
  return 0.2126 * srgbToLin(r) + 0.7152 * srgbToLin(g) + 0.0722 * srgbToLin(b);
}
function composite(fg: [number, number, number, number], bg: [number, number, number, number]): [number, number, number, number] {
  const a = fg[3] + bg[3] * (1 - fg[3]);
  if (a === 0) return [0, 0, 0, 0];
  const r = (fg[0] * fg[3] + bg[0] * bg[3] * (1 - fg[3])) / a;
  const g = (fg[1] * fg[3] + bg[1] * bg[3] * (1 - fg[3])) / a;
  const b = (fg[2] * fg[3] + bg[2] * bg[3] * (1 - fg[3])) / a;
  return [r, g, b, a];
}
function contrastRatio(fg: [number, number, number, number], bg: [number, number, number, number]) {
  const L1 = luminance(composite(fg, bg));
  const L2 = luminance(bg[3] < 1 ? composite(bg, [255, 255, 255, 1]) : bg);
  const lighter = Math.max(L1, L2);
  const darker = Math.min(L1, L2);
  return (lighter + 0.05) / (darker + 0.05);
}

test.describe('landing de venda', () => {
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
      function lum([r,g,b]: number[]) {
        const f = (c: number) => { const v = c/255; return v <= 0.04045 ? v/12.92 : Math.pow((v+0.055)/1.055,2.4); };
        return 0.2126*f(r)+0.7152*f(g)+0.0722*f(b);
      }
      function comp(fg: number[], bg: number[]) {
        const a = fg[3] + bg[3]*(1-fg[3]);
        if (a===0) return [0,0,0,0];
        return [(fg[0]*fg[3]+bg[0]*bg[3]*(1-fg[3]))/a,(fg[1]*fg[3]+bg[1]*bg[3]*(1-fg[3]))/a,(fg[2]*fg[3]+bg[2]*bg[3]*(1-fg[3]))/a,a];
      }
      function ratio(fg: number[], bg: number[]) {
        const L1 = lum(comp(fg,bg));
        const bgOpaque = bg[3] < 1 ? comp(bg,[255,255,255,1]) : bg;
        const L2 = lum(bgOpaque);
        const lighter = Math.max(L1,L2); const darker = Math.min(L1,L2);
        return (lighter+0.05)/(darker+0.05);
      }
      function effectiveBg(el: Element): number[] {
        let cur: Element | null = el;
        while (cur) {
          const bg = parse(getComputedStyle(cur).backgroundColor);
          if (bg[3] > 0.01) return bg;
          cur = cur.parentElement;
        }
        return [255,255,255,1];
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
        // 4.5:1 for normal text, 3:1 for large/bold-ish big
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

  test('com reduced-motion nada anima e a assinatura não ganha classe de animação', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.goto('/');
    await page.waitForLoadState('networkidle');
    await page.locator('[data-signature="calendar"]').scrollIntoViewIfNeeded();
    await page.waitForTimeout(300);
    const animated = await page.locator('[data-signature="calendar"].is-animated').count();
    expect(animated).toBe(0);
    const barAnimated = await page.locator('[data-signature-bar].is-animated').count();
    expect(barAnimated).toBe(0);
    const stampOpacity = await page.locator('[data-demo-stamp]').first().evaluate((el) => getComputedStyle(el).opacity);
    expect(Number(stampOpacity)).toBeGreaterThan(0.9);
    const transition = await page.locator('.reveal-on-scroll').first().evaluate((el) => getComputedStyle(el).transitionDuration);
    // transitionDuration can be "0s" or "0s, 0s"
    expect(transition.split(',').every((p) => p.trim() === '0s')).toBe(true);
  });

  test('sem reduced-motion a assinatura anima ao entrar na viewport', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'no-preference' });
    await page.goto('/');
    await page.waitForLoadState('networkidle');
    const sig = page.locator('[data-signature="calendar"]');
    await sig.scrollIntoViewIfNeeded();
    await expect(sig).toHaveClass(/is-animated/, { timeout: 3000 });
    const bar = page.locator('[data-signature-bar]');
    await expect(bar).toHaveClass(/is-animated/, { timeout: 3000 });
  });

  test('links e CTAs resolvem', async ({ page, request }) => {
    await page.goto('/');
    await page.waitForLoadState('networkidle');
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
