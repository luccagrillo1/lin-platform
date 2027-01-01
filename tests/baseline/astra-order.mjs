#!/usr/bin/env node
// Load-order test for the Astra dependency audit (docs/theme/audits/2026-12-23-astra-dependency.md).
// For each staging page: the page as served, and the same HTML with every lin stylesheet
// (<link id="lin-*-css"> plus its inline <style>) moved in the browser to just before
// Astra's main.min.css, as if lin's CSS printed first. 10 screens each, like capture.mjs:
// full page at 390, 768, 859, 861, 1024, 1440 and the open phone menu where it shows.
// Only the copy in the browser changes; the site is only read (GET, writes blocked).
// Usage: node astra-order.mjs <out-dir> [slug ...]   (env MOVE=lin-about,lin-x to move only those)
import { chromium } from '@playwright/test';
import { mkdir, writeFile, readFile } from 'node:fs/promises';
import { PNG } from 'pngjs';
import pixelmatch from 'pixelmatch';
import { PAGES, withNc, STAGING } from './astra-pages.mjs';

const OUT = process.argv[2] || 'astra-order';
const only = process.argv.slice(3);
const MOVE = process.env.MOVE ? process.env.MOVE.split(',') : null;
const host = new URL(STAGING).host;
const WIDTHS = [390, 768, 859, 861, 1024, 1440];
const MENU_TOGGLE = '.main-header-menu-toggle, .lin-header__menu';
const FREEZE = '*,*::before,*::after{animation:none!important;transition:none!important;caret-color:transparent!important;scroll-behavior:auto!important}';
const INIT = () => { let s = 0x2f6b1c3d; Math.random = () => { s ^= s << 13; s ^= s >>> 17; s ^= s << 5; return (s >>> 0) / 4294967296; }; };

export function linFirst(html, move) {
  const re = /<link rel=['"]stylesheet['"] id=['"](lin-[\w-]+)-css['"][^>]*>\s*(?:<style id=['"]\1-inline-css['"][^>]*>[\s\S]*?<\/style>)?/g;
  const moved = []; let block = '';
  html = html.replace(re, (m, h) => { if (move && !move.includes(h)) return m; moved.push(h); block += m + '\n'; return ''; });
  const at = html.search(/<link rel=['"]stylesheet['"] id=['"]astra-theme-css-css['"]/);
  if (at < 0 || !moved.length) return { html, moved: [] };
  return { html: html.slice(0, at) + block + html.slice(at), moved };
}

async function shoot(browser, url, width, variant, dir) {
  const ctx = await browser.newContext({ viewport: { width, height: 900 }, deviceScaleFactor: 1, reducedMotion: 'reduce' });
  await ctx.addInitScript(INIT);
  let moved = [];
  await ctx.route('**/*', async route => {
    const req = route.request();
    if (new URL(req.url()).host === host && !['GET', 'HEAD'].includes(req.method())) return route.abort();
    if (req.isNavigationRequest() && req.frame() === req.frame().page().mainFrame() && variant === 'lin-first') {
      const res = await route.fetch();
      const r = linFirst(await res.text(), MOVE); moved = r.moved;
      return route.fulfill({ response: res, body: r.html });
    }
    return route.continue();
  });
  const page = await ctx.newPage();
  await page.goto(url, { waitUntil: 'load', timeout: 90000 });
  if (/checking your browser/i.test(await page.title())) throw new Error('bot check at ' + url);
  await page.addStyleTag({ content: FREEZE });
  await page.evaluate(async () => { const st = innerHeight / 2; for (let y = 0; y < document.body.scrollHeight; y += st) { scrollTo(0, y); await new Promise(r => setTimeout(r, 60)); } scrollTo(0, 0); });
  await page.waitForLoadState('networkidle').catch(() => {});
  await page.evaluate(async () => { await document.fonts.ready; const p = [...document.images].filter(i => !i.complete && i.getClientRects().length); await Promise.race([Promise.all(p.map(i => new Promise(r => { i.onload = i.onerror = r; }))), new Promise(r => setTimeout(r, 15000))]); });
  await page.waitForTimeout(2500);
  const mask = [page.locator('iframe'), page.locator('video')];
  const files = [];
  const f1 = `${dir}/${width}-menu-closed-${variant}.png`;
  await page.screenshot({ path: f1, fullPage: true, animations: 'disabled', caret: 'hide', mask, maskColor: '#ff00ff' }); files.push(['menu-closed', f1]);
  const toggle = page.locator(MENU_TOGGLE).first();
  if (await toggle.isVisible().catch(() => false)) {
    await toggle.click(); await page.waitForTimeout(600);
    const f2 = `${dir}/${width}-menu-open-${variant}.png`;
    await page.screenshot({ path: f2, fullPage: false, animations: 'disabled', caret: 'hide', mask, maskColor: '#ff00ff' }); files.push(['menu-open', f2]);
  }
  await ctx.close();
  return { files, moved };
}

async function compare(a, b, diffFile) {
  const A = PNG.sync.read(await readFile(a)), B = PNG.sync.read(await readFile(b));
  if (A.width !== B.width || A.height !== B.height) return `size ${A.width}x${A.height} vs ${B.width}x${B.height}`;
  const D = new PNG({ width: A.width, height: A.height });
  const n = pixelmatch(A.data, B.data, D.data, A.width, A.height, { threshold: 0.1 });
  if (n) await writeFile(diffFile, PNG.sync.write(D));
  return n;
}

const browser = await chromium.launch();
const results = {};
for (const [slug, path] of Object.entries(PAGES)) {
  if (only.length && !only.includes(slug)) continue;
  const dir = `${OUT}/${slug}`; await mkdir(dir, { recursive: true });
  const r = { path, screens: {}, moved: null };
  for (const w of WIDTHS) {
    const tag = 'ao' + Date.now();
    const a = await shoot(browser, withNc(path, tag + 'a'), w, 'as-is', dir);
    const b = await shoot(browser, withNc(path, tag + 'b'), w, 'lin-first', dir);
    r.moved = b.moved;
    for (const [name, fa] of a.files) {
      const fb = b.files.find(x => x[0] === name);
      r.screens[`${w}-${name}`] = fb ? await compare(fa, fb[1], `${dir}/${w}-${name}-diff.png`) : 'missing in lin-first';
    }
    for (const [name] of b.files) if (!a.files.find(x => x[0] === name)) r.screens[`${w}-${name}`] = 'missing in as-is';
  }
  const vals = Object.values(r.screens);
  r.identical = vals.filter(v => v === 0).length + '/' + vals.length;
  results[slug] = r;
  console.log(slug, r.identical, JSON.stringify(r.moved), JSON.stringify(r.screens));
  await writeFile(`${OUT}/results.json`, JSON.stringify(results, null, 1));
}
await browser.close();
