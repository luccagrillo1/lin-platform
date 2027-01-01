// Flow 11: worst-case content (break-ui audit 2026-12-22,
// docs/theme/audits/2026-12-22-break-ui.md), guarding the lis-directory 0.88.2 /
// lis-events 1.28.1 fixes:
//  - F8: a URL in a listing's description no longer makes the single listing
//    page scroll sideways on a phone (grid tracks were `1fr`, min-width auto);
//  - F3: a URL in a card excerpt breaks inside the card;
//  - F11: an event with a one-word title in "Also happening this weekend" no
//    longer makes the single event page scroll sideways at 390 px, and neither
//    does that title as the page's own heading (found by this flow);
//  - F9: a one-word listing name in the no-photo header (found by this flow);
//  - F10: that title breaks inside its card on the event category page;
//  - F14: a long one-word Local Directory search doesn't widen the page;
//  - F13: the search summary says "1 business", not "1 businesses".
// LIS Events is turned on for this file only and off again afterwards.
import { test, expect } from '@playwright/test';
import { e2e, typeSearch } from '../support/helpers.mjs';

const ONE_WORD = 'SandpointPaddleboardAndKayakRentals.com';
let urls;

/** Sideways scroll of the whole page, in px (0 = none). */
const sideways = (page) => page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);

/** Elements whose text is wider than their own box. */
const wider = (page, sel) => page.locator(sel).evaluateAll((els) => els
	.filter((e) => e.getClientRects().length && e.scrollWidth > e.clientWidth + 1)
	.map((e) => `${e.className}: ${e.scrollWidth} > ${e.clientWidth}`));

test.describe('worst-case content at 390 px', () => {
	test.use({ viewport: { width: 390, height: 844 } });

	test.beforeAll(async ({ request }) => {
		const on = await e2e(request, 'events&on=1');
		expect(on.active, `LIS Events active (${on.error})`).toBe(true);
		urls = await e2e(request, 'worst_case');
		expect(urls.error).toBeUndefined();
	});
	test.afterAll(async ({ request }) => {
		await e2e(request, 'events&on=0');
	});

	test('single listing with a URL in its description: no sideways scroll', async ({ page }) => {
		await page.goto(urls.listing);
		await expect(page.locator('.lis-listing-content')).toContainText('summer-2027');
		expect(await sideways(page), 'page scrolls sideways by').toBe(0);
	});

	test('listing archive: no sideways scroll, the excerpt URL breaks inside the card', async ({ page }) => {
		await page.goto(urls.archive);
		const card = page.locator('.lis-listing-card', { hasText: ONE_WORD });
		await expect(card).toBeVisible();
		expect(await sideways(page), 'page scrolls sideways by').toBe(0);
		expect(await wider(page, '.lis-listing-card-excerpt'), 'excerpts wider than their box').toEqual([]);
	});

	test('single event with a one-word event this weekend: no sideways scroll', async ({ page }) => {
		await page.goto(urls.event_other);
		await expect(page.locator('.lis-weekend-name', { hasText: ONE_WORD })).toBeVisible();
		expect(await sideways(page), 'page scrolls sideways by').toBe(0);
		expect(await wider(page, '.lis-weekend-name'), 'weekend card names wider than their box').toEqual([]);
		await page.goto(urls.event_word);
		expect(await sideways(page), 'one-word event page scrolls sideways by').toBe(0);
	});

	test('event category page: the one-word title breaks inside its card', async ({ page }) => {
		await page.goto(urls.event_term);
		await expect(page.locator('.lis-event-title', { hasText: ONE_WORD })).toBeVisible();
		expect(await wider(page, '.lis-event-title'), 'event titles wider than their box').toEqual([]);
		expect(await sideways(page), 'page scrolls sideways by').toBe(0);
	});

	test('Local Directory search for a long one-word query: no sideways scroll', async ({ page }) => {
		await page.goto(urls.all_listings + '?lis_q=' + encodeURIComponent('SandpointPaddleboardAndKayakRentalsWinterFestival2027'));
		await expect(page.locator('.lis-v2-sub')).toContainText('0 places');
		expect(await sideways(page), 'page scrolls sideways by').toBe(0);
	});
});

test('search summary: singular label for a group of one', async ({ page, request }) => {
	await e2e(request, 'events&on=1');
	try {
		await e2e(request, 'worst_case');
		await page.goto('/?s=quillowort');
		const sum = page.locator('.lis-ss-page .lis-ss-sum');
		await expect(sum, 'server-rendered').toContainText('3 results');
		await expect(sum).toContainText('1 business, 2 articles');
		await expect(sum).not.toContainText('1 businesses');

		// The same line as the results page redraws it while typing.
		await typeSearch(page, 'quillowor');
		await expect(sum, 'redrawn for the new query').toContainText('“quillowor”');
		await expect(sum, 'script-rendered').toContainText('1 business, 2 articles');
		await expect(sum).not.toContainText('1 businesses');
	} finally {
		await e2e(request, 'events&on=0');
	}
});

// lis-directory 0.88.3: on a phone the results page's "Jump to" chips ran 16 px
// past their column to the screen edge (margin-right: -16px). They scroll inside
// their own box now, and the page doesn't scroll sideways.
test('search results at 390 px: the Jump to chips stay inside their column', async ({ page, request }) => {
	await page.setViewportSize({ width: 390, height: 844 });
	await e2e(request, 'events&on=1');
	try {
		await e2e(request, 'worst_case');
		await page.goto('/?s=quillowort');
		const nav = page.locator('.lis-ss-page .lis-ss-jump');
		await expect(nav).toBeVisible();
		const m = await nav.evaluate((n) => ({
			nav: n.getBoundingClientRect().right,
			column: n.parentElement.getBoundingClientRect().right,
			sideways: document.documentElement.scrollWidth - document.documentElement.clientWidth,
		}));
		expect(m.nav, `jump nav right edge vs its column (${m.column})`).toBeLessThanOrEqual(m.column + 0.5);
		expect(m.sideways, 'page scrolls sideways by').toBe(0);
	} finally {
		await e2e(request, 'events&on=0');
	}
});
