// Prices print check: render /prices in print media as-is (A), and with the new CSS removed and the old bundle set back to media=all (B). Compare pixels.
import { createRequire } from 'node:module';
import { execSync } from 'node:child_process';
import path from 'node:path';
const require = createRequire(import.meta.url);
const root = execSync('npm root -g').toString().trim();
const { chromium } = require(path.join(root, '@playwright/cli/node_modules/playwright-core'));
const sharp = require(process.argv[3]);
const out = process.argv[2];
const browser = await chromium.launch({ channel: 'msedge' });
for (const orient of ['portrait', 'landscape']) {
  const page = await browser.newPage({ viewport: { width: orient === 'portrait' ? 794 : 1123, height: 1100 } });
  await page.goto('http://127.0.0.1:5760/prices', { waitUntil: 'networkidle' });
  await page.evaluate((o) => { document.body.dataset.pricesPrintOrientation = o; }, orient);
  await page.emulateMedia({ media: 'print' });
  await page.waitForTimeout(400);
  const a = await page.screenshot({ fullPage: true });
  await page.evaluate(() => {
    document.querySelectorAll('link[href*="kuka-astra.css"], link[href*="fonts/astra"]').forEach((l) => l.remove());
    document.querySelectorAll('link[rel=stylesheet][href*="/build/assets/public-"]').forEach((l) => l.removeAttribute('media'));
  });
  await page.waitForTimeout(600);
  const b = await page.screenshot({ fullPage: true });
  const ra = await sharp(a).raw().toBuffer({ resolveWithObject: true });
  const rb = await sharp(b).raw().toBuffer({ resolveWithObject: true });
  let diff = 0;
  if (ra.info.width === rb.info.width && ra.info.height === rb.info.height) {
    for (let i = 0; i < ra.data.length; i++) if (ra.data[i] !== rb.data[i]) diff++;
  } else diff = -1;
  console.log(orient, 'A', ra.info.width + 'x' + ra.info.height, 'B', rb.info.width + 'x' + rb.info.height, 'differing bytes', diff);
  await sharp(a).resize(400).png().toFile(path.join(out, 'print-' + orient + '.png'));
  await page.close();
}
await browser.close();
