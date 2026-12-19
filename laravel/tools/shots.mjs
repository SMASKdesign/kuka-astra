// Saves report screenshots of the redesign. Usage: node shots.mjs <outdir> <sharp path>
import { createRequire } from 'node:module';
import { execSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
const require = createRequire(import.meta.url);
const root = execSync('npm root -g').toString().trim();
const { chromium } = require(path.join(root, '@playwright/cli/node_modules/playwright-core'));
const sharp = require(process.argv[3]);
sharp.cache(false);
const out = process.argv[2];
fs.mkdirSync(out, { recursive: true });
const browser = await chromium.launch({ channel: 'msedge' });
const shots = [
  ['01_home_1440_top', '/', 1440, 900, false],
  ['02_home_1440_full', '/', 1440, 900, true],
  ['03_prices_1440_top', '/prices', 1440, 900, false],
  ['04_items_1440_top', '/items', 1440, 900, false],
  ['05_home_375_top', '/', 375, 812, false],
  ['06_home_1024_top', '/', 1024, 768, false],
  ['07_prices_320_top', '/prices', 320, 700, false],
];
for (const [name, url, w, h, full] of shots) {
  const page = await browser.newPage({ viewport: { width: w, height: h }, deviceScaleFactor: w < 600 ? 2 : 1 });
  await page.goto('http://127.0.0.1:5760' + url, { waitUntil: 'networkidle' });
  await page.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 400) { window.scrollTo(0, y); await new Promise((r) => setTimeout(r, 150)); } window.scrollTo(0, 0); });
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(700);
  const buf = await page.screenshot({ fullPage: full });
  const img = sharp(buf);
  await (full ? img.resize({ width: w < 600 ? 500 : 900 }) : img).jpeg({ quality: 82 }).toFile(path.join(out, name + '.jpg'));
  await page.close();
}
await browser.close();
console.log('done');
