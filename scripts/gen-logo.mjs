import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';

const root = process.cwd();
const designDir = path.join(root, 'design', 'logo');
const publicDir = path.join(root, 'public', 'brand');
fs.mkdirSync(designDir, { recursive: true });
fs.mkdirSync(publicDir, { recursive: true });

// Marca v2 "Dia claro": quadrado arredondado verde profundo com check branco.
const check = (stroke) => `  <path d="M19 33.5l9.5 9.5L45.5 24" stroke="${stroke}" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>`;

const mark = (bg, stroke) => `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" fill="none">
  <rect width="64" height="64" rx="16" fill="${bg}"/>
${check(stroke)}
</svg>
`;
const wordmark = (bg, stroke, text) => `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 64" fill="none">
  <rect width="64" height="64" rx="16" fill="${bg}"/>
${check(stroke)}
  <text x="80" y="44" fill="${text}" font-family="'Space Grotesk', system-ui, sans-serif" font-size="36" font-weight="700" letter-spacing="-1">Nulva</text>
</svg>
`;

const files = {
  'mark-light.svg': mark('#0E6B3C', '#FFFFFF'),
  'mark-dark.svg': mark('#FFFFFF', '#0E6B3C'),
  'mark-mono.svg': mark('#1A1D21', '#FFFFFF'),
  'logo-light.svg': wordmark('#0E6B3C', '#FFFFFF', '#1A1D21'),
  'logo-dark.svg': wordmark('#FFFFFF', '#0E6B3C', '#FFFFFF'),
  'logo-mono.svg': wordmark('#1A1D21', '#FFFFFF', '#1A1D21'),
};

for (const [name, content] of Object.entries(files)) {
  fs.writeFileSync(path.join(designDir, name), content);
  fs.writeFileSync(path.join(publicDir, name), content);
}
fs.writeFileSync(path.join(root, 'public', 'favicon.svg'), files['mark-light.svg']);

const manifest = {
  name: 'Nulva',
  short_name: 'Nulva',
  description: 'Cobrança Pix com QR e conferência, para MEI e autônomo. Demonstração.',
  lang: 'pt-BR',
  start_url: '/cobrancas',
  display: 'standalone',
  background_color: '#FCFCF8',
  theme_color: '#FCFCF8',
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
const icon = (size, pad) => `<!doctype html><html><body style="margin:0;width:${size}px;height:${size}px;display:grid;place-items:center;background:#FCFCF8;overflow:hidden"><div style="width:${size - pad * 2}px;height:${size - pad * 2}px">${files['mark-light.svg']}</div></body></html>`;
render(icon(192, 0), 192, 192, both('icon-192.png'));
render(icon(512, 0), 512, 512, both('icon-512.png'));
render(icon(512, 70), 512, 512, both('icon-512-maskable.png'));
render(icon(180, 0), 180, 180, both('apple-touch-icon.png'));

const fontCss = (file, family, weight) => `@font-face{font-family:'${family}';font-weight:${weight};src:url('file://${path.join(root, 'node_modules', file)}')}`;
const og = `<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"/><style>
${fontCss('@fontsource/space-grotesk/files/space-grotesk-latin-700-normal.woff2', 'Space Grotesk', 700)}
${fontCss('@fontsource/inter/files/inter-latin-400-normal.woff2', 'Inter', 400)}
${fontCss('@fontsource/inter/files/inter-latin-600-normal.woff2', 'Inter', 600)}
${fontCss('@fontsource/jetbrains-mono/files/jetbrains-mono-latin-700-normal.woff2', 'JetBrains Mono', 700)}
body{margin:0;width:1280px;height:640px;background:#FCFCF8;color:#1A1D21;font-family:'Inter',sans-serif;display:flex;align-items:center;justify-content:space-between;padding:0 96px;box-sizing:border-box}
.brand{display:flex;align-items:center;gap:16px;font-family:'Space Grotesk',sans-serif;font-size:32px;font-weight:700}
h1{margin:26px 0 18px;font-family:'Space Grotesk',sans-serif;font-size:84px;line-height:1.02;font-weight:700;letter-spacing:-0.03em}
h1 span{color:#0E6B3C}
p{margin:0;font-size:26px;line-height:1.4;color:#5A6472;max-width:560px}
.eyebrow{font-family:'JetBrains Mono',monospace;font-size:15px;font-weight:700;letter-spacing:.16em;text-transform:uppercase;color:#5A6472}
.card{width:400px;background:#fff;border:1px solid #E7E5DC;border-radius:16px;padding:32px;box-shadow:0 18px 44px rgba(26,29,33,.10)}
.card .valor{font-family:'Space Grotesk',sans-serif;font-size:52px;font-weight:700;letter-spacing:-.02em;margin:6px 0 18px}
.track{height:10px;border-radius:999px;background:#F1EFE8;overflow:hidden}
.fill{height:100%;width:79.6%;border-radius:999px;background:#0E6B3C}
.labels{display:flex;justify-content:space-between;margin-top:10px;font-size:15px;color:#5A6472}
.labels b{color:#1A1D21;font-weight:600}
.linha{display:flex;align-items:center;gap:12px;margin-top:18px;padding-top:16px;border-top:1px solid #E7E5DC;font-size:16px;font-weight:600}
.ok{width:30px;height:30px;flex:0 0 auto}
</style></head><body>
<div><div class="brand"><div style="width:56px;height:56px">${files['mark-light.svg']}</div>Nulva</div>
<h1>Cobrou.<br><span>Caiu na conta.</span></h1><p>Cobrança Pix com QR e conferência para MEI e autônomo. Demonstração, nenhum dinheiro real.</p></div>
<div class="card"><p class="eyebrow">Este mês</p><div class="valor">R$ 3.980,00</div>
<div class="track"><div class="fill"></div></div>
<div class="labels"><span><b>R$ 3.980,00</b> de R$ 5.000,00</span><span><b>79,6%</b></span></div>
<div class="linha"><svg class="ok" viewBox="0 0 26 26" aria-hidden="true"><circle cx="13" cy="13" r="12" fill="#E6F4EB" stroke="#0E6B3C" stroke-width="1.5"/><path d="M8 13.5l3.2 3.2L18.5 9" fill="none" stroke="#0E6B3C" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>Valor conferido, recibo pronto</div></div>
</body></html>`;
render(og, 1280, 640, both('og.png'));
console.log('Logos, favicon, manifest, ícones PWA e OG gerados.');
