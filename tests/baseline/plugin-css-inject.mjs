// Swaps staging's lis-directory / lis-events CSS for this checkout's copy and
// pixel-diffs each page with and without, nothing focused. GET-only.
// Usage: node plugin-css-inject.mjs <out-dir> [path ...]
// ICON_MAP=<map.json> (from category-icon-map.php) also rewrites the listings archive's
// category badges in the page HTML to the markup this checkout prints (lis-directory 0.88.4).
// lin's page CSS (themes/lin/assets/css/*.css) is swapped too. TABBAR=1 also swaps the phone
// tab bar's inline <style id="lis-tabbar-css"> for this checkout's (includes/phone-tabbar.php).
// HIDE_FIXED=1 hides the tab bar and Jetpack's #infinite-footer in both shots: a full-page
// capture draws fixed elements at the page's end, so they'd move when the height changes.
// When the heights differ, the rows both shots have are compared too (changedPixelsTop).
import { chromium } from 'playwright';
import fs from 'fs'; import { PNG } from 'pngjs'; import pixelmatch from 'pixelmatch';
const S = 'https://staging-c59c-livinginsandpointcom.wpcomstaging.com';
const REPO = new URL('../../', import.meta.url).pathname;
const OUT = process.argv[2] || '/tmp/plugin-css-inject';
const PAGES = process.argv.slice(3).length ? process.argv.slice(3) : ['/events/christmas-soiree-at-barrel-33/', '/events/tween-cooking-club/', '/listings/', '/listings/headlights-by-lily/', '/?s=coffee', '/jobs/', '/services/event-calendar/', '/services/local-directory/'];
const ICON_MAP = process.env.ICON_MAP ? JSON.parse(fs.readFileSync(process.env.ICON_MAP, 'utf8')) : null;
const TABBAR = process.env.TABBAR ? fs.readFileSync(REPO + 'plugins/lis-directory/includes/phone-tabbar.php', 'utf8').match(/<style id="lis-tabbar-css">[\s\S]*?<\/style>/)[0] : null;
const WIDTHS = (process.env.WIDTHS || '390,768,1440').split(',').map(Number);
fs.mkdirSync(OUT, { recursive: true });
const b = await chromium.launch();
async function shot(path, width, after) {
  const mobile = width < 768;
  const ctx = await b.newContext({ viewport: { width, height: 900 }, deviceScaleFactor: 1, isMobile: mobile, hasTouch: mobile, reducedMotion: 'reduce' });
  await ctx.addInitScript(() => { let s = 42; Math.random = () => { s = (s * 16807) % 2147483647; return (s - 1) / 2147483646; }; });
  let swapped = 0;
  await ctx.route('**/*', r => {
    const q = r.request(); if (q.method() !== 'GET' && q.method() !== 'HEAD') return r.abort();
    const m = after && new URL(q.url()).pathname.match(/\/wp-content\/(plugins\/lis-(?:directory|events)\/.*\.css|themes\/lin\/assets\/css\/[^/]+\.css)$/);
    if (m && fs.existsSync(REPO + m[1])) { swapped++; return r.fulfill({ contentType: 'text/css', body: fs.readFileSync(REPO + m[1], 'utf8') }); }
    if (after && (ICON_MAP || TABBAR) && q.resourceType() === 'document') return rewriteBadges(r);
    return r.continue();
  });
  async function rewriteBadges(r) {
    const res = await r.fetch();
    let body = await res.text();
    if (TABBAR) body = body.replace(/<style id="lis-tabbar-css">[\s\S]*?<\/style>/, () => (swapped++, TABBAR));
    if (ICON_MAP) body = body.replace(/(<span class="lis-listing-card-title-right">[\s\S]*?)<span class="lis-listing-category-badge">([^<]*)<\/span>/g,
      (all, pre, name) => ICON_MAP[name] ? (swapped++, pre + ICON_MAP[name]) : all);
    return r.fulfill({ response: res, body });
  }
  const p = await ctx.newPage();
  await p.goto(S + path + (path.includes('?') ? '&' : '?') + 'nc=pi' + Date.now(), { waitUntil: 'networkidle', timeout: 90000 });
  await p.addStyleTag({ content: '*,*::before,*::after{animation:none!important;transition:none!important;caret-color:transparent!important}' + (process.env.HIDE_FIXED ? '.lis-tabbar,#infinite-footer{visibility:hidden!important}' : '') });
  await p.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 600) { window.scrollTo(0, y); await new Promise(r => setTimeout(r, 120)); } window.scrollTo(0, 0); });
  await p.waitForLoadState('networkidle'); await p.waitForTimeout(2000);
  const sx = await p.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
  const file = `${OUT}/${path.replace(/[^a-z0-9]+/gi, '_')}-${width}-${after ? 'after' : 'before'}.png`;
  await p.screenshot({ path: file, fullPage: true, mask: [p.locator('iframe, video')] });
  await ctx.close(); return { file, swapped, sx };
}
for (const path of PAGES) for (const w of WIDTHS) {
  const a = await shot(path, w, false), c = await shot(path, w, true);
  const A = PNG.sync.read(fs.readFileSync(a.file)), C = PNG.sync.read(fs.readFileSync(c.file));
  let diff = `size ${A.width}x${A.height} vs ${C.width}x${C.height}`, top;
  if (A.width === C.width && A.height !== C.height) {
    const h = Math.min(A.height, C.height), crop = (I) => { const O = new PNG({ width: I.width, height: h }); I.data.copy(O.data, 0, 0, I.width * h * 4); return O; };
    const a2 = crop(A), c2 = crop(C), D = new PNG({ width: A.width, height: h });
    top = pixelmatch(a2.data, c2.data, D.data, A.width, h, { threshold: 0.1 }); if (top) fs.writeFileSync(a.file.replace('-before.png', '-diff-top.png'), PNG.sync.write(D));
  }
  if (A.width === C.width && A.height === C.height) { const D = new PNG({ width: A.width, height: A.height }); diff = pixelmatch(A.data, C.data, D.data, A.width, A.height, { threshold: 0.1 }); if (diff) fs.writeFileSync(a.file.replace('-before.png', '-diff.png'), PNG.sync.write(D)); }
  console.log(JSON.stringify({ path, w, changedPixels: diff, ...(top !== undefined && { changedPixelsTop: top }), cssSwapped: c.swapped, sideScrollBefore: a.sx, sideScrollAfter: c.sx }));
}
await b.close();
