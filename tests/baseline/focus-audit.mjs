// Lists lis-* links/buttons on staging pages that show no visible change when
// focused from the keyboard (no outline, no new box-shadow). GET-only.
// Usage: node focus-audit.mjs [--css plugin-relative-path ...]  (local plugin CSS replaces staging's copy)
import { chromium } from 'playwright';
import fs from 'fs';
const S = 'https://staging-c59c-livinginsandpointcom.wpcomstaging.com';
const REPO = new URL('../../', import.meta.url).pathname;
const local = process.argv.includes('--local');
const PAGES = ['/events/christmas-soiree-at-barrel-33/', '/events/tween-cooking-club/', '/listings/headlights-by-lily/', '/listings/local-yokel/',
  '/listings/', '/listing-category/restaurants/', '/?s=coffee', '/jobs/', '/jobs/dental-scheduling-coordinator/', '/services/event-calendar/', '/services/local-directory/'];
const b = await chromium.launch();
for (const path of PAGES) {
  const ctx = await b.newContext({ viewport: { width: Number(process.env.W || 1440), height: 900 } });
  await ctx.route('**/*', r => {
    const q = r.request(); if (q.method() !== 'GET' && q.method() !== 'HEAD') return r.abort();
    const u = new URL(q.url());
    const m = local && u.pathname.match(/\/wp-content\/(plugins\/lis-(?:directory|events)\/.*\.css)$/);
    if (m && fs.existsSync(REPO + m[1])) return r.fulfill({ contentType: 'text/css', body: fs.readFileSync(REPO + m[1], 'utf8') });
    return r.continue();
  });
  const p = await ctx.newPage();
  await p.goto(S + path + (path.includes('?') ? '&' : '?') + 'nc=fa' + Date.now(), { waitUntil: 'networkidle', timeout: 90000 });
  await p.keyboard.press('Tab');
  const bad = await p.evaluate(() => {
    const out = [];
    const els = [...document.querySelectorAll('a[href],button,summary,input:not([type=hidden]),select,textarea,[tabindex]:not([tabindex="-1"])')];
    const pick = s => [s.outlineStyle, s.outlineWidth, s.outlineColor, s.boxShadow, s.borderColor, s.backgroundColor, s.color, s.textDecorationLine].join('|');
    for (const el of els) {
      const scope = el.closest('[class*="lis-"]'); if (!scope) continue;
      if (el.closest('header,footer,#masthead,#colophon,.site-header,.site-footer')) continue;
      const r = el.getBoundingClientRect(); const cs = getComputedStyle(el);
      if (!r.width || !r.height || cs.visibility === 'hidden') continue;
      const before = pick(cs);
      el.focus({ focusVisible: true });
      if (document.activeElement !== el) continue;
      const fs2 = getComputedStyle(el);
      const ring = (fs2.outlineStyle !== 'none' && parseFloat(fs2.outlineWidth) > 0) || fs2.boxShadow !== cs.boxShadow;
      const after = pick(fs2);
      if (!(fs2.outlineStyle !== 'none' && parseFloat(fs2.outlineWidth) > 0) && fs2.boxShadow === 'none' ) {
        const cls = (el.className && el.className.baseVal === undefined ? el.className : '') || '';
        out.push({ tag: el.tagName.toLowerCase(), cls: String(cls).slice(0, 80), scope: String(scope.className).split(' ').filter(c => c.startsWith('lis-'))[0], text: (el.textContent || el.value || el.getAttribute('aria-label') || '').trim().slice(0, 30), changed: before !== after });
      }
      el.blur();
    }
    return out;
  });
  // dedupe by tag+cls
  const seen = new Map(); for (const x of bad) { const k = x.tag + '.' + x.cls; if (!seen.has(k)) seen.set(k, { ...x, n: 0 }); seen.get(k).n++; }
  console.log('\n## ' + path + ' : ' + bad.length + ' without ring');
  for (const x of seen.values()) console.log(`  ${x.n}x <${x.tag} class="${x.cls}"> in .${x.scope} "${x.text}"${x.changed ? ' (other change)' : ''}`);
  await ctx.close();
}
await b.close();
