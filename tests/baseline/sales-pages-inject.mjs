// The sales pages before migrations/2026-12-23-sales-pages.php is applied: loads
// each staging page as it is (Astra's page.php), then again with what its lin
// template changes injected (body classes, .lin-plain, the entry header's class
// attribute, the template's CSS and the shared .lin-page tap rules), and
// compares the two: the same 10 screens capture.mjs takes (full page at 390,
// 768, 859, 861, 1024, 1440 px; viewport with the menu open where the toggle
// shows) pixel by pixel, axe at 390 and 1440 px, and the H1s. GET-only: any
// other request is aborted.
// Usage: node sales-pages-inject.mjs [out-dir] [base-url] [slug...]
// CONTROL=1 loads the page twice without injecting, to see what changes on its own.
// SAME_LOAD=1 takes the full-page shots, H1s and axe before and after in ONE load
// (shoot, inject, settle again, shoot), for pages whose server picks random
// content on every load (List your business: its hero cards). The menu-open
// shots still use two loads: the open menu covers the content.
import { chromium } from 'playwright';
import AxeBuilder from '@axe-core/playwright';
import fs from 'fs'; import { PNG } from 'pngjs'; import pixelmatch from 'pixelmatch';

const OUT = process.argv[2] || '/tmp/sales-pages-inject';
const S = process.argv[3] || 'https://staging-c59c-livinginsandpointcom.wpcomstaging.com';
const ONLY = process.argv.slice(4);
const WIDTHS = [390, 768, 859, 861, 1024, 1440], AXE = [390, 1440], HEIGHT = 900;
const MENU_TOGGLE = '.main-header-menu-toggle, .lin-header__menu';
// /services/local-directory/list-your-business/how-it-works/ isn't here: lis-directory 301s it
// to List your business before any template loads.
const PAGES = [
  { slug: 'get-verified', path: '/services/local-directory/get-verified/', tpl: 'page-plain' },
  { slug: 'list-your-business', path: '/services/local-directory/list-your-business/', tpl: 'page-plain' },
  { slug: 'sponsor', path: '/sponsor/', tpl: 'page-plain' },
  { slug: 'add-listing', path: '/services/local-directory/add-listing/', tpl: 'page-plain-noheader' },
  { slug: 'edit-listing', path: '/services/local-directory/edit-listing/', tpl: 'page-plain' },
].filter(p => !ONLY.length || ONLY.includes(p.slug));
const css = name => fs.readFileSync(new URL(`../../themes/lin/assets/css/${name}.css`, import.meta.url), 'utf8');
// Same as wp_add_inline_style() in themes/lin/inc/templates.php.
const TAP = '.lin-page{-webkit-tap-highlight-color:transparent}'
  + '.lin-page :is(a,button,summary,label,[role="button"],input[type="submit"]){touch-action:manipulation}'
  + '.lin-page :is(button,.wp-block-button__link,[role="button"],input[type="submit"]){-webkit-user-select:none;user-select:none}';
const FREEZE = '*,*::before,*::after{animation:none!important;transition:none!important;caret-color:transparent!important}';
const INIT = () => { let s = 0x2f6b1c3d; Math.random = () => { s ^= s << 13; s ^= s >>> 17; s ^= s << 5; return (s >>> 0) / 4294967296; }; };

async function settle(page) {
  await page.addStyleTag({ content: FREEZE });
  await page.evaluate(async () => {
    const step = window.innerHeight / 2;
    for (let y = 0; y < document.body.scrollHeight; y += step) { window.scrollTo(0, y); await new Promise(r => setTimeout(r, 60)); }
    window.scrollTo(0, 0);
  });
  await page.waitForLoadState('networkidle').catch(() => {});
  await page.evaluate(async () => {
    await document.fonts.ready;
    const pending = [...document.images].filter(i => !i.complete && i.getClientRects().length);
    await Promise.race([Promise.all(pending.map(i => new Promise(r => { i.addEventListener('load', r); i.addEventListener('error', r); }))), new Promise(r => setTimeout(r, 15000))]);
    const shown = [...document.images].filter(i => i.complete && i.naturalWidth && i.getClientRects().length);
    for (const i of shown) i.decoding = 'sync';
    await Promise.race([Promise.all(shown.map(i => i.decode().catch(() => {}))), new Promise(r => setTimeout(r, 10000))]);
  });
  await page.waitForTimeout(2500);
  await page.screenshot();
}

// What the lin template prints differently from Astra's page.php.
async function inject(page, tpl) {
  const r = await page.evaluate(tpl => {
    const c = document.body.classList;
    c.remove('page-template-default');
    c.add('page-template', 'page-template-templates', `page-template-${tpl}`, `page-template-templates${tpl}-php`, 'lin-page', `lin-page-${tpl}`);
    const art = document.querySelector('#primary article');
    art.querySelector('.entry-content').classList.add('lin-plain');
    const head = art.querySelector(':scope > header.entry-header');
    if (head) head.className = 'entry-header';
    return { header: !!head };
  }, tpl);
  if ((tpl === 'page-plain-noheader') === r.header) throw new Error(`${tpl}: Astra's entry header is ${r.header ? 'there' : 'missing'}, the template disagrees`);
  await page.addStyleTag({ content: css(tpl) });
  await page.addStyleTag({ content: TAP });
}

