#!/usr/bin/env node
// Per-page QA capture: LIN_Theme_Migration_Plan.md §3.2 (screens), §3.3 (SEO),
// §3.4 (axe) and §3.5 (Lighthouse) in one Playwright pass, plus the §3.1
// Dembrandt token scan (tokens.json, design.md). Setup steps 7.1 and 7.7.
//
// Read-only: it loads the page like a signed-out visitor. Requests other than
// GET/HEAD to the page's own host are blocked and listed in meta.json, so the
// capture can't write to the site even if a script on the page tries to.
//
//   node capture.mjs <url> --out <dir> [--mask <css>]... [--lh-runs 3]
//                    [--storage-state <file> --state signed-in] [--skip-lighthouse] [--skip-tokens] [--perf-only]
//
// --perf-only: Lighthouse only (perf.json + meta.json), for the staging speed
// check (.github/workflows/speed.yml, setup step 7.8).
// Bot check (plan §3.2.7, answered in §7.2): use plain viewports and the
// browser's own user agent. A spoofed mobile user agent gets "Checking your
// browser..." (HTTP 403) on both production and staging.

import { chromium } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import lighthouse from 'lighthouse';
import { scanTokens, DEMBRANDT_VERSION } from './tokens.mjs';
import { mkdir, writeFile, rm } from 'node:fs/promises';
import { join } from 'node:path';
import { parseArgs } from 'node:util';

export const WIDTHS = [390, 768, 859, 861, 1024, 1440];
export const AXE_WIDTHS = [390, 1440];
const HEIGHT = 900;
const MENU_TOGGLE = '.main-header-menu-toggle, .lin-header__menu'; // Astra's, and the lin header's
// Regions that change on their own between loads. Masked in every screenshot.
const DEFAULT_MASKS = ['iframe', 'video'];

const { values: opt, positionals } = parseArgs({
  allowPositionals: true,
  options: {
    out: { type: 'string' },
    mask: { type: 'string', multiple: true, default: [] },
    'lh-runs': { type: 'string', default: '3' },
    'storage-state': { type: 'string' },
    state: { type: 'string', default: 'signed-out' },
    'skip-lighthouse': { type: 'boolean', default: false },
    'skip-tokens': { type: 'boolean', default: false },
    'perf-only': { type: 'boolean', default: false },
    'allow-writes': { type: 'boolean', default: false },
  },
});
const url = positionals[0];
if (!url || !opt.out) {
  console.error('usage: node capture.mjs <url> --out <dir> [--mask <css>]... [--lh-runs N] [--storage-state f --state name] [--skip-lighthouse] [--skip-tokens] [--perf-only]');
  process.exit(2);
}
const host = new URL(url).host;
const masks = [...DEFAULT_MASKS, ...opt.mask];
const state = opt.state;
const out = opt.out;

// Settle the page so two loads of an unchanged page render the same pixels.
const FREEZE_CSS = `*,*::before,*::after{animation:none!important;transition:none!important;caret-color:transparent!important;scroll-behavior:auto!important}`;
const INIT = () => {
  // Seeded Math.random: client-side "random start" rotations pick the same card every load.
  let s = 0x2f6b1c3d;
  Math.random = () => { s ^= s << 13; s ^= s >>> 17; s ^= s << 5; return (s >>> 0) / 4294967296; };
};

async function settle(page) {
  await page.addStyleTag({ content: FREEZE_CSS });
  // Scroll the whole page once so lazy images load, then return to the top.
  await page.evaluate(async () => {
    const step = window.innerHeight / 2;
    for (let y = 0; y < document.body.scrollHeight; y += step) { window.scrollTo(0, y); await new Promise(r => setTimeout(r, 60)); }
    window.scrollTo(0, 0);
  });
  await page.waitForLoadState('networkidle').catch(() => {});
  await page.evaluate(async () => {
    await document.fonts.ready;
    // Hidden lazy images (home page) never load, so only wait for ones with a
    // box, and never more than 15 s.
    const pending = [...document.images].filter(img => !img.complete && img.getClientRects().length);
    await Promise.race([
      Promise.all(pending.map(img => new Promise(r => { img.addEventListener('load', r); img.addEventListener('error', r); }))),
      new Promise(r => setTimeout(r, 15_000)),
    ]);
  });
  // WordPress marks images decoding="async", and a full-page shot can beat the
  // decode: the photo comes out blank. Decode everything on screen first.
  await page.evaluate(async () => {
    const shown = [...document.images].filter(img => img.complete && img.naturalWidth && img.getClientRects().length);
    for (const img of shown) img.decoding = 'sync';
    await Promise.race([Promise.all(shown.map(img => img.decode().catch(() => {}))), new Promise(r => setTimeout(r, 10_000))]);
  });
  // Chromium can keep painting part of the page as it was mid-scroll for a
  // moment (on /about/ the menu button's gradient border came out two ways,
  // ~50/50, at 768 and 859 px). 2.5 s after the scroll gave the same pixels on
  // every load; 500 ms didn't.
  await page.waitForTimeout(2500);
  // The first full-page shot can leave a large photo blank even though it is on
  // screen (/about/ at 1024 and 1440 px with the lin header, every time). A
  // throwaway shot of the window first makes Chromium paint it.
  await page.screenshot();
}

