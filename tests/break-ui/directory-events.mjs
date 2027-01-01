#!/usr/bin/env node
// break-ui run over the directory and events UI as it renders on staging
// (plan §3.7, §8 item 4). Read-only: loads the real staging pages, puts the
// worst-case data into the real markup in place (the DOM the templates
// already rendered), then checks for overflow, collapse, broken images and
// placeholder text at 390, 768 and 1440 px. Nothing is created on the site.
// Never shipped (tests/ isn't in the deploy artifact).
//
//   node tests/break-ui/directory-events.mjs [--only id,id] [--out dir] [--control] [--css file]
//
// --control skips the mutation, so each finding can be told apart from what
// the real staging data already does. --css injects a stylesheet after load
// (in the browser only), to check a CSS fix before it is deployed.
//
// Writes <out>/results.json and one PNG per scenario × width (<out>/shots/).
// Run from a checkout whose tests/baseline has node_modules (Playwright).
// Browser jobs run one at a time.
import { createRequire } from 'node:module';
import { mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, join } from 'node:path';
const here = dirname(fileURLToPath(import.meta.url));
const { chromium } = createRequire(join(here, '../baseline/package.json'))('@playwright/test');

const args = process.argv.slice(2);
const opt = k => { const i = args.indexOf(k); return i >= 0 ? args[i + 1] : null; };
const OUT = opt('--out') || join(here, 'out'); // out/ is scratch, not committed
const ONLY = opt('--only')?.split(',');
const CSS = opt('--css') ? readFileSync(opt('--css'), 'utf8') : null;
const CONTROL = args.includes('--control'); // real data only, no mutation: what already breaks today
const S = process.env.LIS_STAGING || 'https://staging-c59c-livinginsandpointcom.wpcomstaging.com';
if (/livinginsandpoint\.com/.test(new URL(S).host) && !/wpcomstaging/.test(S)) throw new Error('staging only');
const WIDTHS = [390, 768, 1440];

// ---- Worst-case values (realistic, or the real limit) ----------------------
// Business names: post_title, no limit found in the add/edit forms.
// Event titles: lis_title input has no maxlength (submission-form.php:196).
const W = {
  longName: 'Bartholomew & Fitzgerald-Wiśniewska Heating, Cooling, Plumbing & Electrical Services LLC', // 88
  longName2: 'Selkirk Pend Oreille Lakeview Family Dentistry & Orthodontics of Sandpoint', // 74
  oneWordLong: 'SandpointPaddleboardAndKayakRentals.com',
  oneWordShort: 'Q',
  longCategory: 'Business & Professional Services', // a real category
  url: 'https://www.sandpointpaddleboardandkayakrentals.com/reservations/summer-2027?ref=lis-directory',
  longTitleEvent: 'Festival of Trees: Christmas Jubilee Concert featuring the Sandpoint Community Choir, Bonner County Youth Orchestra & Special Guests (Holiday Benefit for the Panhandle Animal Shelter)',
  longVenue: 'Sandpoint Community Hall at the Bonner County Fairgrounds Event Center, Upstairs Ballroom',
};
W.longExcerpt16 = 'Licensed, bonded and insured across Bonner, Boundary and Kootenai counties since 1987. Book at ' + W.url + '…';
W.longDescription = Array.from({ length: 9 }, (_, i) => `<p>${i === 4 ? 'Reservations and gift cards: ' + W.url + ' — or email bartholomew.fitzgerald@northwind-industries-holdings.example.com. ' : ''}Family-owned since 1987, we serve Sandpoint, Ponderay, Kootenai, Dover, Sagle, Hope, Clark Fork, Priest River and Bonners Ferry with 24/7 emergency service, seasonal maintenance plans, and free estimates on new installs, remodels and whole-home upgrades. Our technicians are licensed in Idaho and Washington and carry full liability coverage.</p>`).join('');
W.services = [
  'Furnace & boiler repair', 'Heat pump installation (ductless mini-split, ducted & hybrid dual-fuel systems)', 'Air conditioning',
  'Water heaters — tank & tankless', 'Drain cleaning', 'Sewer camera inspection & hydro-jetting', 'Well pump service', 'Radon mitigation',
  'Generac standby generator installation & annual maintenance contracts', 'Electrical panel upgrades', 'EV charger installation (Level 2)',
  'Snow-load roof inspections', 'Thermostat & smart-home', 'Indoor air quality', 'Duct cleaning', 'Gas line installation',
  'Commercial refrigeration', 'Backflow testing (certified)', 'Frozen pipe thaw', 'Boat-lift electrical', 'Cabin winterization',
  'Septic', 'Water softeners & whole-house filtration', 'Sump pumps', 'Fireplace & wood-stove inserts', 'Pellet stoves',
  'Hot tubs', 'Lighting', 'Remodels', 'New construction', 'Property managers & vacation rentals', 'Financing available',
  'Senior & veteran discounts', 'Free estimates', 'Se habla español', 'Emergency service 24/7/365',
];

