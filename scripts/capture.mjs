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
  const body = await page.content();
  const bad = ['lorem ipsum', 'undefined', 'NaN', '[object Object]'];
  const lower = body.toLowerCase();
  for (const token of bad) {
    if (lower.includes(token.toLowerCase())) {
      throw new Error(`Texto inválido "${token}" encontrado em ${label}`);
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

    console.log('Capturando landing...');
    await page.goto(baseURL, { waitUntil: 'networkidle' });
    await setTheme('light');
    await page.goto(baseURL, { waitUntil: 'networkidle' });
    await page.waitForTimeout(400);
    await snap(page, 'landing-light');

    await setTheme('dark');
    await page.goto(baseURL, { waitUntil: 'networkidle' });
    await page.waitForTimeout(400);
    await snap(page, 'landing-dark');

    // hero (light, top of landing)
    await page.evaluate(() => localStorage.setItem('dia20-theme', 'light'));
    await page.goto(baseURL, { waitUntil: 'networkidle' });
    await page.waitForTimeout(400);
    const heroPng = path.join(outDir, 'hero.png');
    await page.screenshot({ path: heroPng, fullPage: false });
    await assertNoBadText(page, 'hero');
    // webp version
    await sharp(heroPng).resize(1440, 900, { fit: 'cover', position: 'top' }).webp({ quality: 86 }).toFile(path.join(outDir, 'hero.webp'));
    console.log('  ok hero.webp');

    // OG image 1280x640
    // take a clean crop of landing hero area
    await sharp(heroPng).resize(1280, 640, { fit: 'cover', position: 'top' }).png().toFile(path.join(outDir, 'og.png'));
    console.log('  ok og.png');
    // copy to public for meta og:image local usage
    copyFileSync(path.join(outDir, 'og.png'), path.join(root, 'public', 'og.png'));

    // Auth screens
    await setTheme('light');
    await page.goto(`${baseURL}/entrar`, { waitUntil: 'networkidle' });
    await snap(page, 'login-light');
    await page.goto(`${baseURL}/registro`, { waitUntil: 'networkidle' });
    await snap(page, 'registro-light');
    await page.goto(`${baseURL}/esqueci-senha`, { waitUntil: 'networkidle' });
    await snap(page, 'recuperacao-light');

    await setTheme('dark');
    await page.goto(`${baseURL}/entrar`, { waitUntil: 'networkidle' });
    await snap(page, 'login-dark');
    await page.goto(`${baseURL}/registro`, { waitUntil: 'networkidle' });
    await snap(page, 'registro-dark');
    await page.goto(`${baseURL}/esqueci-senha`, { waitUntil: 'networkidle' });
    await snap(page, 'recuperacao-dark');

    console.log('Capturando app autenticado...');
    await login(page);
    await snap(page, 'ano-light');

    // month
    await page.goto(`${baseURL}/ano/2026/5`, { waitUntil: 'networkidle' });
    await snap(page, 'mes-light');

    // modal
    await page.goto(`${baseURL}/ano/2026`, { waitUntil: 'networkidle' });
    const mark = page.getByRole('button', { name: 'Marcar como pago' }).first();
    await mark.click();
    await page.getByRole('dialog').waitFor();
    await snap(page, 'modal-pagamento-light');
    await page.keyboard.press('Escape');

    // revenue
    await page.goto(`${baseURL}/negocio/1/faturamento/2026`, { waitUntil: 'networkidle' }).catch(()=>{});
    // find business id from dashboard link
    await page.goto(`${baseURL}/ano/2026`, { waitUntil: 'networkidle' });
    const fatLink = page.getByRole('link', { name: 'Ver faturamento' });
    await fatLink.click();
    await page.waitForLoadState('networkidle');
    await snap(page, 'faturamento-light');

    // account
    await page.goto(`${baseURL}/conta`, { waitUntil: 'networkidle' });
    await snap(page, 'conta-light');

    // Dark variants
    await setTheme('dark');
    await page.goto(`${baseURL}/ano/2026`, { waitUntil: 'networkidle' });
    await page.waitForTimeout(300);
    await snap(page, 'ano-dark');

    await page.goto(`${baseURL}/ano/2026/5`, { waitUntil: 'networkidle' });
    await snap(page, 'mes-dark');

    await page.goto(`${baseURL}/ano/2026`, { waitUntil: 'networkidle' });
    const markDark = page.getByRole('button', { name: 'Marcar como pago' }).first();
    await markDark.click();
    await page.getByRole('dialog').waitFor();
    await snap(page, 'modal-pagamento-dark');
    await page.keyboard.press('Escape');

    const fatLink2 = page.getByRole('link', { name: 'Ver faturamento' });
    await fatLink2.click();
    await page.waitForLoadState('networkidle');
    await snap(page, 'faturamento-dark');

    await page.goto(`${baseURL}/conta`, { waitUntil: 'networkidle' });
    await snap(page, 'conta-dark');

    // GIF: real flow frames
    console.log('Gerando frames do GIF...');
    const framesDir = path.join(tmpDir, 'gif');
    mkdirSync(framesDir, { recursive: true });
    const gifContext = await browser.newContext({ viewport: { width: 1280, height: 720 }, deviceScaleFactor: 1, locale: 'pt-BR', reducedMotion: 'reduce' });
    const gp = await gifContext.newPage();
    await gp.goto(baseURL, { waitUntil: 'networkidle' });
    await gp.waitForTimeout(500);
    await gp.screenshot({ path: path.join(framesDir, '01.png') });

    await gp.goto(`${baseURL}/entrar`, { waitUntil: 'networkidle' });
    await gp.screenshot({ path: path.join(framesDir, '02.png') });
    await gp.getByLabel('E-mail').fill('demo@dia20.example');
    await gp.getByLabel('Senha').fill('senha-demo-1234');
    await gp.screenshot({ path: path.join(framesDir, '03.png') });
    await gp.getByRole('button', { name: 'Entrar' }).click();
    await gp.waitForURL(/\/ano\/\d{4}/);
    await gp.waitForLoadState('networkidle');
    await gp.waitForTimeout(400);
    await gp.screenshot({ path: path.join(framesDir, '04.png') });

    await gp.goto(`${baseURL}/ano/2026/5`, { waitUntil: 'networkidle' });
    await gp.waitForTimeout(300);
    await gp.screenshot({ path: path.join(framesDir, '05.png') });

    await gp.goto(`${baseURL}/ano/2026`, { waitUntil: 'networkidle' });
    const mark2 = gp.getByRole('button', { name: 'Marcar como pago' }).first();
    await mark2.click();
    await gp.getByRole('dialog').waitFor();
    await gp.waitForTimeout(300);
    await gp.screenshot({ path: path.join(framesDir, '06.png') });
    await gp.keyboard.press('Escape');

    const fat = gp.getByRole('link', { name: 'Ver faturamento' });
    await fat.click();
    await gp.waitForLoadState('networkidle');
    await gp.waitForTimeout(300);
    await gp.screenshot({ path: path.join(framesDir, '07.png') });

    await gifContext.close();
    await context.close();
    await browser.close();

    console.log('Montando GIF...');
    const palette = path.join(tmpDir, 'palette.png');
    const gifOut = path.join(assetsDir, 'preview.gif');
    await sh('/usr/bin/ffmpeg', ['-y', '-framerate', '1.2', '-i', path.join(framesDir, '%02d.png'), '-vf', 'fps=2,scale=960:-1:flags=lanczos,palettegen=stats_mode=diff', palette]);
    await sh('/usr/bin/ffmpeg', ['-y', '-framerate', '1.2', '-i', path.join(framesDir, '%02d.png'), '-i', palette, '-lavfi', 'fps=2,scale=960:-1:flags=lanczos[x];[x][1:v]paletteuse=dither=bayer:bayer_scale=5:diff_mode=rectangle', '-loop', '0', gifOut]);
    console.log(`  ok ${gifOut}`);

  } finally {
    server.kill('SIGTERM');
  }
}

main().catch((e) => { console.error(e); process.exit(1); });