function guard(page, blocked) {
  return page.route('**/*', route => {
    const req = route.request();
    if (!opt['allow-writes'] && new URL(req.url()).host === host && !['GET', 'HEAD'].includes(req.method())) {
      blocked.push(`${req.method()} ${req.url()}`);
      return route.abort();
    }
    return route.continue();
  });
}

async function newPage(browser, width, blocked) {
  const ctx = await browser.newContext({
    viewport: { width, height: HEIGHT },
    deviceScaleFactor: 1,
    reducedMotion: 'reduce',
    ...(opt['storage-state'] ? { storageState: opt['storage-state'] } : {}),
  });
  await ctx.addInitScript(INIT);
  const page = await ctx.newPage();
  await guard(page, blocked);
  return { ctx, page };
}

async function load(page) {
  const res = await page.goto(url, { waitUntil: 'load', timeout: 90_000 });
  const title = await page.title();
  if (/checking your browser/i.test(title)) throw new Error(`Bot check blocked the capture at ${url} (HTTP ${res.status()}).`);
  return res;
}

// §3.3: the SEO fields, read from the rendered DOM.
async function readSeo(page, res) {
  const dom = await page.evaluate(() => {
    const meta = sel => document.querySelector(sel)?.getAttribute('content') ?? null;
    const abs = h => { try { const u = new URL(h, location.href); u.hash = ''; return u.href; } catch { return null; } };
    const text = el => el.textContent.replace(/\s+/g, ' ').trim();
    const schema = [...document.querySelectorAll('script[type="application/ld+json"]')].map(s => {
      try { return JSON.parse(s.textContent); } catch { return { _unparseable: s.textContent.trim().slice(0, 200) }; }
    });
    const links = [...new Set([...document.querySelectorAll('a[href]')].map(a => abs(a.getAttribute('href')))
      .filter(h => h && new URL(h).host === location.host))].sort();
    return {
      title: document.title,
      description: meta('meta[name="description"]'),
      robots: meta('meta[name="robots"]'),
      canonical: document.querySelector('link[rel="canonical"]')?.href ?? null,
      og: { title: meta('meta[property="og:title"]'), description: meta('meta[property="og:description"]'), image: meta('meta[property="og:image"]') },
      h1: [...document.querySelectorAll('h1')].map(text),
      headings: [...document.querySelectorAll('h2, h3')].map(h => `${h.tagName.toLowerCase()}: ${text(h)}`),
      schema,
      internalLinks: links,
    };
  });
  return { url, status: res.status(), xRobotsTag: res.headers()['x-robots-tag'] ?? null, ...dom };
}

// §3.4: axe violations, reduced to rule + impact + sorted targets so they diff cleanly.
async function readAxe(page) {
  const r = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa', 'best-practice']).analyze();
  return r.violations.map(v => ({
    id: v.id, impact: v.impact, help: v.help,
    targets: v.nodes.map(n => n.target.join(' ')).sort(),
  })).sort((a, b) => a.id.localeCompare(b.id));
}

// §3.5: Lighthouse at mobile settings, median of N runs. The user agent is left
// alone (emulatedUserAgent: false) so the bot check doesn't fire; screen size,
// touch and throttling are still mobile.
async function readPerf(port, runs) {
  const keys = { lcp: 'largest-contentful-paint', cls: 'cumulative-layout-shift', fcp: 'first-contentful-paint', tbt: 'total-blocking-time', si: 'speed-index' };
  const samples = [];
  for (let i = 0; i < runs; i++) {
    const r = await lighthouse(url, { port, output: 'json', logLevel: 'error', onlyCategories: ['performance'] }, {
      extends: 'lighthouse:default',
      settings: { formFactor: 'mobile', emulatedUserAgent: false, onlyCategories: ['performance'] },
    });
    const a = r.lhr.audits;
    if (r.lhr.runtimeError) throw new Error(`Lighthouse: ${r.lhr.runtimeError.message}`);
    const doc = a['network-requests']?.details?.items?.find(it => it.resourceType === 'Document');
    if (doc && doc.statusCode >= 400) throw new Error(`Lighthouse got HTTP ${doc.statusCode} for the page (bot check?).`);
    const s = { score: r.lhr.categories.performance.score, totalBytes: a['total-byte-weight'].numericValue, requests: a['network-requests']?.details?.items?.length ?? null };
    for (const [k, id] of Object.entries(keys)) s[k] = a[id].numericValue;
    samples.push(s);
  }
  const median = k => { const v = samples.map(s => s[k]).filter(x => x != null).sort((a, b) => a - b); return v.length ? v[Math.floor(v.length / 2)] : null; };
  const m = Object.fromEntries(Object.keys(samples[0]).map(k => [k, median(k)]));
  return {
    url, runs, settings: 'lighthouse mobile (simulated throttling), real user agent',
    lcpMs: Math.round(m.lcp), cls: Number(m.cls.toFixed(4)), fcpMs: Math.round(m.fcp), tbtMs: Math.round(m.tbt), siMs: Math.round(m.si),
    totalBytes: Math.round(m.totalBytes), requests: m.requests, score: m.score,
    samples,
  };
}

