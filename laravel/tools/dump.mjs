// Renders each public page (after JS) and saves the DOM, for reading class names. Usage: node dump.mjs <outdir>
import { createRequire } from 'node:module';
import { execSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
const require = createRequire(import.meta.url);
const root = execSync('npm root -g').toString().trim();
const { chromium } = require(path.join(root, '@playwright/cli/node_modules/playwright-core'));
const out = process.argv[2];
fs.mkdirSync(out, { recursive: true });
const pages = ['/', '/prices', '/items', '/process', '/company', '/news', '/news/news-2026-09-25', '/contact', '/faq', '/documents', '/privacy', '/terms', '/nope'];
const browser = await chromium.launch({ channel: 'msedge' });
const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });
for (const p of pages) {
  await page.goto('http://127.0.0.1:5760' + p, { waitUntil: 'networkidle' });
  await page.waitForTimeout(500);
  const html = await page.evaluate(() => document.body.outerHTML.replace(/<script[\s\S]*?<\/script>/g, '').replace(/<svg[\s\S]*?<\/svg>/g, '<svg/>'));
  fs.writeFileSync(path.join(out, (p === '/' ? 'home' : p.slice(1).replace(/\//g, '_')) + '.html'), html);
}
await browser.close();
