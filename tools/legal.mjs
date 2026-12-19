// 今の kukagold.co.jp から、買取規約とプライバシーポリシーの本文をそのまま取り出して content/legal.json に保存する。
// 文言は書き換えない（見た目だけ作り直すため）。使い方: node tools/legal.mjs
import fs from 'node:fs';

const strip = (s) =>
  s.replace(/<[^>]+>/g, '').replace(/&nbsp;/g, ' ').replace(/&amp;/g, '&').replace(/&quot;/g, '"').replace(/&#039;/g, "'").replace(/\s+/g, ' ').trim();

const result = {};
for (const page of ['terms', 'privacy']) {
  const html = await fetch(`https://kukagold.co.jp/${page}`).then((r) => r.text());
  const main = html.slice(html.indexOf('<main'), html.indexOf('</main>'));
  const blocks = [];
  for (const m of main.matchAll(/<(h1|h2|p|li|dt|dd)\b[^>]*>([\s\S]*?)<\/\1>/g)) {
    const text = strip(m[2]);
    if (text) blocks.push([m[1], text]);
  }
  result[page] = blocks;
  console.log(page, blocks.length);
}
fs.mkdirSync('content', { recursive: true });
fs.writeFileSync('content/legal.json', JSON.stringify(result, null, 1));
