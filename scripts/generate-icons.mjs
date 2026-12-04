import sharp from 'sharp';
import { readFileSync, writeFileSync } from 'fs';
import { resolve } from 'path';

const root = resolve(import.meta.dirname, '..');
const pub = resolve(root, 'public');

const iconSvg = readFileSync(resolve(pub, 'icon.svg'));

async function pngFromSvg(svgBuffer, size, out, opts = {}) {
  const { fit = 'cover', background = { r: 24, g: 24, b: 27, alpha: 1 } } = opts;
  const img = sharp(svgBuffer, { density: 512 }).resize(size, size, { fit, background });
  await img.png().toFile(out);
  console.log('wrote', out);
}

async function maskable(size, out) {
  // Maskable needs padding (safe zone ~80%). Put icon on a full-bleed background.
  const inner = Math.round(size * 0.78);
  const padding = Math.round((size - inner) / 2);
  const innerPng = await sharp(iconSvg, { density: 512 })
    .resize(inner, inner, { fit: 'contain', background: { r: 24, g: 24, b: 27, alpha: 1 } })
    .png()
    .toBuffer();
  await sharp({
    create: { width: size, height: size, channels: 4, background: { r: 24, g: 24, b: 27, alpha: 1 } }
  })
    .composite([{ input: innerPng, left: padding, top: padding }])
    .png()
    .toFile(out);
  console.log('wrote', out);
}

async function faviconIco() {
  // Generate a 32x32 PNG as favicon.ico fallback (simple) and also favicon-32.png
  const png32 = await sharp(iconSvg, { density: 512 }).resize(32, 32).png().toBuffer();
  writeFileSync(resolve(pub, 'favicon-32x32.png'), png32);
  console.log('wrote favicon-32x32.png');
  // also write .ico as png (widely supported) - but better keep as png; we'll also create a real simple ico header? skip
  writeFileSync(resolve(pub, 'favicon.ico'), png32);
  console.log('wrote favicon.ico (png)');
}

async function og() {
  const width = 1200;
  const height = 630;
  const svg = `
<svg xmlns="http://www.w3.org/2000/svg" width="${width}" height="${height}">
  <defs>
    <style>
      .mono { font-family: 'JetBrains Mono', 'Courier New', monospace; }
      .serif { font-family: 'Newsreader', Georgia, serif; }
      .sans { font-family: 'Inter', Arial, sans-serif; }
    </style>
  </defs>
  <rect width="${width}" height="${height}" fill="#F7F5F0"/>
  <!-- hairlines -->
  <line x1="72" y1="72" x2="1128" y2="72" stroke="#E4E2DD" stroke-width="1"/>
  <line x1="72" y1="558" x2="1128" y2="558" stroke="#E4E2DD" stroke-width="1"/>
  <line x1="760" y1="72" x2="760" y2="558" stroke="#E4E2DD" stroke-width="1"/>

  <!-- left side -->
  <text x="72" y="128" class="mono" font-size="18" fill="#64748B" letter-spacing="6">DIA 20</text>
  <text x="72" y="220" class="serif" font-size="84" fill="#18181B" font-weight="500">O calendário</text>
  <text x="72" y="305" class="serif" font-size="84" fill="#18181B" font-weight="500">do seu MEI.</text>
  <text x="72" y="378" class="sans" font-size="28" fill="#52525B">O DAS vence todo dia 20. A DASN-SIMEI, até 31 de maio.</text>
  <text x="72" y="430" class="sans" font-size="22" fill="#64748B">Prazos, lembretes e controle de pagamento — numa folha só.</text>
  <text x="72" y="530" class="mono" font-size="14" fill="#64748B" letter-spacing="2">NÃO SUBSTITUI O PGMEI NEM UM CONTADOR</text>

  <!-- right side: stamp/calendar mark -->
  <rect x="830" y="140" width="240" height="240" rx="18" fill="none" stroke="#18181B" stroke-width="3"/>
  <line x1="866" y1="200" x2="1034" y2="200" stroke="#18181B" stroke-width="2" opacity="0.45"/>
  <line x1="866" y1="232" x2="960" y2="232" stroke="#18181B" stroke-width="2" opacity="0.3"/>
  <text x="950" y="340" class="mono" font-size="120" fill="#18181B" text-anchor="middle" font-weight="500">20</text>
  <text x="950" y="440" class="mono" font-size="16" fill="#64748B" text-anchor="middle" letter-spacing="5">VENCIMENTO</text>
  <text x="950" y="470" class="sans" font-size="18" fill="#52525B" text-anchor="middle">todo mês</text>
</svg>`;
  await sharp(Buffer.from(svg)).png().toFile(resolve(pub, 'og.png'));
  console.log('wrote og.png');
}

await pngFromSvg(iconSvg, 192, resolve(pub, 'icon-192.png'));
await pngFromSvg(iconSvg, 512, resolve(pub, 'icon-512.png'));
await maskable(192, resolve(pub, 'icon-maskable-192.png'));
await maskable(512, resolve(pub, 'icon-maskable-512.png'));
// apple touch icon
await pngFromSvg(iconSvg, 180, resolve(pub, 'apple-touch-icon.png'));
await faviconIco();
await og();
console.log('done');
