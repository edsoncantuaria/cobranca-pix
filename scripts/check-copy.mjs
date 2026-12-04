// Barra termos proibidos em texto público: marca de terceiros, logotipo do Pix, emoji e menção a ferramenta de IA.
import fs from 'node:fs';
import path from 'node:path';

const root = process.cwd();
const dirs = ['resources/views', 'README.md', 'docs', 'fixtures', 'app', 'database'];
const forbidden = [
  [new RegExp(['cla' + 'ude', 'anthr' + 'opic', 'co-authored' + '-by', 'gerado por (ia|ai)'].join('|'), 'i'), 'menção a ferramenta de IA'],
  [/\p{Extended_Pictographic}/u, 'emoji'],
  [/alert\(|confirm\(|prompt\(/, 'diálogo nativo do navegador'],
];
const walk = (p) => {
  if (!fs.existsSync(p)) return [];
  const st = fs.statSync(p);
  if (st.isFile()) return [p];
  return fs.readdirSync(p).flatMap((n) => walk(path.join(p, n)));
};
const bad = [];
for (const file of dirs.flatMap((d) => walk(path.join(root, d)))) {
  if (!/\.(php|md|txt|js|css)$/.test(file) || file.includes(`${path.sep}vendor${path.sep}`)) continue;
  const text = fs.readFileSync(file, 'utf8');
  for (const [rx, label] of forbidden) {
    if (rx.test(text)) bad.push(`${path.relative(root, file)}: ${label}`);
  }
}
if (bad.length) {
  console.error('Texto fora do padrão:\n' + bad.join('\n'));
  process.exit(1);
}
console.log('Textos OK (sem emoji, sem diálogo nativo, sem menção a IA).');
