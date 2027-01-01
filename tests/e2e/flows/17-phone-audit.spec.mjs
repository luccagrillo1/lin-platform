// Flow 17: the phone audit of 2026-12-23 (docs/theme/audits/2026-12-23-production-mobile.md),
// lis-directory 0.88.7, lis-events 1.28.5, and lin (M3, M5 on Creative Studio):
//  - H1: event cards on an event term page fit their list at 320 px (minmax(300px) was wider);
//  - H2: /listings/ Grid view cards fit their grid at 320 px (minmax(280px));
//  - H3: the phone tab bar isn't shown on the Add Listing wizard, so Back/Continue aren't under it;
//  - M1: with the bar showing at the end of a page, the footer's last line isn't under it
//    (the live site's Additional CSS has `html, body { height: 100% }`, so body padding
//    ended one screen down; this flow gives the page that rule);
//  - M5: on a touch screen held sideways (844 x 390, desktop layout) our form controls are
//    16 px, so iOS doesn't zoom in on focus;
//  - M3 (lin run only): the theme turns off Jetpack Infinite Scroll's fixed footer strip.
// LIS Events is turned on for this file only and off again afterwards.
import { test, expect } from '@playwright/test';
import { HEADER } from '../playwright.config.mjs';
import { e2e, signIn } from '../support/helpers.mjs';

const ADD = '/services/local-directory/add-listing/';
let urls;
let pages;
let focus;

/** Cards (by selector) wider than their parent's content box: "class: card > box". */
const tooWide = (page, sel) => page.locator(sel).evaluateAll((els) => els
	.filter((e) => e.getClientRects().length)
	.map((e) => {
		const p = e.parentElement, cs = getComputedStyle(p);
		const box = p.clientWidth - parseFloat(cs.paddingLeft) - parseFloat(cs.paddingRight);
		const w = e.getBoundingClientRect().width, right = e.getBoundingClientRect().right;
		return { w, box, right, vw: document.documentElement.clientWidth };
	})
	.filter((r) => r.w > r.box + 0.5 || r.right > r.vw + 0.5)
	.map((r) => `${Math.round(r.w)} px card in a ${Math.round(r.box)} px box, right edge ${Math.round(r.right)} in ${r.vw}`));

test.beforeAll(async ({ request }) => {
	const on = await e2e(request, 'events&on=1');
	expect(on.active, `LIS Events active (${on.error})`).toBe(true);
	urls = await e2e(request, 'worst_case');
	expect(urls.error).toBeUndefined();
	pages = await e2e(request, 'phone_audit');
	focus = await e2e(request, 'focus_pages');
});
test.afterAll(async ({ request }) => {
	await e2e(request, 'events&on=0');
});

test.describe('320 px', () => {
	test.use({ viewport: { width: 320, height: 568 }, isMobile: true, hasTouch: true });

	test('H1: event cards fit their list on an event term page', async ({ page }) => {
		await page.goto(urls.event_term);
		await expect(page.locator('.lis-events-list .lis-event-card').first()).toBeVisible();
		expect(await tooWide(page, '.lis-events-list > .lis-event-card'), 'event cards wider than their list').toEqual([]);
	});

	test('H2: listing cards fit the grid in Grid view', async ({ page }) => {
		await page.goto('/listings/');
		await page.locator('.lis-listing-view-btn[data-view="grid"]').click();
		await expect(page.locator('[data-lis-listing-results]')).not.toHaveClass(/lis-listing-grid--list/);
		await expect(page.locator('.lis-listing-grid > .lis-listing-card').first()).toBeVisible();
		expect(await tooWide(page, '.lis-listing-grid > .lis-listing-card'), 'listing cards wider than their grid').toEqual([]);
	});

	test('H3: no tab bar on the Add Listing wizard; Continue is not covered', async ({ page, request }) => {
		const s = await e2e(request, 'seed');
		await signIn(page, s.users.buyer, s.pass);
		await page.goto(ADD);
		const next = page.locator('.lis-listing-wizard-panel.is-active .lis-listing-wizard-next');
		await expect(next).toBeVisible();
		await expect(page.locator('nav.lis-tabbar')).toBeHidden();
		await next.scrollIntoViewIfNeeded();
		const hit = await next.evaluate((b) => {
			const r = b.getBoundingClientRect();
			const top = document.elementFromPoint(r.left + r.width / 2, r.top + r.height / 2);
			return !!top && (top === b || b.contains(top));
		});
		expect(hit, 'Continue is the element at its own centre').toBe(true);
		// The bar shows on other pages.
		await page.goto('/listings/');
		await expect(page.locator('nav.lis-tabbar')).toBeVisible();
	});
});