// ---- In-page helpers (serialized into each page) ----------------------------
// Installed once per page as window.__bu. Kept as a string so Playwright
// doesn't need to serialize closures.
const HELPERS = String.raw`
window.__bu = (() => {
  const desc = el => { if (!el || el.nodeType !== 1) return ''; let s = el.tagName.toLowerCase(); if (el.id) s += '#' + el.id; const c = [...el.classList].filter(c => !/^(is-|has-)/.test(c) || el.classList.length < 3).slice(0, 2); if (c.length) s += '.' + c.join('.'); return s; };
  const path = (el, stop) => { const p = []; while (el && el !== stop && p.length < 4) { p.unshift(desc(el)); el = el.parentElement; } return p.join(' > '); };
  const vis = el => { const cs = getComputedStyle(el); if (cs.display === 'none' || cs.visibility === 'hidden') return false; const r = el.getBoundingClientRect(); return r.width > 0 || r.height > 0; };
  function check(rootSel, { limit = 6, minHeight = 40 } = {}) {
    const de = document.documentElement;
    const out = { pageOverflowX: Math.max(0, de.scrollWidth - de.clientWidth), offenders: [], components: 0, issues: [] };
    // what sticks out of the page
    if (out.pageOverflowX > 0) {
      for (const el of document.body.querySelectorAll('*')) {
        if (!vis(el)) continue; const r = el.getBoundingClientRect();
        if (r.right > de.clientWidth + 1 && r.width < de.clientWidth * 3) { const anc = el.parentElement?.getBoundingClientRect(); if (!anc || anc.right <= de.clientWidth + 1) out.offenders.push(path(el) + ' (right ' + Math.round(r.right) + ')'); }
        if (out.offenders.length > 6) break;
      }
    }
    const roots = [...document.querySelectorAll(rootSel)].filter(vis).slice(0, limit);
    out.components = roots.length;
    roots.forEach((root, i) => {
      const rr = root.getBoundingClientRect();
      const label = '#' + (i + 1) + ' ' + (root.dataset.bu || '');
      if (rr.height < minHeight) out.issues.push({ kind: 'collapsed', where: label, sel: desc(root), detail: 'height ' + Math.round(rr.height) });
      for (const el of [root, ...root.querySelectorAll('*')]) {
        if (!vis(el) || el.closest('svg') && el.tagName !== 'svg') continue;
        if (el.closest('.lis-listing-map-canvas, .gm-style, .jetpack-comments')) continue; // third-party widgets
        // the listing cover is full-bleed (100vw, listing-gallery.css:240) and its stage clips
        // the ambient plate on purpose: only the title inside it is checked, against the viewport
        const inCover = el.closest('.lis-gal--cover');
        if (inCover && !el.matches('.lis-gal-cover-title, .lis-gal-cover-kicker')) continue;
        if (inCover) { const r0 = el.getBoundingClientRect(); if (r0.right > de.clientWidth + 1 || el.scrollWidth > el.clientWidth + 1) out.issues.push({ kind: 'clipped', where: '#' + (i + 1), sel: path(el, root.parentElement), detail: 'right edge ' + Math.round(r0.right) + ' / viewport ' + de.clientWidth + ', scrollWidth ' + el.scrollWidth + ' > ' + el.clientWidth, text: (el.textContent || '').trim().slice(0, 60) }); if (el.dataset.buLines) { const lh = parseFloat(getComputedStyle(el).lineHeight) || 40; const lines = Math.round(r0.height / lh); if (lines > +el.dataset.buLines) out.issues.push({ kind: 'many-lines', where: '#' + (i + 1), sel: path(el, root.parentElement), detail: lines + ' lines at ' + Math.round(r0.width) + 'px wide' }); } continue; }
        const cs = getComputedStyle(el); const r = el.getBoundingClientRect();
        if (r.width <= 1 && r.height <= 1) continue; // screen-reader-only text
        const txt = [...el.childNodes].filter(n => n.nodeType === 3).map(n => n.textContent).join('').trim();
        // clipped: content wider than the box and the box hides it
        if (el.scrollWidth > el.clientWidth + 1 && el.clientWidth > 0 && /hidden|clip/.test(cs.overflowX) && el.tagName !== 'IMG') {
          const kind = cs.textOverflow === 'ellipsis' ? 'truncated' : 'clipped';
          out.issues.push({ kind, where: label, sel: path(el, root.parentElement), detail: 'scrollWidth ' + el.scrollWidth + ' > ' + el.clientWidth, text: (el.textContent || '').trim().slice(0, 60) });
        }
        // overflows: text wider than its own box with overflow visible (an unbreakable word);
        // an ancestor may clip it, so the page itself need not scroll
        if (el.scrollWidth > el.clientWidth + 1 && el.clientWidth > 0 && !/hidden|clip|auto|scroll/.test(cs.overflowX) && /block|flex|grid|list-item/.test(cs.display) && txt && !['INPUT', 'TEXTAREA', 'SELECT'].includes(el.tagName)) {
          out.issues.push({ kind: 'overflows', where: label, sel: path(el, root.parentElement), detail: 'text ' + el.scrollWidth + 'px in a ' + el.clientWidth + 'px box', text: txt.slice(0, 60) });
        }
        // spills: sticks out past the component edge
        if (el !== root && (r.right > rr.right + 1.5 || r.left < rr.left - 1.5) && r.width > 0 && cs.position !== 'fixed' && cs.position !== 'absolute') {
          out.issues.push({ kind: 'spills', where: label, sel: path(el, root.parentElement), detail: 'right ' + Math.round(r.right - rr.right) + 'px past', text: txt.slice(0, 60) });
        }
        // collapsed text column: real text squeezed into a sliver
        if (txt.length > 8 && r.width < 40 && r.height > 0 && cs.display !== 'inline') out.issues.push({ kind: 'collapsed', where: label, sel: path(el, root.parentElement), detail: 'width ' + Math.round(r.width), text: txt.slice(0, 40) });
        // very tall text: wraps to many lines in a card
        if (el.dataset.buLines) { const lh = parseFloat(cs.lineHeight) || parseFloat(cs.fontSize) * 1.3; const lines = Math.round(r.height / lh); if (lines > +el.dataset.buLines) out.issues.push({ kind: 'many-lines', where: label, sel: path(el, root.parentElement), detail: lines + ' lines at ' + Math.round(r.width) + 'px wide', text: txt.slice(0, 40) }); }
        if (el.tagName === 'IMG' && el.complete && el.naturalWidth === 0) out.issues.push({ kind: 'broken-image', where: label, sel: path(el, root.parentElement), detail: el.getAttribute('src')?.split('/').pop() });
        if (txt && /\b(undefined|null|NaN)\b|\{\{|%s|\[object |^[—–-]$/.test(txt)) out.issues.push({ kind: 'placeholder', where: label, sel: path(el, root.parentElement), text: txt.slice(0, 60) });
        if (txt && /(^|\D)1 (listings|events|results|places|reviews|businesses|jobs|articles)\b/.test(txt)) out.issues.push({ kind: 'plural', where: label, sel: path(el, root.parentElement), text: txt.slice(0, 60) });
      }
    });
    // de-dupe identical findings
    const seen = new Set(); out.issues = out.issues.filter(x => { const k = x.kind + x.where + x.sel; if (seen.has(k)) return false; seen.add(k); return true; });
    return out;
  }
  const set = (root, sel, text) => { const el = typeof sel === 'string' ? root.querySelector(sel) : sel; if (el) { el.textContent = text; return el; } };
  const html = (root, sel, h) => { const el = root.querySelector(sel); if (el) el.innerHTML = h; return el; };
  const rm = (root, sel) => root.querySelectorAll(sel).forEach(e => e.remove());
  return { check, set, html, rm, desc };
})();`;

