#!/usr/bin/env node
// What each lin page on staging still takes from Astra's CSS.
// For every page in astra-pages.mjs, at 1440 and 390 px: lists the stylesheets in
// print order, then switches Astra's sheets off in the browser (sheet.disabled, no
// reload, nothing sent to the site) and records which elements inside #content change
// their computed style, and which Astra selectors set those properties.
// GET only. Usage: node astra-deps.mjs <out.json> [slug ...]
// See docs/theme/audits/2026-12-23-astra-dependency.md.
import { chromium } from '@playwright/test';
import { writeFile } from 'node:fs/promises';
import { PAGES, withNc, STAGING } from './astra-pages.mjs';

const out = process.argv[2] || 'astra-deps.json';
const only = process.argv.slice(3);
const host = new URL(STAGING).host;
const PROPS = ['display', 'position', 'float', 'width', 'max-width', 'margin-top', 'margin-right', 'margin-bottom', 'margin-left',
  'padding-top', 'padding-right', 'padding-bottom', 'padding-left', 'font-family', 'font-size', 'font-weight', 'line-height',
  'letter-spacing', 'text-transform', 'text-decoration-line', 'color', 'background-color', 'border-top-width', 'border-top-color',
  'border-radius', 'box-shadow', 'flex-direction', 'flex-wrap', 'justify-content', 'align-items', 'gap', 'grid-template-columns', 'outline-style', 'opacity'];

