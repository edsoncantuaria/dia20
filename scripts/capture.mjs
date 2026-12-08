import { chromium } from '@playwright/test';
import { spawn } from 'node:child_process';
import { mkdirSync, existsSync, rmSync, copyFileSync } from 'node:fs';
import path from 'node:path';
import { setTimeout as delay } from 'node:timers/promises';
import sharp from 'sharp';

const root = process.cwd();
const outDir = path.join(root, 'docs', 'screenshots');
const assetsDir = path.join(root, 'docs', 'assets');
const tmpDir = path.join(root, 'storage', 'app', 'screenshots-tmp');
const dbPath = path.join(root, 'database', 'screenshots.sqlite');
const port = 18021;
const baseURL = `http://127.0.0.1:${port}`;

mkdirSync(outDir, { recursive: true });
mkdirSync(assetsDir, { recursive: true });
mkdirSync(tmpDir, { recursive: true });

function sh(cmd, args, env = {}) {
  return new Promise((resolve, reject) => {
    const p = spawn(cmd, args, { cwd: root, env: { ...process.env, ...env }, stdio: ['ignore', 'pipe', 'pipe'] });
    let out = ''; let err = '';
    p.stdout.on('data', (d) => { out += d.toString(); });
    p.stderr.on('data', (d) => { err += d.toString(); });
    p.on('close', (code) => code === 0 ? resolve({ out, err }) : reject(new Error(`${cmd} ${args.join(' ')} failed (${code})\n${err || out}`)));
  });
}

function startServer() {
  const env = {
    ...process.env,
    APP_ENV: 'local',
    APP_DEBUG: 'false',
    APP_URL: baseURL,
    DB_CONNECTION: 'sqlite',
    DB_DATABASE: dbPath,
    SESSION_DRIVER: 'file',
    CACHE_STORE: 'file',
    QUEUE_CONNECTION: 'sync',
    MAIL_MAILER: 'log',
    DIA20_RATE_LIMIT: '1000',
  };
  const p = spawn('php', ['artisan', 'serve', '--host=127.0.0.1', `--port=${port}`], {
    cwd: root, env, stdio: ['ignore', 'pipe', 'pipe']
  });
  p.stdout.on('data', () => {});
  p.stderr.on('data', () => {});
  return p;
}

async function waitForServer(url, tries = 60) {
  const http = await import('node:http');
  for (let i = 0; i < tries; i++) {
    const ok = await new Promise((resolve) => {
      const req = http.get(url, (res) => { res.resume(); resolve(res.statusCode < 500); });
      req.on('error', () => resolve(false));
      req.setTimeout(1000, () => { req.destroy(); resolve(false); });
    });
    if (ok) return;
    await delay(500);
  }
  throw new Error(`Servidor não respondeu em ${url}`);
}

async function assertNoBadText(page, label) {
  const text = await page.evaluate(() => document.body.innerText || '');
  const checks = [
    { label: 'lorem ipsum', re: /lorem ipsum/i },
    { label: 'undefined', re: /\bundefined\b/ },
    { label: 'NaN', re: /\bNaN\b/ },
    { label: '[object Object]', re: /\[object Object\]/ },
  ];
  for (const check of checks) {
    if (check.re.test(text)) {
      throw new Error(`Texto inválido "${check.label}" encontrado em ${label}`);
    }
  }
}

async function snap(page, name, { fullPage = false } = {}) {
  const file = path.join(outDir, `${name}.png`);
  await page.screenshot({ path: file, fullPage });
  await assertNoBadText(page, name);
  console.log(`  ok ${name}.png`);
  return file;
}

async function login(page) {
  await page.goto(`${baseURL}/entrar`);
  await page.getByLabel('E-mail').fill('demo@dia20.example');
  await page.getByLabel('Senha').fill('senha-demo-1234');
  await page.getByRole('button', { name: 'Entrar' }).click();
  await page.waitForURL(/\/ano\/\d{4}/);
  await page.waitForLoadState('networkidle');
}

