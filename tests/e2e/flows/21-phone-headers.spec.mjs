// Flow 21: phone fixes from the 2026-12-23 phone audit (docs/theme/audits/2026-12-23-production-mobile.md)
// and the security headers (#4 of docs/theme/audits/2026-12-23-production-security.md):
//  - M2: /listings/ keeps the site's 20 px phone gutter (was 52 px);
//  - M4: tap areas of at least 44 px on the listings Grid/List toggle, the Add Listing wizard's
//    Back/Continue/Skip, the A to Z letter rail, the calendar's "only" buttons (touch), the
//    breadcrumb links (phones), and, lin run only, the header search and footer social icons;
//  - L1: 12 px tab bar labels (from 340 px), listing card tags and calendar labels;
//  - L2: the weekend headline's drifting lines stay on screen at 320 px;
//  - L4: breadcrumbs that don't fit end in an ellipsis instead of being cut off;
//  - L6: the calendar's "Add your event free →" arrow never wraps onto a line of its own;
//  - L7: List Your Business's hero isn't sticky on a phone held sideways;
//  - #4: security headers on front-end pages, not in wp-admin, embeds or the Customizer
//    preview (which still loads), and the filter can turn them off.
// LIS Events is turned on for this file only and off again afterwards.
import { test, expect } from '@playwright/test';
import { HEADER } from '../playwright.config.mjs';
import { e2e, signIn, signInAdmin } from '../support/helpers.mjs';

const ADD = '/services/local-directory/add-listing/';
const LYB = '/services/local-directory/list-your-business/';
let pages;
let seed;

/**
 * The tap area of an element, measured with elementFromPoint from its centre outwards
 * (1 px steps, up to 40 px each way): what a finger actually hits, pseudo-elements included.
 */
const hitSize = (loc) => loc.evaluate((el) => {
	el.scrollIntoView({ block: 'center', inline: 'center' });
	const r = el.getBoundingClientRect(), cx = r.left + r.width / 2, cy = r.top + r.height / 2;
	const on = (x, y) => { const t = document.elementFromPoint(x, y); return !!t && (t === el || el.contains(t)); };
	let up = 0; while (up < 40 && on(cx, cy - up - 1)) up++;
	let dn = 0; while (dn < 40 && on(cx, cy + dn + 1)) dn++;
	let lf = 0; while (lf < 40 && on(cx - lf - 1, cy)) lf++;
	let rt = 0; while (rt < 40 && on(cx + rt + 1, cy)) rt++;
	return { h: up + dn + 1, w: lf + rt + 1, box: `${Math.round(r.width)}x${Math.round(r.height)}` };
});

const font = (page, sel) => page.locator(sel).first().evaluate((e) => parseFloat(getComputedStyle(e).fontSize));

test.beforeAll(async ({ request }) => {
	const on = await e2e(request, 'events&on=1');
	expect(on.active, `LIS Events active (${on.error})`).toBe(true);
	seed = await e2e(request, 'seed');
	pages = await e2e(request, 'phone_headers');
	expect(pages.error).toBeUndefined();
});
test.afterAll(async ({ request }) => {
	await e2e(request, 'events&on=0');
	await e2e(request, 'sec_headers&off=0');
});

