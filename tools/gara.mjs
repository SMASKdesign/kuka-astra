// 店の内装から取った背景の柄を SVG で書き出す（public/gara）。乱数は固定なので毎回同じ形になる。
//  facet.svg … 琥珀色に光る、切子のように折れた壁（三角の面が数か所から放射状に集まる）
//  hex.svg   … 六角に彫った木の柱（縦長の六角を互い違いに、上が明るく下が暗い彫り）
//  herring.svg … ヘリンボーンの床（ごく薄い木目の板）
import fs from 'node:fs';

let seed = 7;
const rnd = () => ((seed = (seed * 16807) % 2147483647) / 2147483647);
fs.mkdirSync('public/gara', { recursive: true });

// ---- facet: 1200x800 を、放射の中心を数個置いて三角形で埋める
{
  const W = 1200, H = 800;
  const centers = [[180, 220], [560, 120], [930, 300], [330, 620], [780, 640], [1150, 700], [-40, 760], [1240, 60]];
  // 格子点をずらして並べ、各点を近い中心へ少し引き寄せる → 放射状の折れ目
  const cols = 15, rows = 11;
  const pts = [];
  for (let r = 0; r <= rows; r++) {
    const row = [];
    for (let c = 0; c <= cols; c++) {
      let x = (c / cols) * W + (r % 2 ? W / cols / 2 : 0) + (rnd() - 0.5) * 40;
      let y = (r / rows) * H + (rnd() - 0.5) * 40;
      if (c === 0) x = 0; if (c === cols) x = W; if (r === 0) y = 0; if (r === rows) y = H;
      let best = centers[0], bd = 1e9;
      for (const ct of centers) { const d = Math.hypot(ct[0] - x, ct[1] - y); if (d < bd) { bd = d; best = ct; } }
      const pull = Math.max(0, 1 - bd / 260) * 0.55;
      if (c > 0 && c < cols && r > 0 && r < rows) { x += (best[0] - x) * pull; y += (best[1] - y) * pull; }
      row.push([x, y]);
    }
    pts.push(row);
  }
  const light = [-0.55, -0.8]; // 光は左上から（壁の上の間接照明）
  const tris = [];
  for (let r = 0; r < rows; r++) for (let c = 0; c < cols; c++) {
    const a = pts[r][c], b = pts[r][c + 1], d = pts[r + 1][c], e = pts[r + 1][c + 1];
    tris.push([a, b, e], [a, e, d]);
  }
  const shapes = tris.map(([p, q, s]) => {
    // 面の向きを疑似的に決め、光との角度で明るさを変える
    const nx = (q[1] - p[1]) - (s[1] - p[1]) + (rnd() - 0.5) * 60;
    const ny = (s[0] - p[0]) - (q[0] - p[0]) + (rnd() - 0.5) * 60;
    const len = Math.hypot(nx, ny) || 1;
    const lit = Math.max(0, (nx / len) * light[0] + (ny / len) * light[1]);
    const cy = (p[1] + q[1] + s[1]) / 3;
    const top = 1 - cy / H; // 上ほど照明に近い
    const o = (0.05 + lit * 0.5 + top * 0.25).toFixed(3);
    return `<polygon points="${[p, q, s].map((v) => v.map((n) => n.toFixed(1)).join(',')).join(' ')}" fill-opacity="${o}"/>`;
  });
  fs.writeFileSync('public/gara/facet.svg',
    `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${W} ${H}" preserveAspectRatio="xMidYMid slice"><g fill="#E2C38A" stroke="#1B1A18" stroke-opacity=".35" stroke-width=".6">${shapes.join('')}</g></svg>`);
}

// ---- hex: 縦長の六角 48x64 のタイル。彫りの陰影を上下のグラデーションで出す
{
  const w = 48, h = 56;
  const hex = (x, y) => `M${x},${y - h / 2} L${x + w / 2},${y - h / 4} L${x + w / 2},${y + h / 4} L${x},${y + h / 2} L${x - w / 2},${y + h / 4} L${x - w / 2},${y - h / 4} Z`;
  const tileW = w, tileH = h * 1.5;
  // 六角ごとに別の path にして、彫りの陰影（上が明るく下が暗い）を1つずつに付ける
  const paths = [hex(0, 0), hex(w, 0), hex(w / 2, h * 0.75), hex(0, h * 1.5), hex(w, h * 1.5)]
    .map((d) => `<path d="${d}"/>`).join('');
  fs.writeFileSync('public/gara/hex.svg',
    `<svg xmlns="http://www.w3.org/2000/svg" width="${tileW}" height="${tileH}" viewBox="0 0 ${tileW} ${tileH}"><defs><linearGradient id="g" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fff" stop-opacity=".5"/><stop offset=".45" stop-color="#fff" stop-opacity="0"/><stop offset="1" stop-color="#000" stop-opacity=".28"/></linearGradient></defs><g fill="url(#g)" stroke="#8A6224" stroke-opacity=".3" stroke-width="1">${paths}</g></svg>`);
}

// ---- 床: 斜めの板を列ごとに向きを変えて並べる（シェブロンの寄木）
{
  const c = 64, p = 26; // 列の幅、板の幅（縦方向の周期）
  let body = '';
  for (let k = -4; k <= 4; k++) {
    const y = k * p;
    body += `<path d="M0,${y} L${c},${y + c}"/><path d="M${c},${y + c} L${2 * c},${y}"/>`;
  }
  body += `<path d="M${c},0 V${p}"/>`;
  fs.writeFileSync('public/gara/herring.svg',
    `<svg xmlns="http://www.w3.org/2000/svg" width="${2 * c}" height="${p}" viewBox="0 0 ${2 * c} ${p}"><g fill="none" stroke="#8A6224" stroke-opacity=".18" stroke-width="1">${body}</g></svg>`);
}
console.log('gara ok');
