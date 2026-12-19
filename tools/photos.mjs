// 店の実写（src-photos）と Astra が作った写真（astra/photos/images）を、サイト用の大きさに縮めて public/photo に書き出す。
// 色は触らない（明るさ・色味の補正なし）。使い方: npm run photos
import fs from 'node:fs';
import path from 'node:path';
import sharp from 'sharp';
sharp.cache(false);

const out = 'public/photo';
fs.mkdirSync(out, { recursive: true });

// 店の実写: 出力名 ← 元の写真
const real = {
  'shop-front': 'IMG_0072.jpg',
  'shop-lounge': 'IMG_0065.jpg',
  'shop-glass': 'IMG_0064.jpg',
  'shop-counter': 'IMG_0063.jpg',
};

async function save(src, name, width = 1920) {
  const dest = path.join(out, `${name}.webp`);
  await sharp(src).rotate().resize({ width, withoutEnlargement: true }).webp({ quality: 80 }).toFile(dest);
  const m = await sharp(dest).metadata();
  console.log(name, `${m.width}x${m.height}`);
}

for (const [name, file] of Object.entries(real)) await save(path.join('src-photos', file), name);

// photos2 は紫の布を外して撮り直させた分。あればそちらを使う
for (const ai of ['astra/photos/images', 'astra/photos2/images']) {
  if (!fs.existsSync(ai)) continue;
  for (const f of fs.readdirSync(ai).filter((f) => f.endsWith('.png'))) {
    await save(path.join(ai, f), f.replace('.png', ''), f.startsWith('fv_') || f.startsWith('tex_') ? 2400 : 1600);
  }
}

// ロゴとアイコン
fs.mkdirSync('public/brand', { recursive: true });
await sharp('src-photos/kuka-logo.png').resize({ width: 480 }).png().toFile('public/brand/kuka-logo.png');
await sharp('src-photos/kuka-footer-logo.png').resize({ width: 640 }).png().toFile('public/brand/kuka-footer-logo.png');
fs.copyFileSync('src-photos/apple-touch-icon.png', 'app/apple-icon.png');
fs.copyFileSync('src-photos/favicon-64.png', 'app/icon.png');
console.log('brand ok');
