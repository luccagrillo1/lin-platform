#!/usr/bin/env node
// break-ui harness for the directory listing card (plan §3.7, setup step 7.4).
// Loads the live listing page read-only, takes its CSS and a real fallback
// card, and writes a self-contained HTML file with the same markup as
// plugins/lis-directory/templates/archive-listing.php and four fixtures behind
// a dev-only toggle: Demo data / Worst case / Empty / One (?data=worst).
// Never shipped (tests/ isn't in the deploy artifact).
//
//   node tests/break-ui/listing-card.mjs [listings-url] [--out file.html]
//
// Run from tests/baseline's node_modules (Playwright): see the README there.
import { createRequire } from 'node:module';
import { writeFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, join } from 'node:path';
const here = dirname(fileURLToPath(import.meta.url));
const { chromium } = createRequire(join(here, '../baseline/package.json'))('@playwright/test');
const args = process.argv.slice(2);
const outIdx = args.indexOf('--out');
const OUT = outIdx >= 0 ? args.splice(outIdx, 2)[1] : join(here, 'listing-card.html');
const URL_ = args[0] || 'https://staging-c59c-livinginsandpointcom.wpcomstaging.com/listings/';
const browser = await chromium.launch();
const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });
await page.goto(URL_, { waitUntil: 'load' });
await page.waitForLoadState('networkidle').catch(() => {});
const live = await page.evaluate(async () => {
  const css = [];
  for (const el of document.querySelectorAll('link[rel=stylesheet], style')) {
    if (el.tagName === 'STYLE') css.push(el.textContent);
    else { try { const t = await (await fetch(el.href)).text(); css.push(t.replace(/url\((['"]?)(?!data:|https?:|\/\/)/g, 'url($1' + new URL('.', el.href).href)); } catch {} }
  }
  const fb = [...document.querySelectorAll('.lis-listing-card')].find(c => !c.querySelector('img.lis-listing-card-thumb'));
  return { css: css.join('\n'), bodyClass: document.body.className, fallback: fb?.outerHTML ?? '<svg></svg>' };
});
await browser.close();
const IMG = new URL('/wp-content/uploads/2026/12/', URL_).href;
const fallbackSvg = live.fallback.match(/<svg[\s\S]*?<\/svg>/)[0];

const demo = [
  { title: 'Evans Brothers Coffee', open: true, category: 'Bakeries', badges: ['featured', 'verified'], rating: 5, excerpt: 'Small-batch roaster on Church Street with pastries from the bakery next door.', tags: ['Mountain View'], img: IMG + 'Cover-3-300x225.jpg' },
  { title: 'Pend Oreille Pedalers', open: false, category: 'Vacation Rentals', badges: [], rating: 0, excerpt: 'Bike rentals and guided rides around the lake.', tags: [], img: IMG + 'Cover-300x225.jpg' },
  { title: 'Selkirk Antiques', open: null, category: 'Antique & Collectable', badges: ['popular'], rating: 4, excerpt: 'Furniture, glass and local history in a 1910 storefront.', tags: [], img: IMG + 'newcard-300x225.jpg' },
];

// Realistic, or the real limit: business names have no limit (post_title);
// categories come from the admin list (longest real one: 35 chars); features
// cap at 40 (maxlength); the excerpt is trimmed to 16 words, not characters.
const worst = [
  { title: 'Bartholomew & Fitzgerald-Wiśniewska Heating, Cooling, Plumbing & Electrical Services LLC', open: false, category: 'Business & Professional Services', badges: ['featured', 'popular', 'verified'], rating: 4.6, excerpt: 'Licensed, bonded and insured across Bonner, Boundary and Kootenai counties since 1987, with 24/7 emergency service…', tags: ['Wheelchair accessible entrance and parking', 'Outdoor seating (seasonal)', 'Accepts credit cards'], img: IMG + 'Cover-3-300x225.jpg' },
  { title: 'Q', open: null, category: null, badges: [], rating: 0, excerpt: '', tags: [], img: null },
  { title: 'SandpointPaddleboardAndKayakRentals.com', open: true, category: 'Adventure & Outdoor Experiences', badges: [], rating: 0, excerpt: 'Book online at https://www.sandpointpaddleboardandkayakrentals.com/reservations/summer-2027?ref=lis-directory or call…', tags: [], img: IMG + 'does-not-exist-300x225.jpg' },
  { title: 'Nguyễn’s Phở & Bánh Mì 🍜', open: true, category: 'Holistic & Alternative Medicine', badges: ['verified'], rating: 1, excerpt: 'Phở, bún bò Huế, cà phê sữa đá. 越南河粉 · ราคาดี.', tags: ['Mountain View'], img: IMG + 'newcard-300x225.jpg' },
  { title: 'Line Cook', type: 'job', salary: '$18.50–$24.75/hr DOE + tips, health benefits after 90 days', open: null, category: 'Bars & Pubs', badges: ['featured'], rating: 0, excerpt: 'Full time, nights and weekends.', tags: [], img: null },
  { title: '1200 Ponderay Bay Lane, Lakefront Estate with Private Dock & Guest House', type: 're', facts: '12 bd · 10.5 ba · 12,450 sqft', sold: 'Sold', open: null, category: 'Basement Apartment / In-law Suite', badges: ['featured', 'verified'], rating: 0, excerpt: 'Two hundred feet of frontage.', tags: [], img: IMG + 'Cover-300x225.jpg' },
];

const esc = s => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
const stars = r => { const n = Math.max(0, Math.min(5, Math.round(r))); return '★'.repeat(n) + '☆'.repeat(5 - n); };
const card = d => {
  const img = d.img
    ? `<img class="lis-listing-card-thumb" src="${d.img}" alt="${esc(d.title)}" width="300" height="225" loading="lazy">`
    : `<div class="lis-listing-fallback-img lis-listing-fallback-img--card" role="img" aria-label="${esc(d.title)}">${fallbackSvg}</div>`;
  const right = (d.open !== null || d.category) ? `<span class="lis-listing-card-title-right">${d.open !== null ? `<span class="lis-listing-open-status lis-listing-open-status--sm ${d.open ? 'is-open' : 'is-closed'}">${d.open ? 'Open' : 'Closed'}</span>` : ''}${d.category ? `<span class="lis-listing-category-badge">${esc(d.category)}</span>` : ''}</span>` : '';
  const meta = (d.sold || d.badges.length || d.rating) ? `<div class="lis-listing-card-meta-row">${d.sold ? `<span class="lis-listing-badge lis-listing-badge--sold">${d.sold}</span>` : ''}${d.badges.map(b => `<span class="lis-listing-badge lis-listing-badge--${b}">${b === 'verified' ? '✓ ' : ''}${b[0].toUpperCase() + b.slice(1)}</span>`).join('')}${d.rating ? `<span class="lis-listing-rating-summary">${stars(d.rating)}</span>` : ''}</div>` : '';
  const facts = d.type === 're' && d.facts ? `<p class="lis-listing-card-facts">${esc(d.facts)}</p>` : d.type === 'job' && d.salary ? `<p class="lis-listing-card-facts lis-listing-card-facts--salary">${esc(d.salary)}</p>` : '';
  const tags = d.tags.length ? `<div class="lis-listing-card-tags">${d.tags.map(t => `<span class="lis-listing-tag">${esc(t)}</span>`).join('')}</div>` : '';
  return `<a class="lis-listing-card" href="#">${img}<div class="lis-listing-card-body"><div class="lis-listing-card-title-row"><p class="lis-listing-card-title">${esc(d.title)}</p>${right}</div>${meta}${facts}<p class="lis-listing-card-excerpt">${esc(d.excerpt)}</p>${tags}</div></a>`;
};
const sets = {
  demo: demo.map(card).join(''),
  worst: worst.map(card).join(''),
  empty: '',
  one: card({ ...demo[0], rating: 1, badges: ['verified'] }),
};
const html = `<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>break-ui: listing card</title><style>${live.css}</style>
<style>#bu-toggle{position:fixed;bottom:16px;left:50%;transform:translateX(-50%);z-index:99999;display:flex;gap:2px;padding:3px;background:#e5e5e5;border-radius:999px;font:13px system-ui,sans-serif}
#bu-toggle button{all:unset;cursor:pointer;padding:6px 12px;border-radius:999px;color:#333}#bu-toggle button[aria-pressed=true]{background:#fff;box-shadow:0 1px 2px rgba(0,0,0,.15)}</style></head>
<body class="${esc(live.bodyClass)}"><div id="page" class="hfeed site"><div id="content" class="site-content"><div class="ast-container"><div class="lis-listing-archive">
<div class="lis-listing-grid" data-lis-listing-results></div></div></div></div></div>
<div id="bu-toggle" role="group" aria-label="Data">${Object.keys(sets).map(k => `<button data-set="${k}">${{ demo: 'Demo data', worst: 'Worst case', empty: 'Empty', one: 'One' }[k]}</button>`).join('')}</div>
<script>const SETS=${JSON.stringify(sets)};const grid=document.querySelector('.lis-listing-grid');
function show(k){grid.innerHTML=SETS[k]||'';document.querySelectorAll('#bu-toggle button').forEach(b=>b.setAttribute('aria-pressed',b.dataset.set===k));const u=new URL(location);u.searchParams.set('data',k);history.replaceState(null,'',u);}
document.querySelectorAll('#bu-toggle button').forEach(b=>b.onclick=()=>show(b.dataset.set));show(new URL(location).searchParams.get('data')||'demo');</script></body></html>`;
writeFileSync(OUT, html);
console.log('wrote', OUT, Math.round(html.length / 1024), 'KB');