async function main() {
  if (existsSync(dbPath)) rmSync(dbPath);
  await sh('touch', [dbPath]);
  const env = { ...process.env, APP_ENV: 'local', DB_CONNECTION: 'sqlite', DB_DATABASE: dbPath, SESSION_DRIVER: 'file', CACHE_STORE: 'file', QUEUE_CONNECTION: 'sync', MAIL_MAILER: 'log', APP_URL: baseURL };
  console.log('Preparando banco...');
  await sh('php', ['artisan', 'migrate:fresh', '--seed', '--force'], env);

  console.log('Subindo servidor...');
  const server = startServer();
  try {
    await waitForServer(baseURL);

    const browser = await chromium.launch({ channel: 'chrome', headless: true });
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 }, deviceScaleFactor: 1, locale: 'pt-BR' });
    const page = await context.newPage();

    async function setTheme(theme) {
      await page.evaluate((t) => { try { localStorage.setItem('dia20-theme', t); } catch {} }, theme);
    }

    console.log('Capturando landing e telas públicas...');
    await page.goto(baseURL, { waitUntil: 'networkidle' });
    await setTheme('light');
    await page.goto(baseURL, { waitUntil: 'networkidle' });
    await page.waitForTimeout(450);
    await snap(page, 'landing-light');
    copyFileSync(path.join(outDir, 'landing-light.png'), path.join(outDir, 'landing-desktop.png'));

    const heroPng = path.join(outDir, 'hero.png');
    await page.screenshot({ path: heroPng, fullPage: false });
    await sharp(heroPng).resize(1440, 900, { fit: 'cover', position: 'top' }).webp({ quality: 86 }).toFile(path.join(outDir, 'hero.webp'));
    console.log('  ok hero.webp');
    await sharp(heroPng).resize(1280, 640, { fit: 'cover', position: 'top' }).png().toFile(path.join(outDir, 'og.png'));
    console.log('  ok og.png');
    copyFileSync(path.join(outDir, 'og.png'), path.join(root, 'public', 'og.png'));

    await setTheme('dark');
    await page.goto(baseURL, { waitUntil: 'networkidle' });
    await page.waitForTimeout(450);
    await snap(page, 'landing-dark');

    // Simulador
    await setTheme('light');
    await page.goto(`${baseURL}/simulador`, { waitUntil: 'networkidle' });
    await snap(page, 'simulador-light');

    // Auth screens
    await page.goto(`${baseURL}/entrar`, { waitUntil: 'networkidle' });
    await snap(page, 'login-light');
    copyFileSync(path.join(outDir, 'login-light.png'), path.join(outDir, 'login.png'));
    await page.goto(`${baseURL}/registro`, { waitUntil: 'networkidle' });
    await snap(page, 'registro-light');
    copyFileSync(path.join(outDir, 'registro-light.png'), path.join(outDir, 'registro.png'));
    await page.goto(`${baseURL}/esqueci-senha`, { waitUntil: 'networkidle' });
    await snap(page, 'recuperacao-light');

    await setTheme('dark');
    await page.goto(`${baseURL}/entrar`, { waitUntil: 'networkidle' });
    await snap(page, 'login-dark');
    await page.goto(`${baseURL}/registro`, { waitUntil: 'networkidle' });
    await snap(page, 'registro-dark');
    await page.goto(`${baseURL}/esqueci-senha`, { waitUntil: 'networkidle' });
    await snap(page, 'recuperacao-dark');

    console.log('Capturando app autenticado (light)...');
    await setTheme('light');
    await login(page);
    await snap(page, 'ano-light');
    copyFileSync(path.join(outDir, 'ano-light.png'), path.join(outDir, 'ano.png'));

    // Month (junho mostra o deslocamento 20 -> 22)
    await page.goto(`${baseURL}/ano/2026/6`, { waitUntil: 'networkidle' });
    await snap(page, 'mes-light');
    copyFileSync(path.join(outDir, 'mes-light.png'), path.join(outDir, 'mes.png'));

    // Modal pagamento
    await page.goto(`${baseURL}/ano/2026/12`, { waitUntil: 'networkidle' });
    await page.getByRole('button', { name: 'Marcar como pago' }).first().click();
    await page.getByRole('dialog').waitFor();
    await snap(page, 'modal-pagamento-light');
    copyFileSync(path.join(outDir, 'modal-pagamento-light.png'), path.join(outDir, 'modal-marcar-pago.png'));
    await page.keyboard.press('Escape');

    // Faturamento
    await page.locator('header.topo nav').getByRole('link', { name: 'Faturamento', exact: true }).click();
    await page.waitForLoadState('networkidle');
    await snap(page, 'faturamento-light');
    copyFileSync(path.join(outDir, 'faturamento-light.png'), path.join(outDir, 'faturamento-desktop-light.png'));

    // Novas telas v3
    await page.locator('header.topo nav').getByRole('link', { name: 'Financeiro', exact: true }).click();
    await page.waitForLoadState('networkidle');
    await snap(page, 'financeiro-light');

    await page.locator('header.topo nav').getByRole('link', { name: 'DASN', exact: true }).click();
    await page.waitForLoadState('networkidle');
    await snap(page, 'dasn-light');

    for (const [label, slug] of [
      ['Notas fiscais', 'notas-light'],
      ['Documentos', 'documentos-light'],
      ['Relatórios', 'relatorios-light'],
      ['Imposto de Renda', 'imposto-light'],
    ]) {
      await page.locator('#menu-mais summary').click();
      await page.locator('#menu-mais .menu').getByRole('link', { name: new RegExp(label) }).click();
      await page.waitForLoadState('networkidle');
      await snap(page, slug);
    }

    // Account
    await page.goto(`${baseURL}/conta`, { waitUntil: 'networkidle' });
    await snap(page, 'conta-light');
    copyFileSync(path.join(outDir, 'conta-light.png'), path.join(outDir, 'conta.png'));

    console.log('Capturando app autenticado (dark)...');
    await setTheme('dark');
    await page.goto(`${baseURL}/ano/2026`, { waitUntil: 'networkidle' });
    await page.waitForTimeout(300);
    await snap(page, 'ano-dark');

    await page.goto(`${baseURL}/ano/2026/6`, { waitUntil: 'networkidle' });
    await snap(page, 'mes-dark');

    await page.goto(`${baseURL}/ano/2026/12`, { waitUntil: 'networkidle' });
    await page.getByRole('button', { name: 'Marcar como pago' }).first().click();
    await page.getByRole('dialog').waitFor();
    await snap(page, 'modal-pagamento-dark');
    await page.keyboard.press('Escape');

    await page.locator('header.topo nav').getByRole('link', { name: 'Faturamento', exact: true }).click();
    await page.waitForLoadState('networkidle');
    await snap(page, 'faturamento-dark');
    copyFileSync(path.join(outDir, 'faturamento-dark.png'), path.join(outDir, 'faturamento-desktop-dark.png'));

    await page.goto(`${baseURL}/conta`, { waitUntil: 'networkidle' });
    await snap(page, 'conta-dark');

    // Mobile 390px captures
    console.log('Capturando mobile 390px...');
    const mobileCtx = await browser.newContext({ viewport: { width: 390, height: 844 }, deviceScaleFactor: 1, locale: 'pt-BR' });
    const mp = await mobileCtx.newPage();
    await mp.goto(baseURL, { waitUntil: 'networkidle' });
    await mp.evaluate(() => localStorage.setItem('dia20-theme', 'light'));
    await mp.goto(baseURL, { waitUntil: 'networkidle' });
    await mp.waitForTimeout(450);
    await snap(mp, 'landing-mobile');
    await login(mp);
    await snap(mp, 'ano-mobile');
    await mp.locator('header.topo nav').getByRole('link', { name: 'Faturamento', exact: true }).click();
    await mp.waitForLoadState('networkidle');
    await snap(mp, 'faturamento-mobile-light');
    await mobileCtx.close();

    // GIF: fluxo v3 real
    console.log('Gerando frames do GIF...');
    const framesDir = path.join(tmpDir, 'gif');
    mkdirSync(framesDir, { recursive: true });
    const gifContext = await browser.newContext({ viewport: { width: 1280, height: 720 }, deviceScaleFactor: 1, locale: 'pt-BR', reducedMotion: 'reduce' });
    const gp = await gifContext.newPage();
    await gp.goto(baseURL, { waitUntil: 'networkidle' });
    await gp.waitForTimeout(300);
    await gp.screenshot({ path: path.join(framesDir, '01.png') });

    await gp.goto(`${baseURL}/entrar`, { waitUntil: 'networkidle' });
    await gp.getByLabel('E-mail').fill('demo@dia20.example');
    await gp.getByLabel('Senha').fill('senha-demo-1234');
    await gp.screenshot({ path: path.join(framesDir, '02.png') });
    await gp.getByRole('button', { name: 'Entrar' }).click();
    await gp.waitForURL(/\/ano\/\d{4}/);
    await gp.waitForLoadState('networkidle');
    await gp.screenshot({ path: path.join(framesDir, '03.png') });

    await gp.goto(`${baseURL}/ano/2026/6`, { waitUntil: 'networkidle' });
    await gp.screenshot({ path: path.join(framesDir, '04.png') });

    await gp.locator('header.topo nav').getByRole('link', { name: 'Faturamento', exact: true }).click();
    await gp.waitForLoadState('networkidle');
    await gp.screenshot({ path: path.join(framesDir, '05.png') });

    await gp.locator('header.topo nav').getByRole('link', { name: 'Financeiro', exact: true }).click();
    await gp.waitForLoadState('networkidle');
    await gp.screenshot({ path: path.join(framesDir, '06.png') });

    await gp.locator('#menu-mais summary').click();
    await gp.locator('#menu-mais .menu').getByRole('link', { name: /Imposto de Renda/ }).click();
    await gp.waitForLoadState('networkidle');
    await gp.screenshot({ path: path.join(framesDir, '07.png') });

    await gifContext.close();

    console.log('Capturando parcelamento (6 DAS atrasados = R$ 492,30)...');
    await sh('php', [
      '-r',
      "$pdo = new PDO('sqlite:' . $argv[1]); $pdo->exec(\"DELETE FROM payments WHERE kind = 'das' AND competence IN ('2026-05','2026-06','2026-07','2026-08','2026-09','2026-10')\");",
      dbPath,
    ]);
    await setTheme('light');
    await page.goto(`${baseURL}/parcelamento`, { waitUntil: 'networkidle' });
    await page.waitForTimeout(300);
    await snap(page, 'parcelamento-light');

    const mobileParcCtx = await browser.newContext({ viewport: { width: 390, height: 844 }, deviceScaleFactor: 1, locale: 'pt-BR' });
    const mpParc = await mobileParcCtx.newPage();
    await mpParc.goto(baseURL, { waitUntil: 'networkidle' });
    await mpParc.evaluate(() => localStorage.setItem('dia20-theme', 'light'));
    await login(mpParc);
    await mpParc.goto(`${baseURL}/parcelamento`, { waitUntil: 'networkidle' });
    await mpParc.waitForTimeout(300);
    await snap(mpParc, 'parcelamento-mobile');
    await mobileParcCtx.close();

    await context.close();
    await browser.close();

    console.log('Montando GIF...');
    const palette = path.join(tmpDir, 'palette.png');
    const gifOut = path.join(assetsDir, 'preview.gif');
    await sh('/usr/bin/ffmpeg', ['-y', '-framerate', '1.0', '-i', path.join(framesDir, '%02d.png'), '-vf', 'fps=2,scale=960:-1:flags=lanczos,palettegen=stats_mode=diff', palette]);
    await sh('/usr/bin/ffmpeg', ['-y', '-framerate', '1.0', '-i', path.join(framesDir, '%02d.png'), '-i', palette, '-lavfi', 'fps=2,scale=960:-1:flags=lanczos[x];[x][1:v]paletteuse=dither=bayer:bayer_scale=5:diff_mode=rectangle', '-loop', '0', gifOut]);
    console.log(`  ok ${gifOut}`);
  } finally {
    server.kill('SIGTERM');
    if (existsSync(dbPath)) rmSync(dbPath);
    if (existsSync(tmpDir)) rmSync(tmpDir, { recursive: true, force: true });
  }
}

main().catch((e) => { console.error(e); process.exit(1); });
