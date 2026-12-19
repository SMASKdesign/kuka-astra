// 横組みのロゴ（紺＋金、白地）から、白地を抜いた2種類を作る。
//  logo-dark.png  … 明るい地用（紺と金はそのまま）
//  logo-light.png … 暗い地用（紺を生成りに、金はそのまま）
import sharp from 'sharp';

const src = 'src-photos/kuka-logo.png';
const { data, info } = await sharp(src).ensureAlpha().raw().toBuffer({ resolveWithObject: true });

function make(light) {
  const out = Buffer.from(data);
  for (let i = 0; i < out.length; i += 4) {
    const r = out[i], g = out[i + 1], b = out[i + 2];
    const max = Math.max(r, g, b), min = Math.min(r, g, b);
    const lum = (r + g + b) / 3;
    // 白地 → 透明（明るさに応じてなめらかに）
    const whiteness = min / 255;
    let a = whiteness > 0.86 ? Math.max(0, (1 - whiteness) / 0.14) : 1;
    const isGold = r > b + 25 && max - min > 30;
    if (!isGold && light) {
      // 紺の線 → 生成り。濃いほど不透明
      const ink = 1 - lum / 255;
      out[i] = 0xf4; out[i + 1] = 0xf1; out[i + 2] = 0xea;
      a = Math.min(a, Math.min(1, ink * 1.35));
    }
    out[i + 3] = Math.round(a * 255);
  }
  return sharp(out, { raw: { width: info.width, height: info.height, channels: 4 } }).trim().png();
}

await make(false).toFile('public/brand/logo-dark.png');
await make(true).toFile('public/brand/logo-light.png');
const m = await sharp('public/brand/logo-light.png').metadata();
console.log('logo', m.width, m.height);