test.describe('390 px', () => {
	test.use({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true, reducedMotion: 'reduce' });

	test('M1: the footer\'s last line is not under the tab bar at the end of the page', async ({ page }) => {
		await page.goto('/listings/');
		// The live site's Additional CSS (staging and production, 2026-12-23).
		await page.addStyleTag({ content: 'html, body { height: 100%; } .lis-tabbar { transition: none !important; }' });
		await page.evaluate(() => window.scrollTo(0, document.documentElement.scrollHeight));
		await page.waitForTimeout(300);
		// As after a small scroll up: the bar is showing.
		await page.evaluate(() => document.querySelector('nav.lis-tabbar').classList.remove('is-hidden'));
		const bar = page.locator('nav.lis-tabbar');
		await expect(bar).toBeVisible();
		const r = await page.evaluate(() => {
			const texts = [...document.querySelectorAll('#colophon *')]
				.filter((e) => e.getClientRects().length && [...e.childNodes].some((n) => n.nodeType === 3 && n.textContent.trim()));
			const last = texts.sort((a, b) => b.getBoundingClientRect().bottom - a.getBoundingClientRect().bottom)[0];
			return { text: last.textContent.trim().slice(0, 40), bottom: last.getBoundingClientRect().bottom, barTop: document.querySelector('nav.lis-tabbar').getBoundingClientRect().top };
		});
		expect(r.bottom, `"${r.text}" ends at ${Math.round(r.bottom)}, the bar starts at ${Math.round(r.barTop)}`).toBeLessThanOrEqual(r.barTop);
	});
});

test.describe('844 x 390 touch (phone held sideways)', () => {
	test.use({ viewport: { width: 844, height: 390 }, isMobile: true, hasTouch: true });

	/** Font sizes (px) of the matching controls, by selector. */
	const sizes = (page, sel) => page.locator(sel).evaluateAll((els) => els.map((e) => parseFloat(getComputedStyle(e).fontSize)));

	test('M5: our form controls are at least 16 px', async ({ page }) => {
		const checks = [
			[urls.all_listings, '.lis-v2 .lis-v2-bar select'],
			['/listings/', '.lis-listing-search-form :is(input[type="text"], input[type="search"], select)'],
			[pages.events_list, '.lis-list-search-input'],
			[focus.calendar, '.lis-cal-subscribe select'],
		];
		for (const [url, sel] of checks) {
			await page.goto(url);
			const got = await sizes(page, sel);
			expect(got.length, `${sel} on ${url}`).toBeGreaterThan(0);
			expect(Math.min(...got), `${sel} on ${url}`).toBeGreaterThanOrEqual(16);
		}
	});

	test('M5: Creative Studio quote form\'s phone country search is 16 px (lin)', async ({ page }) => {
		test.skip(HEADER !== 'lin', 'lin page CSS; the lin run only');
		await page.goto(pages.creative_studio);
		await expect(page.locator('.lin-creative-studio')).toBeVisible();
		// Stand-in for SureForms' phone field and its rule (sureforms 2.14.1,
		// blocks/default/frontend.min.css: font-size var(--srfm-dropdown-font-size), 14 px here).
		await page.addStyleTag({ content: '.iti .iti__dropdown-content .iti__search-input { font-size: 14px; }' });
		await page.evaluate(() => document.querySelector('.lin-creative-studio').insertAdjacentHTML('beforeend',
			'<div class="iti"><div class="iti__dropdown-content"><input type="text" class="iti__search-input"></div></div>'));
		expect(await sizes(page, '.iti__search-input')).toEqual([16]);
	});
});

test('M3: Jetpack Infinite Scroll footer strip is off (lin)', async ({ request }) => {
	test.skip(HEADER !== 'lin', 'lin theme setting; the lin run only');
	const s = await e2e(request, 'is_support');
	expect(s.stylesheet).toBe('lin');
	expect(s.args).toMatchObject({ container: 'main', footer: false });
});
