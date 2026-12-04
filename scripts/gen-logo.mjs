import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';

const root = process.cwd();
const designDir = path.join(root, 'design', 'logo');
const publicDir = path.join(root, 'public', 'brand');
fs.mkdirSync(designDir, { recursive: true });
fs.mkdirSync(publicDir, { recursive: true });

// Marca: ficha de cobrança (folha, faixa, picote com dois recortes) e o visto de "quitado".
const ficha = ({ sheet, band, notch, tick }) => `  <rect x="16" y="9" width="32" height="46" rx="2.5" fill="${sheet}"/>
  <rect x="16" y="9" width="32" height="11" rx="2.5" fill="${band}"/>
  <rect x="16" y="15" width="32" height="5" fill="${band}"/>
  <path d="M21 36.5H43" stroke="${notch}" stroke-width="1.6" stroke-dasharray="3 2.4" stroke-linecap="round" opacity="0.5"/>
  <path d="M25 46l4.6 4.4L39 41.2" stroke="${tick}" stroke-width="3.4" stroke-linecap="round" stroke-linejoin="round"/>`;

const mark = (bg, parts) => `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" fill="none">
  <rect width="64" height="64" rx="14" fill="${bg}"/>
${ficha(parts)}
</svg>
`;
const wordmark = (bg, parts, text) => `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 64" fill="none">
  <rect width="64" height="64" rx="14" fill="${bg}"/>
${ficha(parts)}
  <text x="80" y="44" fill="${text}" font-family="Outfit, system-ui, sans-serif" font-size="36" font-weight="700" letter-spacing="-1">Quita</text>
</svg>
`;

const light = { sheet: '#FFFFFF', band: '#FFCD00', notch: '#0A1628', tick: '#0F7A4A' };
const mono = { sheet: '#F6F5F0', band: '#0A1628', notch: '#0A1628', tick: '#0A1628' };

const files = {
  'mark-light.svg': mark('#0A1628', light),
  'mark-dark.svg': mark('#FFCD00', { sheet: '#FFFFFF', band: '#0A1628', notch: '#0A1628', tick: '#0F7A4A' }),
  'mark-mono.svg': mark('#0A1628', mono),
  'logo-light.svg': wordmark('#0A1628', light, '#0A1628'),
  'logo-dark.svg': wordmark('#FFCD00', { sheet: '#FFFFFF', band: '#0A1628', notch: '#0A1628', tick: '#0F7A4A' }, '#F6F5F0'),
  'logo-mono.svg': wordmark('#0A1628', mono, '#0A1628'),
};

for (const [name, content] of Object.entries(files)) {
  fs.writeFileSync(path.join(designDir, name), content);
  fs.writeFileSync(path.join(publicDir, name), content);
}
fs.writeFileSync(path.join(root, 'public', 'favicon.svg'), files['mark-light.svg']);

const manifest = {
  name: 'Quita',
  short_name: 'Quita',
  description: 'Cobrança Pix com QR e conferência, para MEI e autônomo. Demonstração.',
  lang: 'pt-BR',
  start_url: '/cobrancas',
  display: 'standalone',
  background_color: '#F6F5F0',
  theme_color: '#0A1628',
  icons: [
    { src: '/brand/icon-192.png', sizes: '192x192', type: 'image/png' },
    { src: '/brand/icon-512.png', sizes: '512x512', type: 'image/png' },
    { src: '/brand/icon-512-maskable.png', sizes: '512x512', type: 'image/png', purpose: 'maskable' },
  ],
};
fs.writeFileSync(path.join(root, 'public', 'manifest.webmanifest'), JSON.stringify(manifest, null, 2) + '\n');

const chrome = ['/usr/bin/google-chrome', '/usr/bin/chromium', '/usr/bin/chromium-browser'].find((p) => fs.existsSync(p));
if (!chrome) {
  console.log('SVGs e manifest gerados (Chrome não encontrado para os PNGs).');
  process.exit(0);
}

const render = (html, w, h, outs) => {
  const tmp = path.join(designDir, `_tmp_${w}x${h}.html`);
  fs.writeFileSync(tmp, html);
  execFileSync(chrome, ['--headless=new', '--disable-gpu', '--no-sandbox', '--hide-scrollbars', `--window-size=${w},${h}`, `--screenshot=${outs[0]}`, `file://${tmp}`], { stdio: 'pipe' });
  fs.unlinkSync(tmp);
  outs.slice(1).forEach((o) => fs.copyFileSync(outs[0], o));
};
const both = (n) => [path.join(designDir, n), path.join(publicDir, n)];
const icon = (size, pad) => `<!doctype html><html><body style="margin:0;width:${size}px;height:${size}px;display:grid;place-items:center;background:#0A1628;overflow:hidden"><div style="width:${size - pad * 2}px;height:${size - pad * 2}px">${files['mark-light.svg']}</div></body></html>`;
render(icon(192, 0), 192, 192, both('icon-192.png'));
render(icon(512, 0), 512, 512, both('icon-512.png'));
render(icon(512, 70), 512, 512, both('icon-512-maskable.png'));
render(icon(180, 0), 180, 180, both('apple-touch-icon.png'));

const fontCss = (file, family, weight) => `@font-face{font-family:'${family}';font-weight:${weight};src:url('file://${path.join(root, 'node_modules', file)}')}`;
const og = `<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"/><style>
${fontCss('@fontsource/outfit/files/outfit-latin-700-normal.woff2', 'Outfit', 700)}
${fontCss('@fontsource/outfit/files/outfit-latin-400-normal.woff2', 'Outfit', 400)}
${fontCss('@fontsource/space-mono/files/space-mono-latin-700-normal.woff2', 'Space Mono', 700)}
body{margin:0;width:1280px;height:640px;background:#0A1628;color:#F6F5F0;font-family:'Outfit',sans-serif;display:flex;align-items:center;justify-content:space-between;padding:0 96px;box-sizing:border-box}
.brand{display:flex;align-items:center;gap:18px;font-size:34px;font-weight:700}
h1{margin:28px 0 18px;font-size:92px;line-height:1;font-weight:700;letter-spacing:-0.04em}
p{margin:0;font-size:28px;line-height:1.35;color:#A9B3C4;max-width:560px}
.f{width:330px;background:#fff;color:#0A1628;transform:rotate(4deg);border-radius:6px;overflow:hidden}
.b{background:#FFCD00;padding:14px 20px;font:700 15px 'Space Mono',monospace;letter-spacing:.1em}
.v{padding:20px 22px 10px;font-size:60px;font-weight:700;letter-spacing:-0.03em}
.q{margin:0 22px 22px;height:200px;background:repeating-conic-gradient(#0A1628 0 25%,#fff 0 50%) 0 0/28px 28px;border:8px solid #fff;outline:1px solid #D8D4C6}
</style></head><body>
<div><div class="brand"><div style="width:60px;height:60px">${files['mark-light.svg']}</div>Quita</div>
<h1>Cobrou.<br>Quitou.</h1><p>Cobrança Pix com QR e conferência para MEI e autônomo. Demonstração, nenhum dinheiro real.</p></div>
<div class="f"><div class="b">AGUARDANDO PAGAMENTO</div><div class="v">R$ 25,00</div><div class="q"></div></div>
</body></html>`;
render(og, 1280, 640, both('og.png'));
console.log('Logos, favicon, manifest, ícones PWA e OG gerados.');