test.describe('320 px', () => {
	test.use({ viewport: { width: 320, height: 568 }, isMobile: true, hasTouch: true });

	test('M2: /listings/ has a 20 px gutter, so List view titles get the room', async ({ page }) => {
		await page.goto('/listings/');
		// The live site's Customizer gives the theme's content column 20 px sides on phones.
		await page.addStyleTag({ content: '.ast-container { padding-left: 20px !important; padding-right: 20px !important; }' });
		const g = await page.locator('.lis-listing-archive-title').evaluate((h) => {
			const r = h.getBoundingClientRect();
			return [Math.round(r.left), Math.round(document.documentElement.clientWidth - r.right)];
		});
		expect(g, 'left and right gutter of the archive title').toEqual([20, 20]);
	});

	test('M4: Grid / List toggle buttons have a 44 px tall tap area, and look the same', async ({ page }) => {
		await page.goto('/listings/');
		const btns = page.locator('.lis-listing-view-toggle .lis-listing-view-btn');
		expect(await btns.count()).toBeGreaterThan(1);
		for (let i = 0; i < await btns.count(); i++) {
			const s = await hitSize(btns.nth(i));
			expect(s.box, 'drawn size unchanged').toBe('38x34');
			expect(s.h, `button ${i} tap height`).toBeGreaterThanOrEqual(44);
		}
		// The outer corners are still round (the toggle no longer clips them).
		const r = await btns.first().evaluate((b) => getComputedStyle(b).borderTopLeftRadius);
		expect(parseFloat(r)).toBeGreaterThan(0);
	});

	test('M4: Add Listing wizard Back, Continue and Skip have 44 px tap areas', async ({ page }) => {
		await signIn(page, seed.users.buyer, seed.pass);
		await page.goto(ADD);
		await expect(page.locator('.lis-listing-wizard-panel.is-active .lis-listing-wizard-next')).toBeVisible();
		for (const sel of ['.lis-listing-wizard-next', '.lis-listing-wizard-back', '.lis-listing-wizard-skip']) {
			// Show the first panel that has this button, as the audit did (display only).
			const btn = page.locator(`.lis-listing-wizard-panel ${sel}`).first();
			expect(await btn.count(), sel).toBe(1);
			await btn.evaluate((b) => {
				document.querySelectorAll('.lis-listing-wizard-panel').forEach((p) => { p.style.display = 'none'; });
				b.closest('.lis-listing-wizard-panel').style.display = 'block';
				b.hidden = false;
			});
			const s = await hitSize(btn);
			expect(s.h, `${sel} tap height (drawn ${s.box})`).toBeGreaterThanOrEqual(44);
			if (sel.endsWith('skip')) expect(s.w, `${sel} tap width (drawn ${s.box})`).toBeGreaterThanOrEqual(44);
		}
	});

	test('M4: A to Z letters have a 44 px tall tap area that meets the next letter', async ({ page }) => {
		await page.goto(pages.az);
		const a = page.locator('nav.lis-v2-rail > a');
		expect(await a.count(), 'letters with listings').toBeGreaterThan(0);
		const s = await hitSize(a.first());
		expect(s.h, `letter tap height (drawn ${s.box})`).toBeGreaterThanOrEqual(44);
	});

	test('M4/L4: breadcrumbs end in an ellipsis instead of being cut, links 44 px tall (stand-in)', async ({ page }) => {
		await page.goto('/listings/');
		// Stand-in for Astra's breadcrumb bar and the live site's rules for it (Astra 4.x
		// inline CSS and the Code Snippets page skin, copied from staging 2026-12-23).
		await page.addStyleTag({ content: `
			.ast-breadcrumbs .trail-items, .ast-breadcrumbs .trail-items li { display: inline-block; margin: 0; padding: 0; }
			.ast-breadcrumbs .trail-items { list-style: none; }
			.trail-items li::after { padding: 0 .3em; content: "/"; }
			.trail-items li:last-of-type::after { display: none; }
			.ast-breadcrumbs-wrapper, .ast-breadcrumbs-wrapper * { font-weight: 600; font-size: 11px; line-height: 1em; text-transform: uppercase; letter-spacing: 1px; }
			.e2e-crumbs { padding: 10px 60px; background: #fff; }
			.ast-breadcrumbs, .ast-breadcrumbs-wrapper, .ast-breadcrumbs .trail-items li, .ast-breadcrumbs span { font-size: 13px !important; }
			@media (max-width: 600px) {
				.ast-breadcrumbs .trail-items { overflow: hidden; display: flex !important; flex-wrap: nowrap !important; }
				.ast-breadcrumbs .trail-item { flex: 0 0 auto; white-space: nowrap; }
				.ast-breadcrumbs .trail-item.trail-end { flex: 1 1 auto; min-width: 0; display: block; overflow: hidden; text-overflow: ellipsis; }
			}` });
		// Where Astra prints it: between the header and the content.
		await page.evaluate(() => document.querySelector('#masthead').insertAdjacentHTML('afterend',
			'<div class="e2e-crumbs main-header-bar ast-header-breadcrumb"><div class="ast-breadcrumbs-wrapper"><div class="ast-breadcrumbs-inner"><nav class="breadcrumb-trail breadcrumbs"><div class="ast-breadcrumbs"><ul class="trail-items">' +
			'<li class="trail-item trail-begin"><a href="/"><span>Home</span></a></li><li class="trail-item"><a href="/services/"><span>All Services</span></a></li>' +
			'<li class="trail-item"><a href="/services/local-directory/"><span>Local Directory</span></a></li><li class="trail-item trail-end"><span><span>Add Listing</span></span></li>' +
			'</ul></div></nav></div></div></div>'));
		const r = await page.evaluate(() => {
			const ul = document.querySelector('.e2e-crumbs .trail-items').getBoundingClientRect();
			return [...document.querySelectorAll('.e2e-crumbs .trail-item')].map((li) => {
				const t = li.querySelector(':scope > a, :scope > span');
				const cut = t.scrollWidth > t.clientWidth + 0.5;
				return { text: li.textContent.trim(), inRow: li.getBoundingClientRect().right <= ul.right + 0.5, cutWithoutEllipsis: cut && getComputedStyle(t).textOverflow !== 'ellipsis', shown: t.getBoundingClientRect().width > 0 };
			});
		});
		for (const c of r) {
			expect(c.inRow, `"${c.text}" inside the row`).toBe(true);
			expect(c.cutWithoutEllipsis, `"${c.text}" cut without an ellipsis`).toBe(false);
			expect(c.shown, `"${c.text}" shown`).toBe(true);
		}
		const s = await hitSize(page.locator('.e2e-crumbs .trail-begin > a'));
		expect(s.h, `Home tap height (drawn ${s.box})`).toBeGreaterThanOrEqual(44);
	});

	test('L2: the weekend headline\'s lines stay on screen while they drift', async ({ page }) => {
		await page.goto(pages.weekend);
		await expect(page.locator('.lis-wk-l').first()).toBeVisible();
		const out = [];
		// Where each line sits undrifted (this site's fallback font is wider than Gabarito).
		const rest = await page.evaluate(() => [...document.querySelectorAll('.lis-wk-l')].map((l) => {
			const t = l.style.transform; l.style.transform = 'none';
			const g = document.createRange(); g.selectNodeContents(l); const b = g.getBoundingClientRect();
			l.style.transform = t; return [b.left, b.right];
		}));
		for (const y of [0, 150, 300, 450, 600, 900, 1200]) {
			await page.evaluate((y) => window.scrollTo(0, y), y);
			await page.waitForTimeout(120);
			out.push(...await page.evaluate(([y, rest]) => [...document.querySelectorAll('.lis-wk-l')].map((l, i) => {
				const g = document.createRange(); g.selectNodeContents(l); const b = g.getBoundingClientRect(), w = document.documentElement.clientWidth;
				const lo = Math.min(20, rest[i][0]), hi = Math.max(w - 20, rest[i][1]);
				return b.left < lo - 0.5 || b.right > hi + 0.5 ? `"${l.textContent.trim()}" at scroll ${y}: ${Math.round(b.left)}-${Math.round(b.right)} (allowed ${Math.round(lo)}-${Math.round(hi)})` : null;
			}).filter(Boolean), [y, rest]));
		}
		expect(out, 'lines drifting nearer than 20 px to the screen edge, or off it').toEqual([]);
	});

	test('L6: the calendar\'s "Add your event free →" arrow never sits alone on a line', async ({ page }) => {
		await page.goto(pages.calendar);
		const line = page.locator('.lis-cal-hero__line');
		await expect(line).toBeVisible();
		const orphans = await line.evaluate((p) => {
			const a = p.querySelector('a'), arrow = a.querySelector('span');
			const txt = [...a.childNodes].find((n) => n.nodeType === 3 && /free/.test(n.textContent));
			const bad = [];
			for (let w = 120; w <= 300; w += 2) {
				p.style.width = w + 'px';
				const g = document.createRange(), i = txt.textContent.indexOf('free');
				g.setStart(txt, i); g.setEnd(txt, i + 4);
				const free = [...g.getClientRects()].pop(), ar = arrow.getBoundingClientRect();
				if (Math.abs(free.top - ar.top) > 4) bad.push(w);
			}
			return bad;
		});
		expect(orphans, 'widths where the arrow wraps away from "free"').toEqual([]);
	});
});

