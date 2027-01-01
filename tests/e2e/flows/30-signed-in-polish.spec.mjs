// Flow 30: contrast, link and spacing fixes from the 2026-12-25 signed-in checks
// on staging (docs/plans/2026-12-23-production-rollout.md, R8 and R9; axe
// color-contrast and link-in-text-block there).
//  notice    WP User Manager's "You are currently logged in" notice on lin's
//            Login template and plain pages (Password reset): Info #2A5B78 text,
//            4.5:1 or more, links underlined (lin run);
//  register  the terms line's links are underlined (lin run);
//  settings  the "We only email you…" note is 4.5:1 or more (lis-directory);
//            the Data Deletion button keeps a gap above the footer (lin run);
//  saved     with nothing saved, "Your weekend" uses the account's empty state
//            (centred, "See what's on" button) like Saved listings; with only
//            later events, its inline "See what's on" is underlined; the next
//            section starts 32 px or more below (lis-events);
//  jobs      "Post a new job" keeps a gap above the empty box (lis-directory);
//  events    My Events' empty-state "Submit an event" is Pine, like Overview's
//            (lis-events; it was Clay);
//  listings  with no listings, My Listings shows one add button (the empty
//            state's), with listings the top one (lin run);
//  rent      For Rent's filters on a phone: Min / Max and Beds / Baths in
//            pairs, Area, Sort and Search across, one left edge (lis-directory;
//            signed out too);
//  gap       on phones a plain page keeps 48 px between its last line and the
//            footer (was 0); a page ending in a full-width band gets none (lin
//            run; mobile L5, Lucca's pick from design/phone-gutter-mock).
// Seeds with ?lin_e2e=f30_seed (support/mu-plugins/lin-e2e-flow30.php).
import { test, expect } from '@playwright/test';
import { e2e, signIn } from '../support/helpers.mjs';
import { HEADER } from '../playwright.config.mjs';

let urls;

/** WCAG contrast of an element's text against the first opaque background behind it. */
const contrast = (loc) => loc.evaluate((el) => {
	const rgb = (c) => (c.match(/[\d.]+/g) || []).map(Number);
	const lum = ([r, g, b]) => [r, g, b].map((v) => { v /= 255; return v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4; }).reduce((s, v, i) => s + v * [0.2126, 0.7152, 0.0722][i], 0);
	let bg = null;
	for (let e = el; e; e = e.parentElement) { const c = rgb(getComputedStyle(e).backgroundColor); if (c.length === 3 || c[3] === 1) { bg = c.slice(0, 3); break; } }
	bg = bg || [255, 255, 255];
	const s = getComputedStyle(el);
	let fg = rgb(s.color).slice(0, 3);
	let op = 1; for (let e = el; e; e = e.parentElement) op *= Number(getComputedStyle(e).opacity);
	fg = fg.map((v, i) => v * op + bg[i] * (1 - op)); // opacity blends the text into the background
	const [a, b] = [lum(fg), lum(bg)].sort((x, y) => y - x);
	return (a + 0.05) / (b + 0.05);
});
// Staging's base rules that this test site lacks (Astra's global settings there,
// read with DevTools on 2026-12-25): body text Ink 600, links without underline
// (staging has Astra's "underline content links" off; here it is on, which adds
// .ast-single-post .entry-content a{underline}), paragraphs without a bottom
// margin. Each check runs against them, as on the site.
const STAGING_BASE = 'body{color:#5C6159} a,a:focus,a:hover,a:visited{text-decoration:none} a:where(:not(.wp-element-button)){text-decoration:none} .ast-single-post .entry-content a{text-decoration:none} p,.entry-content p{margin-bottom:0}';
const asOnStaging = (page) => page.addStyleTag({ content: STAGING_BASE });
const underlined = (loc) => loc.evaluate((e) => getComputedStyle(e).textDecorationLine.includes('underline'));
const gap = (page, upper, lower) => page.evaluate(([u, l]) => Math.round(document.querySelector(l).getBoundingClientRect().top - document.querySelector(u).getBoundingClientRect().bottom), [upper, lower]);