// ---- Scenarios --------------------------------------------------------------
// Each: url, root (component selector checked), mutate(W) run in the page,
// clip (selector to screenshot), cases (§3.7 cases it covers).
const scenarios = [
  // 1. Listing card, /listings/ archive
  {
    id: 'listing-card-archive', component: 'Listing card (/listings/ archive)', url: '/listings/', root: '.lis-listing-card', clip: '.lis-listing-grid',
    cases: ['long name (88)', 'one-word unbreakable name', 'one-letter name', 'no photo/description/hours/phone', 'long description (excerpt)', 'long category'],
    mutate: W => {
      const cards = [...document.querySelectorAll('.lis-listing-card')];
      const fb = document.querySelector('.lis-listing-fallback-img--card')?.outerHTML || '<div class="lis-listing-fallback-img lis-listing-fallback-img--card" role="img"></div>';
      const t = (c, s) => { const e = c.querySelector('.lis-listing-card-title'); e.textContent = s; e.dataset.buLines = 3; };
      const ex = (c, s) => { const e = c.querySelector('.lis-listing-card-excerpt'); if (e) e.textContent = s; };
      const cat = (c, s) => { const e = c.querySelector('.lis-listing-category-badge'); if (e) e.textContent = s; };
      t(cards[0], W.longName); ex(cards[0], W.longExcerpt16); cat(cards[0], W.longCategory); cards[0].dataset.bu = 'long name';
      t(cards[1], W.oneWordLong); ex(cards[1], W.longExcerpt16); cards[1].dataset.bu = 'one-word long';
      t(cards[2], W.oneWordShort); cards[2].dataset.bu = 'one letter';
      // no photo, no description, no hours (open status), no phone: the template omits each
      const c = cards[3]; c.dataset.bu = 'no photo/desc/hours';
      c.querySelector('img.lis-listing-card-thumb')?.replaceWith(Object.assign(document.createElement('div'), { innerHTML: fb }).firstChild);
      c.querySelector('.lis-listing-card-excerpt')?.remove(); c.querySelector('.lis-listing-open-status')?.remove(); c.querySelector('.lis-listing-card-tags')?.remove();
      t(cards[4], W.longName2); cards[4].dataset.bu = 'long name 2';
      // missing image file
      const im = cards[5]?.querySelector('img'); if (im) { im.removeAttribute('srcset'); im.src = im.src.replace(/[^/]+$/, 'does-not-exist-300x225.jpg'); cards[5].dataset.bu = 'image 404'; }
    },
  },
  // 2. Listing card, Local Directory grid (directory-pages.php, lis-v2-card)
  {
    id: 'listing-card-local-directory', component: 'Listing card (Local Directory grid)', url: '/services/local-directory/local-business/', root: '.lis-v2-card', clip: '.lis-v2-grid',
    cases: ['long name (88)', 'one-word unbreakable name', 'one-letter name', 'no photo/description/hours/phone', 'long description (blurb)', 'long category'],
    mutate: W => {
      const cards = [...document.querySelectorAll('.lis-v2-grid .lis-v2-card')];
      const fb = document.querySelector('.lis-v2-card.is-nophoto .lis-v2-card-ph')?.innerHTML;
      const t = (c, s) => { const e = c.querySelector('.lis-v2-card-title'); e.textContent = s; e.dataset.buLines = 3; };
      const bl = (c, s) => { let e = c.querySelector('.lis-v2-card-blurb'); if (!e) { e = document.createElement('span'); e.className = 'lis-v2-card-blurb'; c.querySelector('.lis-v2-card-txt').append(e); } e.textContent = s; };
      t(cards[0], W.longName); bl(cards[0], W.longExcerpt16); const k = cards[0].querySelector('.lis-v2-card-cat'); if (k) k.textContent = W.longCategory; cards[0].dataset.bu = 'long name';
      t(cards[1], W.oneWordLong); bl(cards[1], W.longExcerpt16); cards[1].dataset.bu = 'one-word long';
      t(cards[2], W.oneWordShort); cards[2].dataset.bu = 'one letter';
      const c = cards[3]; c.dataset.bu = 'no photo/desc/hours'; c.classList.add('is-nophoto');
      if (fb) c.querySelector('.lis-v2-card-ph').innerHTML = fb; c.style.setProperty('--lis-v2-ar', '0.800');
      c.querySelector('.lis-v2-card-blurb')?.remove(); c.querySelector('.lis-v2-card-meta')?.remove();
      t(cards[4], W.longName2); cards[4].dataset.bu = 'long name 2';
      const im = cards[5]?.querySelector('img'); if (im) { im.removeAttribute('srcset'); im.loading = 'eager'; im.src = im.src.replace(/[^/]+$/, 'does-not-exist-1024x768.jpg'); cards[5].dataset.bu = 'image 404'; }
    },
  },
  // 3. Category archive with no listings (real: 0 listings) — both templates
  {
    id: 'category-empty-archive', component: 'Category archive, empty (/listing-category/)', url: '/listing-category/accounting-tax-services/', root: '#primary, .lis-listing-archive', clip: '.lis-listing-archive, #primary',
    cases: ['category with no listings (real)'], mutate: null, rootOpts: { limit: 1 },
  },
  {
    id: 'empty-local-directory', component: 'Local Directory, no results (server empty state)', url: '/services/local-directory/local-business/?lis_q=zzqxnope', root: '.lis-v2', clip: '.lis-v2', rootOpts: { limit: 1 },
    cases: ['empty result in the Local Directory (real; every top-level category has listings on staging)'], mutate: null,
  },
  {
    id: 'empty-local-directory-longquery', component: 'Local Directory, no results (server empty state)', url: '/services/local-directory/local-business/?lis_q=' + encodeURIComponent('SandpointPaddleboardAndKayakRentalsWinterFestival2027'), root: '.lis-v2', clip: '.lis-v2', rootOpts: { limit: 1 },
    cases: ['empty result for a long one-word query (echoed back in the message)'], mutate: null,
  },
  // 4. Category with 200+ listings (largest real one has 10): clone the real cards to 240
  {
    id: 'category-240-archive', component: 'Category archive, 240 listings (/listing-category/)', url: '/listing-category/churches-faith-centers/', root: '.lis-listing-card', clip: '.lis-listing-archive',
    cases: ['category with 200+ listings (cloned to 240)', 'long name in a category archive'],
    mutate: W => {
      const g = document.querySelector('.lis-listing-grid'); const cards = [...g.querySelectorAll('.lis-listing-card')];
      for (let i = cards.length; i < 240; i++) g.append(cards[i % cards.length].cloneNode(true));
      const t = g.querySelector('.lis-listing-card-title'); t.textContent = W.longName; t.dataset.buLines = 3;
      document.querySelectorAll('h1, .lis-listing-archive-count, [class*=count]').forEach(e => { if (/\b10\b/.test(e.textContent)) e.textContent = e.textContent.replace(/\b10\b/, '240'); });
      window.__buCount = g.querySelectorAll('.lis-listing-card').length;
    },
    note: 'Staging has no category over 10 listings. The archive paginates (20 per page, /page/N/), so 240 in one DOM is the unpaginated upper bound.',
  },
  {
    id: 'category-240-local-directory', component: 'Category, 240 listings (Local Directory)', url: '/services/local-directory/local-business/?lis_category=food-drink', root: '.lis-v2-card', clip: '.lis-v2-grid',
    cases: ['category with 200+ listings (cloned to 240)'],
    // the grid is masonry (.is-mason): cards sit in column wrappers, so clone into the columns
    mutate: W => { const g = document.querySelector('.lis-v2-grid'); const cols = g.classList.contains('is-mason') ? [...g.children] : [g]; const cards = [...g.querySelectorAll('.lis-v2-card')]; for (let i = cards.length; i < 240; i++) cols[i % cols.length].append(cards[i % cards.length].cloneNode(true)); window.__buCount = g.querySelectorAll('.lis-v2-card').length; },
  },
  // 5. Single listing: long name, long description, long services list
  {
    id: 'single-listing-long', component: 'Single listing page', url: '/listings/eichardts-pub-grill-coffee/', root: '.lis-listing-single', clip: '.lis-listing-single',
    cases: ['long name (88)', 'long description', 'long services list (36)'], rootOpts: { limit: 1, minHeight: 200 },
    mutate: W => {
      document.querySelectorAll('.lis-listing-title').forEach(e => { e.textContent = W.longName; e.dataset.buLines = 4; });
      document.title = W.longName;
      const d = document.querySelector('.lis-listing-content'); if (d) d.innerHTML = W.longDescription;
      const ul = document.querySelector('.lis-listing-services-list'); if (ul) ul.innerHTML = W.services.map(s => `<li>${s}</li>`).join('');
      const k = document.querySelector('.lis-gal-cover-kicker'); if (k) k.textContent = W.longCategory;
      document.querySelectorAll('.lis-listing-submit-banner span').forEach(e => e.textContent = `Hosting something at ${W.longName}?`);
      const w = [...document.querySelectorAll('.lis-listing-meta-row')].find(r => /Website/.test(r.textContent))?.querySelector('a'); if (w) w.textContent = W.url.replace(/^https:\/\//, '');
      const em = [...document.querySelectorAll('.lis-listing-meta-row')].find(r => /Email/.test(r.textContent))?.querySelector('a'); if (em) em.textContent = 'bartholomew.fitzgerald@northwind-industries-holdings.example.com';
    },
  },
  {
    id: 'single-listing-oneword', component: 'Single listing page', url: '/listings/eichardts-pub-grill-coffee/', root: '.lis-listing-single', clip: '.lis-gal, .lis-listing-header',
    cases: ['one-word unbreakable name', 'one-letter name (second title)'], rootOpts: { limit: 1, minHeight: 200 },
    mutate: W => { document.querySelectorAll('.lis-listing-title').forEach(e => { e.textContent = W.oneWordLong; }); },
  },
  {
    id: 'single-listing-bare', component: 'Single listing page', url: '/listings/bonner-mobile-detailing/', root: '.lis-listing-single', clip: '.lis-listing-single',
    cases: ['no photo (real)', 'no description', 'no hours', 'no phone', 'long name with no photo'], rootOpts: { limit: 1, minHeight: 200 },
    mutate: W => {
      document.querySelectorAll('.lis-listing-title').forEach(e => { e.textContent = W.longName; e.dataset.buLines = 4; });
      // what the template omits when each field is empty (single-listing.php:192, 323, 382; quick actions)
      [...document.querySelectorAll('.lis-listing-section')].filter(s => s.querySelector('h2')?.textContent.trim() === 'Description').forEach(s => s.remove());
      [...document.querySelectorAll('.lis-listing-meta-row')].filter(r => /Phone/.test(r.textContent)).forEach(r => r.remove());
      document.querySelectorAll('.lis-listing-hours-box').forEach(e => e.remove());
      document.querySelectorAll('.lis-listing-quick-btn[href^="tel:"]').forEach(e => e.remove());
      document.querySelectorAll('.lis-listing-open-status').forEach(e => e.remove());
    },
  },
  {
    id: 'single-listing-nothing', component: 'Single listing page', url: '/listings/bonner-mobile-detailing/', root: '.lis-listing-single', clip: '.lis-listing-single',
    cases: ['no photo, description, hours, phone, address, website, email (only a name)'], rootOpts: { limit: 1, minHeight: 200 },
    mutate: W => {
      document.querySelectorAll('.lis-listing-title').forEach(e => { e.textContent = W.oneWordShort; });
      [...document.querySelectorAll('.lis-listing-section')].filter(s => /Description|Services|Features|Social/.test(s.querySelector('h2')?.textContent || '')).forEach(s => s.remove());
      document.querySelectorAll('.lis-listing-meta, .lis-listing-map, .lis-listing-hours-box, .lis-listing-quick, .lis-listing-open-status').forEach(e => e.remove());
    },
  },
  // 6. Event card: calendar month grid + "upcoming" list
  {
    id: 'event-calendar', component: 'Event card (calendar month grid + list)', url: '/services/event-calendar/', root: '.lis-day, .lis-sb-event', clip: '.lis-calendar-app', rootOpts: { limit: 60, minHeight: 20 },
    cases: ['very long event title', 'no end time', 'long venue', 'no image (calendar has none)'],
    mutate: W => {
      document.querySelectorAll('.lis-day-events .lis-ev-bar:not(.lis-ev-multi-mid)').forEach((e, i) => { if (i % 3 === 0) { e.textContent = W.longTitleEvent; e.title = W.longTitleEvent; } });
      document.querySelectorAll('.lis-more-popup-title').forEach((e, i) => { if (i % 2 === 0) e.textContent = W.longTitleEvent; });
      const sb = [...document.querySelectorAll('.lis-sb-event')];
      sb.slice(0, 3).forEach((ev, i) => {
        ev.dataset.bu = 'long title';
        const a = ev.querySelector('.lis-sb-title-link'); a.textContent = i === 1 ? W.oneWordLong + 'WinterFestival2027' : W.longTitleEvent; a.parentElement.dataset.buLines = 4;
        if (i === 0) ev.querySelector('.lis-sb-venue').textContent = W.longVenue;
        if (i === 2) { ev.querySelector('.lis-sb-date-time').textContent = '12:30PM'; ev.querySelector('.lis-sb-desc-inline')?.remove(); ev.querySelector('.lis-sb-meta-sep')?.remove(); }
      });
      document.querySelectorAll('.lis-sb-event').forEach(e => { e.style.outline = ''; });
    },
    note: 'Month-grid bars are rendered by JS from the page data; the titles were replaced after render (no navigation afterwards, so no re-render).',
  },
  {
    id: 'event-calendar-agenda', component: 'Event card (calendar agenda view)', url: '/services/event-calendar/', root: '.lis-cal-agenda > *', clip: '.lis-calendar-app', rootOpts: { limit: 10, minHeight: 20 },
    cases: ['very long event title (agenda)'],
    pre: async page => { const b = page.locator('.lis-cal-view-btn').filter({ hasText: /list|agenda/i }).first(); if (await b.count()) { await b.click(); await page.waitForTimeout(800); } },
    mutate: W => {
      const ag = document.querySelector('.lis-cal-agenda'); if (!ag) return;
      [...ag.querySelectorAll('a, [class*=title]')].filter(e => e.children.length === 0 && e.textContent.trim().length > 8).slice(0, 6).forEach((e, i) => { e.textContent = i % 2 ? W.oneWordLong + 'WinterFestival2027' : W.longTitleEvent; });
    },
  },
  // 7. Event card on a term page
  {
    id: 'event-card-term', component: 'Event card (term page /event-category/)', url: '/event-category/performance-entertainment/', root: '.lis-event-card', clip: '.lis-events-list',
    cases: ['very long event title', 'no end time', 'no image', 'long venue', 'one-word unbreakable title', 'category with 200+ events (real: 291)'],
    mutate: W => {
      const c = [...document.querySelectorAll('.lis-event-card')];
      const t = (i, s) => { const a = c[i].querySelector('.lis-event-title a'); a.textContent = s; a.parentElement.dataset.buLines = 4; };
      t(0, W.longTitleEvent); c[0].dataset.bu = 'long title';
      c[0].querySelector('.lis-event-venue')?.replaceChildren('📍 ' + W.longVenue);
      t(1, W.oneWordLong + 'WinterFestival2027'); c[1].dataset.bu = 'one-word title';
      const tm = c[2].querySelector('.lis-event-time'); if (tm) tm.textContent = '🕒 4:00 pm'; c[2].dataset.bu = 'no end time';
      c[3].querySelector('.lis-event-excerpt')?.remove(); c[3].querySelector('.lis-event-venue')?.remove(); c[3].dataset.bu = 'no excerpt, no venue';
      window.__buCount = document.querySelectorAll('.lis-event-card').length;
    },
  },
  {
    id: 'event-term-empty', component: 'Event term page, empty', url: '/event-category/volunteer-service/', root: '.lis-term-archive', clip: '.lis-term-archive', rootOpts: { limit: 1 },
    cases: ['event category with no events (real)'], mutate: null,
  },
  // 8. Single event: long title, no image, no end time (Bunco has no image and no end time for real)
  {
    id: 'single-event', component: 'Single event page', url: '/events/bunco/', root: '.lis-single-event-article', clip: '.lis-single-event-article', rootOpts: { limit: 1, minHeight: 200 },
    cases: ['very long title', 'no image (real)', 'no end time (real)', 'long venue', 'long weekend-card titles'],
    mutate: W => {
      const h = document.querySelector('.lis-single-title'); h.textContent = W.longTitleEvent; h.dataset.buLines = 5;
      const v = document.querySelector('.lis-fact-value strong a'); if (v) v.textContent = W.longVenue;
      document.querySelectorAll('.lis-weekend-name').forEach((e, i) => { e.textContent = i ? W.oneWordLong + 'WinterFestival2027' : W.longTitleEvent; });
    },
  },
  {
    id: 'single-event-weekend', component: 'Single event page ("this weekend" cards)', url: '/events/bunco/', root: '.lis-weekend-card', clip: '.lis-weekend',
    cases: ['very long title in weekend cards', 'one-word title'],
    mutate: W => { document.querySelectorAll('.lis-weekend-name').forEach((e, i) => { e.textContent = i ? W.oneWordLong + 'WinterFestival2027' : W.longTitleEvent; e.dataset.buLines = 4; }); },
  },
  // 9. Search results
  {
    id: 'search-empty', component: 'Search results, empty', url: '/?s=zzqxnope', root: '.lis-ss-zero, .lis-ss-wk .lis-ss-c', clip: '.lis-ss-body, .lis-ss-zero-wrap', rootOpts: { limit: 6, minHeight: 20 },
    cases: ['empty search result (real)'], mutate: null,
  },
  {
    id: 'search-empty-longquery', component: 'Search results, empty', url: '/?s=' + encodeURIComponent('https://www.sandpointpaddleboardandkayakrentals.com/reservations/summer-2027'), root: '.lis-ss-zero, .lis-ss-head, .lis-ss-top', clip: '.lis-ss-wrap', rootOpts: { limit: 4, minHeight: 20 },
    cases: ['empty result for a pasted URL (unbreakable query echoed back)'], mutate: null,
  },
  {
    id: 'search-empty-unbreakable', component: 'Search results, empty', url: '/?s=' + encodeURIComponent('SandpointPaddleboardAndKayakRentalsWinterFestival2027'), root: '.lis-ss-zero, .lis-ss-head', clip: '.lis-ss-wrap', rootOpts: { limit: 4, minHeight: 20 },
    cases: ['empty result for a long one-word query (echoed back)'], mutate: null,
  },
  {
    id: 'search-results-long', component: 'Search results (result rows)', url: '/?s=coffee', root: '.lis-ss-c', clip: '.lis-ss-list', rootOpts: { limit: 8, minHeight: 30 },
    cases: ['long name', 'one-word unbreakable name', 'no photo', 'long category meta'],
    mutate: W => {
      const c = [...document.querySelectorAll('.lis-ss-list .lis-ss-c')];
      const t = (i, s) => { if (!c[i]) return; const e = c[i].querySelector('.lis-ss-c-t'); e.innerHTML = s.replace(/Coffee|Heating/, '<mark>$&</mark>'); e.dataset.buLines = 3; };
      t(0, W.longName); c[0].dataset.bu = 'long name'; c[0].querySelector('.lis-ss-meta').textContent = W.longCategory + ' · ' + W.longVenue;
      t(1, W.oneWordLong); c[1] && (c[1].dataset.bu = 'one-word');
      if (c[2]) { c[2].querySelector('.lis-ss-th')?.replaceChildren(); c[2].dataset.bu = 'no photo'; }
      if (c[3]) { const im = c[3].querySelector('img'); if (im) { im.loading = 'eager'; im.src = im.src.replace(/[^/?]+(\?.*)?$/, 'does-not-exist-150x150.jpg'); } c[3].dataset.bu = 'image 404'; }
    },
  },
];

// ---- Run --------------------------------------------------------------------
mkdirSync(join(OUT, 'shots'), { recursive: true });
const browser = await chromium.launch();
const results = [];
for (const sc of scenarios) {
  if (ONLY && !ONLY.includes(sc.id)) continue;
  for (const width of WIDTHS) {
    const ctx = await browser.newContext({ viewport: { width, height: width < 768 ? 844 : 900 }, deviceScaleFactor: 1 });
    const page = await ctx.newPage();
    const rec = { id: sc.id, component: sc.component, cases: sc.cases, width, url: sc.url, note: sc.note };
    try {
      await page.goto(S + sc.url, { waitUntil: 'load', timeout: 60000 });
      await page.waitForLoadState('networkidle', { timeout: 15000 }).catch(() => {});
      await page.evaluate(HELPERS);
      if (CSS) await page.addStyleTag({ content: CSS });
      // close cookie / popup chrome that would cover the shot (no consent given)
      await page.evaluate(() => document.querySelectorAll('.pum-overlay, #cmplz-cookiebanner-container, .lis-tabbar').forEach(e => e.style.setProperty('display', 'none', 'important')));
      if (sc.pre) await sc.pre(page);
      if (sc.mutate && !CONTROL) await page.evaluate(sc.mutate, W);
      rec.control = CONTROL; rec.css = !!CSS;
      await page.evaluate(() => document.querySelectorAll('img[loading=lazy]').forEach(i => { i.loading = 'eager'; }));
      await page.waitForTimeout(1500);
      rec.result = await page.evaluate(([sel, o]) => window.__bu.check(sel, o), [sc.root, sc.rootOpts || {}]);
      rec.count = await page.evaluate(() => window.__buCount ?? null);
      const clip = await page.evaluate(sel => { const e = sel.split(',').map(s => document.querySelector(s.trim())).find(Boolean); if (!e) return null; const r = e.getBoundingClientRect(); const sw = document.documentElement.scrollWidth; const x = Math.max(0, r.left + scrollX - 16); return { x, y: Math.max(0, r.top + scrollY - 16), width: Math.min(sw - x, Math.max(r.width + 32, sw - x < 800 ? sw - x : 0)), height: Math.min(r.height + 32, 1400) }; }, sc.clip);
      const file = `${sc.id}-${width}.png`;
      await page.screenshot({ path: join(OUT, 'shots', file), clip: clip && clip.width > 0 && clip.height > 0 ? clip : undefined, fullPage: true, scale: 'css' });
      rec.shot = file;
    } catch (e) { rec.error = String(e.message || e).split('\n')[0]; }
    const n = rec.result ? rec.result.issues.length + (rec.result.pageOverflowX ? 1 : 0) : '?';
    console.log(`${sc.id} @${width}: ${rec.error ? 'ERROR ' + rec.error : n + ' finding(s)'}`);
    results.push(rec);
    await ctx.close();
  }
}
await browser.close();
writeFileSync(join(OUT, 'results.json'), JSON.stringify(results, null, 1));
console.log('wrote', join(OUT, 'results.json'));