test.describe('390 px', () => {
	test.use({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true });

	test('L1: tab bar labels, listing card tags and calendar labels are 12 px', async ({ page }) => {
		await page.goto('/listings/');
		expect(await font(page, 'nav.lis-tabbar a span'), 'tab bar label').toBeGreaterThanOrEqual(12);
		// Every label still fits its tab.
		const tight = await page.locator('nav.lis-tabbar a span').evaluateAll((s) => s.filter((e) => e.getBoundingClientRect().width > e.parentElement.getBoundingClientRect().width + 0.5).map((e) => e.textContent));
		expect(tight).toEqual([]);
		// A card tag (the seeded cards have none; this is the archive's markup for one).
		await page.locator('.lis-listing-card').first().evaluate((c) => c.insertAdjacentHTML('beforeend', '<div class="lis-listing-card-tags"><span class="lis-listing-tag">Free Parking</span></div>'));
		expect(await font(page, '.lis-listing-card-tags .lis-listing-tag'), 'card tag').toBeGreaterThanOrEqual(12);
		await page.goto(pages.calendar);
		await expect(page.locator('.lis-calendar-app')).toBeVisible();
		expect(await font(page, '.lis-cal-weekdays > div'), 'month weekday heads on a phone').toBeGreaterThanOrEqual(12);
	});

	test('M4: the calendar\'s "only" buttons have a 44 px tap area on touch screens', async ({ page }) => {
		await page.goto(pages.calendar);
		await page.locator('.lis-cal-pf-btn').click();
		const only = page.locator('.lis-cal-pf-sheet:not([hidden]) .lis-cal-filter-only');
		await expect(only.first()).toBeVisible();
		const s = await hitSize(only.first());
		expect(s.h, `tap height (drawn ${s.box})`).toBeGreaterThanOrEqual(44);
		expect(s.w, `tap width (drawn ${s.box})`).toBeGreaterThanOrEqual(44);
	});

	test('M4: header search and footer social icons have 44 px tap areas (lin)', async ({ page }) => {
		test.skip(HEADER !== 'lin', 'lin header and footer; the lin run only');
		await page.goto('/listings/');
		const s = await hitSize(page.locator('.lin-header .lin-header__search'));
		expect(s.box).toBe('40x40');
		expect(Math.min(s.w, s.h), `search tap area ${s.w}x${s.h}`).toBeGreaterThanOrEqual(44);
		// The footer's links come from the site's own markup; this site has none, so add the theme's markup for two.
		await page.locator('.lin-footer__brand').evaluate((b) => { if (!b.querySelector('.lin-footer__social')) b.insertAdjacentHTML('beforeend', '<div class="lin-footer__social"><a class="lin-footer__social-link lin-footer__social-link--facebook" href="#fb" aria-label="Facebook"></a><a class="lin-footer__social-link lin-footer__social-link--instagram" href="#ig" aria-label="Instagram"></a></div>'); });
		const links = page.locator('.lin-footer__social-link');
		for (let i = 0; i < await links.count(); i++) {
			const f = await hitSize(links.nth(i));
			expect(f.box).toBe('40x40');
			expect(Math.min(f.w, f.h), `social link ${i} tap area ${f.w}x${f.h}`).toBeGreaterThanOrEqual(44);
		}
	});
});

