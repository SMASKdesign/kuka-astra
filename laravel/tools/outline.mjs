import fs from 'node:fs';
const html = fs.readFileSync(process.argv[2], 'utf8');
const start = process.argv[3] ? html.indexOf(process.argv[3]) : 0;
const end = process.argv[4] ? html.indexOf(process.argv[4], start) : html.length;
const s = html.slice(start, end);
const voids = new Set(['img','br','input','meta','link','source','hr','svg']);
let depth = 0; const lines = []; let last = '';
const re = /<\/?([a-z0-9-]+)([^>]*)>|([^<]+)/gi; let m;
while ((m = re.exec(s))) {
  if (m[3]) { const t = m[3].replace(/\s+/g,' ').trim(); if (t && lines.length) lines[lines.length-1] += ' “' + t.slice(0,40) + '”'; continue; }
  const close = m[0][1] === '/'; const tag = m[1].toLowerCase();
  if (close) { depth = Math.max(0, depth-1); continue; }
  const cls = (m[2].match(/class="([^"]*)"/)||[])[1];
  const attrs = (m[2].match(/\b(id|data-[a-z-]+|role|type|name|for|aria-current|hidden|open)(="[^"]{0,30}")?/g)||[]).filter(a=>!a.startsWith('data-v')).join(' ');
  lines.push('  '.repeat(depth) + tag + (cls ? '.' + cls.trim().split(/\s+/).join('.') : '') + (attrs ? ' [' + attrs + ']' : ''));
  if (!voids.has(tag) && !m[0].endsWith('/>')) depth++;
}
console.log(lines.join('\n'));