const port = 9300 + Math.floor(Math.random() * 500);
const browser = await chromium.launch({ args: [`--remote-debugging-port=${port}`] });
const blocked = [];
const screensDir = join(out, 'screens', state);
await rm(screensDir, { recursive: true, force: true });
await mkdir(screensDir, { recursive: true });

let seo = null;
let assets = null;
// Scripts and stylesheets the page loads, without versions or the CDN's host,
// so a plugin that starts loading on a page shows up in the diff.
const readAssets = page => page.evaluate(() => {
  const name = u => { const x = new URL(u, location.href); const m = x.pathname.match(/\/(?:wp-content|wp-includes|_inc|modules)\/.*$/); return m ? m[0].replace(/^.*?\/(_inc|modules)\//, '$1/') : x.host + x.pathname; };
  return [...new Set([...document.querySelectorAll('script[src], link[rel="stylesheet"][href]')].map(e => name(e.src || e.href)))].sort();
});
const a11y = {};
const shots = [];
try {
  for (const width of opt['perf-only'] ? [] : WIDTHS) {
    const { ctx, page } = await newPage(browser, width, blocked);
    const res = await load(page);
    await settle(page);
    const maskLocs = masks.map(m => page.locator(m));
    const shoot = async (name, fullPage = true) => {
      const file = join(screensDir, `${width}-${name}.png`);
      await page.screenshot({ path: file, fullPage, animations: 'disabled', caret: 'hide', mask: maskLocs, maskColor: '#ff00ff' });
      shots.push(`${state}/${width}-${name}.png`);
    };
    await shoot('menu-closed');
    if (width === 1440 && !seo) { seo = await readSeo(page, res); assets = await readAssets(page); }
    if (AXE_WIDTHS.includes(width)) a11y[`${state}@${width}`] = await readAxe(page);
    const toggle = page.locator(MENU_TOGGLE).first();
    if (await toggle.isVisible()) {
      await toggle.click();
      await page.waitForTimeout(600);
      // The open menu is a full-screen overlay: shoot the viewport only.
      await shoot('menu-open', false);
    }
    await ctx.close();
  }

  let perf = null;
  if (!opt['skip-lighthouse'] && state === 'signed-out') perf = await readPerf(port, Number(opt['lh-runs']));

  // §3.1: signed out only, like Lighthouse. Dembrandt runs its own browser.
  let tokens = null;
  if (!opt['skip-tokens'] && !opt['perf-only'] && state === 'signed-out') {
    const { result, designMd } = await scanTokens(url);
    await writeFile(join(out, 'tokens.json'), JSON.stringify(result, null, 2) + '\n');
    await writeFile(join(out, 'design.md'), designMd);
    tokens = `${result.colors?.palette?.length ?? 0} colors, ${result.typography?.styles?.length ?? 0} text styles`;
  }

  if (!opt['perf-only']) await writeFile(join(out, `seo${state === 'signed-out' ? '' : '.' + state}.json`), JSON.stringify(seo, null, 2) + '\n');
  if (!opt['perf-only']) await writeFile(join(out, `a11y${state === 'signed-out' ? '' : '.' + state}.json`), JSON.stringify(a11y, null, 2) + '\n');
  if (assets && state === 'signed-out') await writeFile(join(out, 'assets.json'), JSON.stringify(assets, null, 2) + '\n');
  if (perf) await writeFile(join(out, 'perf.json'), JSON.stringify(perf, null, 2) + '\n');
  await writeFile(join(out, `meta${state === 'signed-out' ? '' : '.' + state}.json`), JSON.stringify({
    url, state, capturedAt: new Date().toISOString(), widths: WIDTHS, axeWidths: AXE_WIDTHS, masks,
    browser: browser.version(), dembrandt: tokens ? DEMBRANDT_VERSION : null, blockedRequests: [...new Set(blocked)], screens: shots,
  }, null, 2) + '\n');
  console.log(`captured ${url} -> ${out} (${shots.length} screens, ${Object.values(a11y).flat().length} axe violations${perf ? `, LCP ${perf.lcpMs} ms, CLS ${perf.cls}, ${perf.totalBytes} B` : ''}${tokens ? `, tokens: ${tokens}` : ''})`);
  if (blocked.length) console.log(`blocked ${new Set(blocked).size} write request(s); see meta.json`);
} finally {
  await browser.close();
}