test.describe('1280 px', () => {
	test('L1: calendar month and mini calendar labels are 12 px', async ({ page }) => {
		await page.goto(pages.calendar);
		await expect(page.locator('.lis-cal-weekdays > div').first()).toBeVisible();
		for (const sel of ['.lis-cal-weekdays > div', '.lis-mini-weekrow span', '.lis-mini-day', '.lis-ev-bar', '.lis-ev-more']) {
			const n = await page.locator(sel).count();
			if (!n) {
				// No bar or "+N more" this month: check the rule on a stand-in in the grid.
				await page.locator('.lis-cal-grid').evaluate((g, c) => g.insertAdjacentHTML('beforeend', `<div class="${c}">x</div>`), sel.slice(1));
			}
			expect(await font(page, sel), sel).toBeGreaterThanOrEqual(12);
		}
	});
});

test.describe('844 x 390 touch (phone held sideways)', () => {
	test.use({ viewport: { width: 844, height: 390 }, isMobile: true, hasTouch: true });

	test('L7: List Your Business\'s hero scrolls away instead of pinning the screen', async ({ page }) => {
		await page.goto(LYB);
		const stick = page.locator('.d10-hero .d10-stick');
		await expect(stick).toBeVisible();
		await page.evaluate(() => window.scrollTo(0, 500));
		await page.waitForTimeout(200);
		const top = await stick.evaluate((e) => e.getBoundingClientRect().top);
		expect(top, 'hero top after scrolling 500 px').toBeLessThan(-400);
		// Its photos stay put (no jump of a whole screen height).
		const moved = await page.locator('.d10-hero [data-k]').evaluateAll((els) => els.map((e) => e.style.transform).filter((t) => t && !/translate3d\(0px?, ?-?0(\.0)?px/.test(t)));
		expect(moved).toEqual([]);
	});
});

test.describe('#4 security headers', () => {
	const NAMES = { 'x-content-type-options': 'nosniff', 'referrer-policy': 'strict-origin-when-cross-origin', 'x-frame-options': 'SAMEORIGIN', 'content-security-policy': "frame-ancestors 'self'" };

	test('front-end pages send them; wp-admin and embeds don\'t get ours', async ({ request }) => {
		for (const url of ['/', '/listings/', ADD]) {
			const h = (await request.get(url)).headers();
			for (const [k, v] of Object.entries(NAMES)) expect(h[k], `${k} on ${url}`).toBe(v);
		}
		const id = seed.listings.free;
		const embed = (await request.get(`/?p=${id}&post_type=lis_listing&embed=true`)).headers();
		expect(embed['x-frame-options'], 'embed').toBeUndefined();
		expect(embed['content-security-policy'], 'embed').toBeUndefined();
	});

	test('the filter can turn them off', async ({ request }) => {
		await e2e(request, 'sec_headers&off=1');
		const h = (await request.get('/listings/')).headers();
		for (const k of Object.keys(NAMES)) expect(h[k], k).toBeUndefined();
		await e2e(request, 'sec_headers&off=0');
		expect((await request.get('/listings/')).headers()['x-frame-options']).toBe('SAMEORIGIN');
	});

	test('the Customizer still loads its preview, which gets none of them', async ({ page }) => {
		await signInAdmin(page);
		const previews = [];
		page.on('response', (r) => { if (r.request().resourceType() === 'document' && /customize_changeset_uuid=/.test(r.url())) previews.push(r); });
		// wp-admin: core's own frame headers only, not ours.
		const admin = (await page.goto('/wp-admin/')).headers();
		expect(admin['x-content-type-options'], 'wp-admin').toBeUndefined();
		await page.goto('/wp-admin/customize.php');
		const frame = page.frameLocator('#customize-preview iframe');
		await expect(frame.locator('body')).toHaveClass(/home|blog|page|archive/, { timeout: 60_000 });
		expect(previews.length, 'preview document requests').toBeGreaterThan(0);
		for (const r of previews) {
			const h = r.headers();
			// Core's Customizer sends its own X-Frame-Options and frame-ancestors for the preview;
			// ours (nosniff, Referrer-Policy) are left off it.
			expect(h['x-content-type-options'], 'preview nosniff').toBeUndefined();
			expect(h['referrer-policy'], 'preview Referrer-Policy').toBeUndefined();
		}
	});
});