test.describe('signed-in polish', () => {
	test.beforeAll(async ({ request }) => {
		const on = await e2e(request, 'events&on=1');
		expect(on.active, `LIS Events active (${on.error})`).toBe(true);
		urls = await e2e(request, 'f30_seed');
		expect(urls.error).toBeUndefined();
	});
	test.afterAll(async ({ request }) => {
		await e2e(request, 'f30_reset');
		await e2e(request, 'events&on=0');
	});

	test('notice: WP User Manager\'s signed-in notice reads at 4.5:1, links underlined', async ({ page }) => {
		test.skip(HEADER !== 'lin', 'the Login and plain templates are the lin theme');
		for (const url of [urls.login, urls.plain]) {
			await page.goto(url);
		await asOnStaging(page);
			const p = page.locator('.wpum-already-logged-in > p');
			await expect(p).toBeVisible();
			expect(await p.evaluate((e) => getComputedStyle(e).color), url).toBe('rgb(42, 91, 120)');
			expect(await contrast(p), url).toBeGreaterThanOrEqual(4.5);
			for (const a of await page.locator('.wpum-already-logged-in a').all()) expect(await underlined(a), url).toBe(true);
		}
	});

	test('register: the terms line\'s links are underlined', async ({ page }) => {
		test.skip(HEADER !== 'lin', 'the Register template is the lin theme');
		await page.goto(urls.register);
		await asOnStaging(page);
		const links = page.locator('.lin-account-card-body > .wp-block-paragraph a');
		await expect(links).toHaveCount(2);
		for (const a of await links.all()) expect(await underlined(a)).toBe(true);
	});

	test('settings: the email note reads at 4.5:1; the last button clears the footer', async ({ page }) => {
		await signIn(page, urls.user, urls.pass);
		await page.goto(urls.settings);
		await asOnStaging(page);
		const note = page.locator('.lis-account-settings-note').first();
		await expect(note).toBeVisible();
		expect(await contrast(note)).toBeGreaterThanOrEqual(4.5);
		if (HEADER === 'lin') {
			// Its own bottom margin: on staging (Astra's footer) nothing else separates
			// it from the footer; lin's footer here would hide a missing margin.
			const mb = await page.locator('.lin-account-data').evaluate((e) => parseFloat(getComputedStyle(e).marginBottom));
			expect(mb, 'Data Deletion bottom margin').toBeGreaterThanOrEqual(40);
		}
	});

	test('saved: nothing saved shows the account\'s empty state, like Saved listings', async ({ page }) => {
		await signIn(page, urls.user, urls.pass);
		await page.goto(urls.saved);
		await asOnStaging(page);
		const none = page.locator('.lis-saved-events .lis-account-empty');
		await expect(none).toBeVisible();
		await expect(none).toContainText('Tap ☆ Save on any event');
		expect(await none.evaluate((e) => getComputedStyle(e).textAlign)).toBe('center');
		const btn = none.locator('a.lis-listing-thankyou-btn');
		await expect(btn).toHaveText('See what’s on');
		expect(await btn.getAttribute('href')).toContain('when=weekend');
		await expect(page.locator('.lis-saved-events-hint')).toHaveCount(0);
		expect(await gap(page, '.lis-saved-events', '.e2e-f30-next'), 'room before Saved listings').toBeGreaterThanOrEqual(32);
	});

	test('saved: with only later events, "See what\'s on" is an underlined inline link', async ({ page }) => {
		await signIn(page, urls.saver, urls.pass);
		await page.goto(urls.saved);
		await asOnStaging(page);
		await expect(page.locator('.lis-saved-events .lis-account-empty')).toHaveCount(0);
		await expect(page.locator('.lis-saved-events-list')).toContainText('E2E Flow30 Later Event');
		const link = page.locator('.lis-saved-events-empty a');
		await expect(link).toBeVisible();
		expect(await underlined(link)).toBe(true);
	});

	test('jobs: "Post a new job" keeps a gap above the empty box', async ({ page }) => {
		await signIn(page, urls.user, urls.pass);
		await page.goto(urls.jobs);
		await asOnStaging(page);
		await expect(page.locator('.lis-job-dashboard .lis-job-btn--primary')).toBeVisible();
		expect(await gap(page, '.lis-job-dashboard .lis-job-btn--primary', '.lis-job-empty')).toBeGreaterThanOrEqual(12);
	});

	test('events: My Events\' empty-state "Submit an event" is Pine', async ({ page }) => {
		await signIn(page, urls.user, urls.pass);
		await page.goto(urls.events);
		const btn = page.locator('.lis-my-events-empty-actions .lis-btn-primary');
		await expect(btn).toHaveText('Submit an event');
		expect(await btn.evaluate((e) => getComputedStyle(e).backgroundColor)).toBe('rgb(44, 82, 64)');
	});

	test('listings: one add button with no listings, the top one with listings', async ({ page }) => {
		test.skip(HEADER !== 'lin', 'the Listings template is the lin theme');
		await signIn(page, urls.user, urls.pass);
		await page.goto(urls.listings);
		await expect(page.locator('.lis-account-empty .lis-listing-thankyou-btn')).toBeVisible();
		await expect(page.locator('.lin-account-add')).toBeHidden();
		await page.context().clearCookies();
		await signIn(page, urls.owner, urls.pass);
		await page.goto(urls.listings);
		await expect(page.locator('.lis-account-empty')).toHaveCount(0);
		await expect(page.locator('.lin-account-add')).toBeVisible();
	});

	test('rent: For Rent\'s filters line up on a phone', async ({ page }) => {
		await page.setViewportSize({ width: 390, height: 900 });
		await page.goto(urls.rent);
		const box = async (sel) => page.locator(`.lis-re-filters ${sel}`).boundingBox();
		const [min, max, beds, baths, area, sort, go] = await Promise.all(['[name=re_min]', '[name=re_max]', '[name=re_beds]', '[name=re_baths]', '[name=re_area]', '[name=re_sort]', '.lis-listing-search-submit'].map(box));
		const r = (n) => Math.round(n);
		expect(r(min.y), 'Min and Max on one line').toBe(r(max.y));
		expect(r(beds.y), 'Beds and Baths on one line').toBe(r(baths.y));
		expect(r(min.width), 'Min as wide as Max').toBe(r(max.width));
		expect(r(beds.x), 'Beds under Min').toBe(r(min.x));
		for (const [name, b] of [['Area', area], ['Sort', sort], ['Search', go]]) {
			expect(r(b.x), `${name} starts at the left edge`).toBe(r(min.x));
			expect(r(b.x + b.width), `${name} reaches the right edge`).toBe(r(max.x + max.width));
		}
		expect(r(beds.y - (min.y + min.height)), 'no tall gaps between rows').toBeLessThanOrEqual(40);
	});

	test('gap: on phones a plain page keeps 48 px above the footer, a band page none', async ({ page }) => {
		test.skip(HEADER !== 'lin', 'the plain template is the lin theme');
		const FOOT = '#page > footer, footer.site-footer, .lin-footer';
		await page.setViewportSize({ width: 390, height: 860 });
		await page.goto(urls.gaptext);
		await asOnStaging(page);
		const above = await page.evaluate((f) => Math.round(document.querySelector(f).getBoundingClientRect().top - document.querySelector('.e2e-f30-last').getBoundingClientRect().bottom), FOOT);
		expect(above, 'last paragraph to footer at 390').toBe(48);
		await page.goto(urls.gapband);
		expect(await page.locator('#primary').evaluate((e) => getComputedStyle(e).paddingBottom), 'band page').toBe('0px');
		await page.setViewportSize({ width: 1280, height: 860 });
		await page.goto(urls.gaptext);
		expect(await page.locator('#primary').evaluate((e) => getComputedStyle(e).paddingBottom), 'desktop unchanged').not.toBe('48px');
	});
});
