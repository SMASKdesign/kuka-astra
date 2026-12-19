// Puts the redesign images into the Laravel public folder (images/astra). Colors are not changed.
import sharp from 'sharp';
import fs from 'node:fs';
sharp.cache(false);
const out = 'laravel/work/public_html/images/astra';
fs.mkdirSync(out, { recursive: true });
const jobs = [
  ['public/photo/fv_edge.webp', 'fv-edge', [2400, 1200]],
  ['public/photo/tex_facet.webp', 'facet-wall', [1600, 800]],
  ['public/photo/shop-glass.webp', 'shop-glass', [1600, 800]],
  ['public/photo/shop-front.webp', 'shop-front', [1600, 800]],
  ['public/photo/assay_scale.webp', 'assay-scale', [1200, 640]],
  ['public/photo/assay_loupe.webp', 'assay-loupe', [1200, 640]],
  ...['ingot', 'coin', 'jewelry', 'silver', 'scrap', 'industrial'].map((n) => [`public/photo/item_${n}.webp`, `item-${n}`, [1200, 640]]),
];
for (const [src, name, widths] of jobs) {
  for (const w of widths) {
    await sharp(src).resize({ width: w, withoutEnlargement: true }).webp({ quality: 78 }).toFile(`${out}/${name}-${w}.webp`);
  }
}
await sharp('public/brand/logo-light.png').resize({ width: 560 }).webp({ quality: 90 }).toFile(`${out}/logo-light.webp`);
const m = await sharp(`${out}/logo-light.webp`).metadata();
console.log('logo', m.width, m.height);
for (const f of ['hex.svg', 'herring.svg']) fs.copyFileSync(`public/gara/${f}`, `${out}/${f}`);
console.log(fs.readdirSync(out).length, 'files');
