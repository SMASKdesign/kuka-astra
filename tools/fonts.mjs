// Copies the self-hosted fonts into the Laravel public folder and writes one fonts.css (woff2 only).
import fs from 'node:fs';
import path from 'node:path';
const out = 'laravel/work/public_html/fonts/astra';
fs.mkdirSync(path.join(out, 'files'), { recursive: true });
const sources = [
  ['shippori-mincho-b1', ['500'], null],
  ['cormorant-garamond', ['300', '400', '500'], /latin(?!-ext)/],
];
let css = '/* Shippori Mincho B1 / Cormorant Garamond: SIL Open Font License 1.1 (fontsource) */\n';
let n = 0;
for (const [pkg, weights, only] of sources) {
  const dir = `node_modules/@fontsource/${pkg}`;
  for (const w of weights) {
    const src = fs.readFileSync(`${dir}/${w}.css`, 'utf8');
    for (const block of src.split('@font-face').slice(1)) {
      const file = (block.match(/url\(\.\/files\/([^)]+\.woff2)\)/) || [])[1];
      if (!file) continue;
      if (only && !only.test(file)) continue;
      fs.copyFileSync(`${dir}/files/${file}`, path.join(out, 'files', file));
      n++;
      css += '@font-face' + block.replace(/,\s*url\([^)]+\.woff\) format\('woff'\)/, '').replace(/\/\*[\s\S]*?\*\//g, '').trim() + '\n';
    }
  }
}
fs.writeFileSync(path.join(out, 'fonts.css'), css.replace(/\n\s*\n/g, '\n'));
for (const f of ['shippori-mincho-b1', 'cormorant-garamond']) fs.copyFileSync(`node_modules/@fontsource/${f}/LICENSE`, path.join(out, `LICENSE-${f}.txt`));
console.log('files', n, 'css bytes', fs.statSync(path.join(out, 'fonts.css')).size);