async function audit(page, scope) {
  return page.evaluate(([PROPS, scope]) => {
    const isAstra = s => {
      const n = s.ownerNode; const id = (n && n.id) || ''; const href = s.href || '';
      if (href.includes('/themes/astra/')) return true;
      if (/^astra/.test(id)) return true;
      if (/^woocommerce-(general|layout|smallscreen)-inline-css$/.test(id)) return true; // Astra's WooCommerce inline CSS
      return false;
    };
    const label = s => (s.ownerNode && s.ownerNode.id) || (s.href || 'inline').split('/').slice(-1)[0];
    const sheets = [...document.styleSheets].map(s => ({ id: label(s), href: s.href ? s.href.replace(location.origin, '') : null, astra: isAstra(s), lin: /\/themes\/lin\//.test(s.href || '') || /^lin-/.test(label(s)) }));
    const astraSheets = [...document.styleSheets].filter(isAstra);
    // Astra rules that are live now (media matches) and match something in #content.
    const root = document.querySelector(scope) || document.body;
    const rules = [];
    const walk = (list, sheet) => { for (const r of list) {
      if (r.type === 1) rules.push({ r, sheet });
      else if (r.type === 4) { if (matchMedia(r.media.mediaText).matches) walk(r.cssRules, sheet); }
      else if (r.type === 12 || r.cssRules) { try { walk(r.cssRules, sheet); } catch (e) {} }
    } };
    for (const s of astraSheets) { try { walk(s.cssRules, s); } catch (e) {} }
    const matched = []; const rulesOf = new Map();
    for (const { r, sheet } of rules) {
      let all; try { all = [...document.querySelectorAll(r.selectorText)]; } catch (e) { continue; }
      const m = { sel: r.selectorText.slice(0, 160), sheet: label(sheet), props: [...r.style], r };
      for (const e of all) { if (!rulesOf.has(e)) rulesOf.set(e, []); rulesOf.get(e).push(m); }
      const els = all.filter(e => root.contains(e));
      if (els.length) matched.push({ ...m, n: els.length, props: m.props.slice(0, 12) });
    }
    const sets = (m, p) => m.props.some(x => x === p || x.startsWith(p + '-') || p.startsWith(x + '-'));
    // Computed style before/after switching Astra off.
    const els = [root, ...root.querySelectorAll('*')].filter(e => !e.closest('svg') || e.tagName === 'svg').slice(0, 6000);
    const snap = () => els.map(e => { const c = getComputedStyle(e); return PROPS.map(p => c.getPropertyValue(p)); });
    const a = snap();
    astraSheets.forEach(s => { s.disabled = true; });
    const b = snap();
    astraSheets.forEach(s => { s.disabled = false; });
    const changedProps = {}; const changedEls = new Set(); const bySel = new Map();
    const path = e => { let s = e.tagName.toLowerCase(); if (e.id) s += '#' + e.id; const c = [...e.classList].slice(0, 3); if (c.length) s += '.' + c.join('.'); return s; };
    const samples = [];
    els.forEach((e, i) => PROPS.forEach((p, j) => {
      if (a[i][j] === b[i][j]) return;
      changedProps[p] = (changedProps[p] || 0) + 1; changedEls.add(e);
      if (samples.length < 40) samples.push(`${path(e)} ${p}: ${a[i][j]} -> ${b[i][j]}`);
      for (let x = e, up = 0; x; x = x.parentElement, up++) {
        const hit = (rulesOf.get(x) || []).filter(m => sets(m, p));
        if (hit.length) { for (const m of hit) { const k = (up ? 'inherited from ' : '') + m.sheet + ' | ' + m.sel; bySel.set(k, (bySel.get(k) || 0) + 1); } break; }
      }
    }));
    // --ast-* custom properties used by lin CSS, page content and lin markup.
    const astVarsInLin = new Set();
    for (const s of document.styleSheets) { if (!/\/themes\/lin\//.test(s.href || '') && !/^lin-/.test(label(s))) continue; try { for (const m of [...s.cssRules].map(r => r.cssText).join('\n').matchAll(/var\(\s*(--ast-[\w-]+)/g)) astVarsInLin.add(m[1]); } catch (e) {} }
    const astVarsInContent = new Set();
    for (const e of root.querySelectorAll('[style*="--ast-"]')) for (const m of e.getAttribute('style').matchAll(/(--ast-[\w-]+)/g)) astVarsInContent.add(m[1]);
    const astClassesInContent = {};
    for (const e of root.querySelectorAll('[class*="ast-"]')) for (const c of e.classList) if (/^ast-|ast-global-color/.test(c)) astClassesInContent[c] = (astClassesInContent[c] || 0) + 1;
    return {
      body: document.body.className,
      sheets,
      astraRulesLive: rules.length,
      astraRulesMatchingContent: matched.length,
      topMatched: matched.sort((x, y) => y.n - x.n).slice(0, 25).map(m => `${m.n}× ${m.sheet} | ${m.sel} {${m.props.join(',')}}`),
      elementsChecked: els.length,
      elementsChangedWithoutAstra: changedEls.size,
      changedProps,
      selectorsBehindChanges: [...bySel].sort((x, y) => y[1] - x[1]).slice(0, 30).map(([k, v]) => `${v}× ${k}`),
      samples,
      astVarsInLin: [...astVarsInLin], astVarsInContent: [...astVarsInContent], astClassesInContent,
    };
  }, [PROPS, scope]);
}

const browser = await chromium.launch();
const results = {};
for (const [slug, path] of Object.entries(PAGES)) {
  if (only.length && !only.includes(slug)) continue;
  results[slug] = { path };
  for (const width of [1440, 390]) {
    const ctx = await browser.newContext({ viewport: { width, height: 900 }, deviceScaleFactor: 1, reducedMotion: 'reduce' });
    await ctx.route('**/*', r => (new URL(r.request().url()).host === host && !['GET', 'HEAD'].includes(r.request().method())) ? r.abort() : r.continue());
    const page = await ctx.newPage();
    const res = await page.goto(withNc(path, 'ad' + Date.now()), { waitUntil: 'networkidle', timeout: 90000 }).catch(e => null);
    if (/checking your browser/i.test(await page.title())) throw new Error('bot check at ' + path);
    await page.waitForTimeout(1500);
    results[slug][width] = { status: res && res.status(), ...(await audit(page, slug.includes('lin-header') ? 'body' : '#content')) };
    console.log(slug, width, results[slug][width].elementsChangedWithoutAstra, '/', results[slug][width].elementsChecked, 'changed;', results[slug][width].astraRulesMatchingContent, 'Astra rules match #content');
    await ctx.close();
  }
}
await writeFile(out, JSON.stringify(results, null, 1));
await browser.close();
