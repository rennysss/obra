/**
 * Genera favicon, iconos PWA y splash desde public/assets/img/logo.svg (logo blanco).
 * Uso: node scripts/generate-brand-assets.mjs
 */
import { readFileSync, mkdirSync, writeFileSync } from 'fs';
import { dirname, join } from 'path';
import { fileURLToPath } from 'url';
import sharp from 'sharp';

const __dirname = dirname(fileURLToPath(import.meta.url));
const publicDir = join(__dirname, '..', 'public');
const root = join(publicDir, 'assets', 'img');
const brandDir = join(root, 'brand');
mkdirSync(brandDir, { recursive: true });

const logoSvg = readFileSync(join(root, 'logo.svg'));

/** Cuadrado negro con logo centrado. */
async function iconSquare(size, padding, outPath) {
  const inner = Math.max(8, size - padding * 2);
  const logoPng = await sharp(logoSvg)
    .resize(inner, inner, { fit: 'contain', background: { r: 0, g: 0, b: 0, alpha: 0 } })
    .png()
    .toBuffer();

  await sharp({
    create: {
      width: size,
      height: size,
      channels: 4,
      background: { r: 0, g: 0, b: 0, alpha: 1 },
    },
  })
    .composite([{ input: logoPng, gravity: 'center' }])
    .png()
    .toFile(outPath);
}

/** Pantalla de inicio: fondo negro, logo centrado. */
async function splashScreen(width, height, logoHeightRatio, outPath) {
  const logoH = Math.round(height * logoHeightRatio);
  const logoW = Math.round(logoH * (168 / 164));
  const logoPng = await sharp(logoSvg)
    .resize(logoW, logoH, { fit: 'contain', background: { r: 0, g: 0, b: 0, alpha: 0 } })
    .png()
    .toBuffer();

  await sharp({
    create: {
      width,
      height,
      channels: 4,
      background: { r: 0, g: 0, b: 0, alpha: 1 },
    },
  })
    .composite([{ input: logoPng, gravity: 'center' }])
    .png()
    .toFile(outPath);
}

// Favicon raster
await iconSquare(16, 2, join(brandDir, 'favicon-16x16.png'));
await iconSquare(32, 4, join(brandDir, 'favicon-32x32.png'));
await iconSquare(48, 6, join(brandDir, 'favicon-48x48.png'));
await iconSquare(180, 22, join(brandDir, 'apple-touch-icon.png'));
await iconSquare(192, 24, join(brandDir, 'icon-192.png'));
await iconSquare(512, 64, join(brandDir, 'icon-512.png'));

// favicon.ico: PNG 32px renombrado (Apache sirve image/x-icon en muchos hostings)
await sharp(join(brandDir, 'favicon-32x32.png')).toFile(join(publicDir, 'favicon.ico'));

// Splash iOS / pantalla de inicio
const splashes = [
  [1170, 2532, 0.2, 'apple-splash-1170x2532.png'],
  [1284, 2778, 0.2, 'apple-splash-1284x2778.png'],
  [750, 1334, 0.22, 'apple-splash-750x1334.png'],
  [1242, 2688, 0.2, 'apple-splash-1242x2688.png'],
  [1536, 2048, 0.18, 'apple-splash-1536x2048.png'],
  [2048, 2732, 0.18, 'apple-splash-2048x2732.png'],
];
for (const [w, h, ratio, name] of splashes) {
  await splashScreen(w, h, ratio, join(brandDir, name));
}

// SVG favicon (navegadores modernos): recuadro negro + logo blanco centrado
const faviconSvg = `<?xml version="1.0" encoding="UTF-8"?>
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32" width="32" height="32">
  <rect width="32" height="32" fill="#000000"/>
  <svg x="2" y="2" width="28" height="28" viewBox="0 0 168 164" preserveAspectRatio="xMidYMid meet">
${readFileSync(join(root, 'logo.svg'))
  .toString()
  .replace(/<\?xml[\s\S]*?\?>/, '')
  .replace(/<svg[^>]*>/, '')
  .replace(/<\/svg>\s*$/, '')
  .replace(/<style[\s\S]*?<\/style>/, '')}
  </svg>
</svg>`;
writeFileSync(join(brandDir, 'favicon.svg'), faviconSvg);
writeFileSync(join(publicDir, 'favicon.svg'), faviconSvg);

console.log('Assets en public/assets/img/brand/, public/favicon.ico y public/favicon.svg');