const axe = async page => (await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa', 'best-practice']).analyze())
  .violations.flatMap(v => v.nodes.map(n => `${v.id} ${n.target.join(' ')}`)).sort();

const browser = await chromium.launch();
async function run(p, width, after, dir) {
  const ctx = await browser.newContext({ viewport: { width, height: HEIGHT }, deviceScaleFactor: 1, reducedMotion: 'reduce' });
  await ctx.addInitScript(INIT);
  await ctx.route('**/*', r => (['GET', 'HEAD'].includes(r.request().method()) ? r.continue() : r.abort()));
  const page = await ctx.newPage();
  const res = await page.goto(`${S}${p.path}?nc=sp${Date.now()}`, { waitUntil: 'load', timeout: 90000 });
  if (res.status() !== 200 || /checking your browser/i.test(await page.title())) throw new Error(`${p.path}: HTTP ${res.status()}`);
  if (after && !process.env.CONTROL) await inject(page, p.tpl);
  await settle(page);
  const tag = after ? 'after' : 'before', files = {};
  const shoot = async (name, fullPage = true) => {
    files[name] = `${dir}/${width}-${name}-${tag}.png`;
    await page.screenshot({ path: files[name], fullPage, animations: 'disabled', caret: 'hide', mask: [page.locator('iframe'), page.locator('video')], maskColor: '#ff00ff' });
  };
  await shoot('menu-closed');
  const h1 = await page.evaluate(() => [...document.querySelectorAll('h1')].map(e => e.textContent.trim()));
  const a = AXE.includes(width) ? await axe(page) : null;
  const toggle = page.locator(MENU_TOGGLE).first();
  if (await toggle.isVisible()) { await toggle.click(); await page.waitForTimeout(600); await shoot('menu-open', false); }
  await ctx.close();
  return { files, h1, axe: a };
}

async function sameLoad(p, width, dir) {
  const ctx = await browser.newContext({ viewport: { width, height: HEIGHT }, deviceScaleFactor: 1, reducedMotion: 'reduce' });
  await ctx.addInitScript(INIT);
  await ctx.route('**/*', r => (['GET', 'HEAD'].includes(r.request().method()) ? r.continue() : r.abort()));
  const page = await ctx.newPage();
  const res = await page.goto(`${S}${p.path}?nc=sl${Date.now()}`, { waitUntil: 'load', timeout: 90000 });
  if (res.status() !== 200 || /checking your browser/i.test(await page.title())) throw new Error(`${p.path}: HTTP ${res.status()}`);
  const out = {};
  for (const tag of ['before', 'after']) {
    if (tag === 'after' && !process.env.CONTROL) await inject(page, p.tpl);
    await settle(page);
    const file = `${dir}/${width}-menu-closed-${tag}.png`;
    await page.screenshot({ path: file, fullPage: true, animations: 'disabled', caret: 'hide', mask: [page.locator('iframe'), page.locator('video')], maskColor: '#ff00ff' });
    const h1 = await page.evaluate(() => [...document.querySelectorAll('h1')].map(e => e.textContent.trim()));
    out[tag] = { file, h1, axe: AXE.includes(width) ? await axe(page) : null };
  }
  await ctx.close();
  return out;
}

function compare(fa, fb, diffFile) {
  const A = PNG.sync.read(fs.readFileSync(fa)), B = PNG.sync.read(fs.readFileSync(fb));
  if (A.width !== B.width || A.height !== B.height) return `size ${A.width}x${A.height} vs ${B.width}x${B.height}`;
  const D = new PNG({ width: A.width, height: A.height });
  const n = pixelmatch(A.data, B.data, D.data, A.width, A.height, { threshold: 0.1 });
  if (n) fs.writeFileSync(diffFile, PNG.sync.write(D));
  return n;
}

let bad = 0;
const summary = [];
for (const p of PAGES) {
  const dir = `${OUT}/${p.slug}`; fs.mkdirSync(dir, { recursive: true });
  const row = { slug: p.slug, tpl: p.tpl, screens: 0, identical: 0, changed: {}, newAxe: [], goneAxe: [], h1: null };
  for (const w of WIDTHS) {
    const b = await run(p, w, false, dir), a = await run(p, w, true, dir);
    if (process.env.SAME_LOAD) {
      const s = await sameLoad(p, w, dir);
      b.files['menu-closed'] = s.before.file; b.h1 = s.before.h1; b.axe = s.before.axe;
      a.files['menu-closed'] = s.after.file; a.h1 = s.after.h1; a.axe = s.after.axe;
    }
    for (const name of Object.keys(b.files)) {
      row.screens++;
      const d = a.files[name] ? compare(b.files[name], a.files[name], `${dir}/${w}-${name}-diff.png`) : 'missing after';
      if (d === 0) row.identical++; else row.changed[`${w}-${name}`] = d;
    }
    if (Object.keys(a.files).length !== Object.keys(b.files).length) row.changed[`${w}-menu-open`] = 'toggle differs';
    if (JSON.stringify(a.h1) !== JSON.stringify(b.h1)) row.changed[`${w}-h1`] = { before: b.h1, after: a.h1 };
    if (w === 1440) row.h1 = b.h1;
    if (b.axe) {
      row.newAxe.push(...a.axe.filter(x => !b.axe.includes(x)).map(x => `${w}: ${x}`));
      row.goneAxe.push(...b.axe.filter(x => !a.axe.includes(x)).map(x => `${w}: ${x}`));
    }
  }
  if (Object.keys(row.changed).length || row.newAxe.length) bad++;
  console.log(JSON.stringify(row));
  summary.push(row);
}
fs.writeFileSync(`${OUT}/summary.json`, JSON.stringify(summary, null, 2) + '\n');
await browser.close();
process.exit(bad ? 1 : 0);
