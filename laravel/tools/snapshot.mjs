// Writes the local preview (127.0.0.1:5760) out as a static site for a design preview on Vercel.
// Usage: node tools/snapshot.mjs <outdir>
// - pages: crawled from "/" by following same-site links (no admin, no API); saved as <path>/index.html
// - files: build/, css/, fonts/ copied whole; images only when a page or a CSS file points at them
// - every "http://127.0.0.1:5760" becomes "" so the site works at the root of any host
// - robots meta becomes noindex (Vercel also sends X-Robots-Tag: noindex, see vercel.json)
import fs from 'node:fs';
import path from 'node:path';

const ORIGIN = 'http://127.0.0.1:5760';
const PUB = path.resolve(import.meta.dirname, '../work/public_html');
const out = path.resolve(process.argv[2]);
fs.rmSync(out, { recursive: true, force: true });
fs.mkdirSync(out, { recursive: true });

const STORAGE = path.resolve(import.meta.dirname, '../work/kuka-laravel/storage/app/public');
const SKIP = /^\/(admin|api|sanctum|signage|login|logout|documents\/[^/]+\/file)(\/|$)/;
const STATIC = /^\/(build|css|fonts|images|storage|signature\.kukagold\.co\.jp)\/|^\/[^/]+\.(ico|png|jpe?g|webp|svg|txt|xml|json|webmanifest)$/i;

const pages = new Set();
const files = new Set();
const queue = ['/'];
const seen = new Set(queue);
const unescape = (s) => s.replace(/\\\//g, '/').replace(/&amp;/g, '&');

function collect(text) {
  const t = unescape(text);
  const re = /(?:http:\/\/127\.0\.0\.1:5760)?(\/(?:[A-Za-z0-9._~%\-]+\/?)*[A-Za-z0-9._~%\-]*)/g;
  // only strings that clearly are site paths: inside quotes/url()/srcset after the origin, or starting with a known folder
  const refs = new Set();
  for (const m of t.matchAll(/http:\/\/127\.0\.0\.1:5760(\/[^"'\s<>)\\,]*)?/g)) refs.add(m[1] || '/');
  for (const m of t.matchAll(/["'(\s,]((?:\/(?:build|css|fonts|images))\/[^"'\s<>)\\,]+)/g)) refs.add(m[1]);
  void re;
  return refs;
}

function addRef(raw) {
  let p = raw.split('#')[0].split('?')[0];
  try { p = decodeURI(p); } catch {}
  if (!p.startsWith('/') || p.startsWith('//')) return;
  if (STATIC.test(p)) { files.add(p); return; }
  if (SKIP.test(p)) return;
  if (/\.[a-z0-9]{2,5}$/i.test(p)) { files.add(p); return; }
  const page = p.length > 1 ? p.replace(/\/$/, '') : p;
  if (!seen.has(page)) { seen.add(page); queue.push(page); }
}

while (queue.length) {
  const p = queue.shift();
  const res = await fetch(ORIGIN + p, { redirect: 'manual', headers: { 'Accept-Language': 'ja' } });
  if (res.status !== 200 || !(res.headers.get('content-type') || '').includes('text/html')) {
    console.log('skip page', res.status, p);
    continue;
  }
  const html = await res.text();
  pages.add(p);
  for (const r of collect(html)) addRef(r);
  let outHtml = html
    .replaceAll(ORIGIN, '')
    .replaceAll('http:\\/\\/127.0.0.1:5760', '')
    .replace(/<meta name="robots" content="[^"]*">/, '<meta name="robots" content="noindex, nofollow">');
  const dest = path.join(out, p === '/' ? '' : p, 'index.html');
  fs.mkdirSync(path.dirname(dest), { recursive: true });
  fs.writeFileSync(dest, outHtml);
}

// whole folders the scripts and styles load from
// (fs.cpSync dies on this PC with Japanese folder names, so copy file by file)
const copyDir = (src, dest) => { fs.mkdirSync(dest, { recursive: true }); for (const e of fs.readdirSync(src, { withFileTypes: true })) { const a = path.join(src, e.name), b = path.join(dest, e.name); if (e.isDirectory()) copyDir(a, b); else fs.copyFileSync(a, b); } };
for (const dir of ['build', 'css', 'fonts']) copyDir(path.join(PUB, dir), path.join(out, dir));

// images and other files pointed at by pages, plus url(...) inside the CSS files
const cssRefs = (cssFile, base) => {
  const css = fs.readFileSync(cssFile, 'utf8');
  for (const m of css.matchAll(/url\(\s*["']?([^"')]+)["']?\s*\)/g)) {
    const u = m[1];
    if (/^(data:|https?:|#)/.test(u)) continue;
    const abs = u.startsWith('/') ? u : path.posix.normalize(path.posix.join(base, u));
    files.add(abs.split('?')[0].split('#')[0]);
  }
};
for (const f of fs.readdirSync(path.join(PUB, 'css'))) if (f.endsWith('.css')) cssRefs(path.join(PUB, 'css', f), '/css');
for (const f of fs.readdirSync(path.join(PUB, 'build/assets'))) if (f.endsWith('.css')) cssRefs(path.join(PUB, 'build/assets', f), '/build/assets');
// images named inside the built scripts (e.g. "/images/brand/...")
for (const f of fs.readdirSync(path.join(PUB, 'build/assets'))) if (f.endsWith('.js')) for (const r of collect(fs.readFileSync(path.join(PUB, 'build/assets', f), 'utf8'))) addRef(r);

let copied = 0;
const missing = [];
for (const p of files) {
  // /storage/... is served from the public disk (only files a page points at, e.g. the LINE QR code)
  const src = p.startsWith('/storage/') ? path.join(STORAGE, p.slice('/storage/'.length)) : path.join(PUB, p);
  if (fs.existsSync(src) && fs.statSync(src).isFile()) {
    const dest = path.join(out, p);
    if (!fs.existsSync(dest)) { fs.mkdirSync(path.dirname(dest), { recursive: true }); fs.copyFileSync(src, dest); copied++; }
  } else missing.push(p);
}

fs.writeFileSync(path.join(out, 'robots.txt'), 'User-agent: *\nDisallow: /\n');
fs.writeFileSync(path.join(out, 'vercel.json'), JSON.stringify({
  cleanUrls: true,
  trailingSlash: false,
  headers: [{ source: '/(.*)', headers: [{ key: 'X-Robots-Tag', value: 'noindex, nofollow' }] }],
}, null, 2));

console.log('pages', pages.size, [...pages].join(' '));
console.log('files copied', copied);
console.log('missing', missing.length, missing.slice(0, 30).join(' '));
