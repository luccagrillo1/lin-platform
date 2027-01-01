// Flow 8: site search, guarding the 0.77.1 fixes that 0.79.0–0.81.0 silently
// reverted (plan §4.8, CHANGELOG 0.81.1):
//  - the header search's Cancel, clear and Search buttons keep their colours on
//    hover and focus (Astra's button hover rule was turning Cancel dark);
//  - live typing on the results page sets the tab title in the server's format.
// And the 0.88.1 fix: rows past the first 8 of a group stay hidden until
// "Show all" (they shared the Cancel button's class, whose `all:unset` beat
// the `hidden` attribute), and Cancel still closes the header search.
import { test, expect } from '@playwright/test';
import { e2e, typeSearch } from '../support/helpers.mjs';

/** Background and text colour of an element, plus the search palette it should use. */
const colours = (loc) => loc.evaluate((el) => {
	const root = el.closest('.lis-ss') || document.documentElement;
	const v = (n) => {
		const probe = document.createElement('i');
		probe.style.color = `var(${n})`;
		root.appendChild(probe);
		const c = getComputedStyle(probe).color;
		probe.remove();
		return c;
	};
	const cs = getComputedStyle(el);
	return { bg: cs.backgroundColor, fg: cs.color, pine700: v('--ss-pine-700'), pine100: v('--ss-pine-100'), white: 'rgb(255, 255, 255)' };
});

test('header search: Cancel keeps its colours on hover and focus', async ({ page, request }) => {
	await e2e(request, 'seed');
	await page.goto('/');
	// Astra's icon, or the lin header's (which keeps the class; both kept here).
	await page.locator('#masthead').locator('.astra-search-icon, .lin-header__search').locator('visible=true').first().click();
	const ui = page.locator('.lis-ss').first();
	await expect(ui.locator('input')).toBeVisible();
	await ui.locator('input').fill('plumb');

	const cancel = ui.locator('.lis-ss-close');
	await cancel.hover();
	let c = await colours(cancel);
	expect(c.fg, 'Cancel text on hover').toBe(c.pine700);
	expect([c.white, c.pine100], 'Cancel background on hover').toContain(c.bg);

	await cancel.focus();
	c = await colours(cancel);
	expect(c.fg, 'Cancel text on focus').toBe(c.pine700);
	expect([c.white, c.pine100], 'Cancel background on focus').toContain(c.bg);

	const clear = ui.locator('.lis-ss-clear');
	await expect(clear).toBeVisible();
	await clear.focus();
	c = await colours(clear);
	expect(c.bg, 'clear button background on focus').toBe('rgba(0, 0, 0, 0)');
});

test('results page: typing sets the tab title the way the server does', async ({ page, request }) => {
	await e2e(request, 'seed');
	await page.goto('/?s=bakery');
	const serverTitle = await page.title();
	expect(serverTitle).toMatch(/^"bakery" - /); // LIS's format (see the title filter in lin-e2e.php)

	await typeSearch(page, 'plumbing');
	await expect(page).toHaveTitle(serverTitle.replace('"bakery"', '"plumbing"'));
	await expect(page.locator('.lis-ss-page')).toContainText('E2E Free Plumbing');
});

test('results page: the Search button keeps its colours on focus', async ({ page }) => {
	await page.goto('/?s=bakery');
	const go = page.locator('.lis-ss-page .lis-ss-go');
	await expect(go).toBeVisible();
	await go.focus();
	const c = await colours(go);
	expect(c.bg, 'Search button background on focus').toBe(c.pine700);
	expect(c.fg, 'Search button text on focus').toBe(c.white);
});

test('results page: rows past the first 8 stay hidden until "Show all"', async ({ page, request }) => {
	await e2e(request, 'seed');
	await e2e(request, 'search_many'); // 12 Zebracake listings

	const check = async () => {
		const sec = page.locator('.lis-ss-page .lis-ss-sec--biz');
		const rows = sec.locator('[data-in]');
		await expect(rows.first()).toBeVisible();
		const n = await rows.count();
		expect(n, 'businesses in the group (12 seeded, one may be the best match)').toBeGreaterThan(8);
		await expect(sec.locator('[data-in]:visible'), 'rows shown before "Show all"').toHaveCount(8);
		for (let i = 8; i < n; i++) await expect(rows.nth(i), `row ${i + 1} before "Show all"`).toBeHidden();
		await sec.locator('.lis-ss-more').click();
		await expect(sec.locator('.lis-ss-more')).toHaveCount(0);
		await expect(sec.locator('[data-in]:visible'), 'rows shown after "Show all"').toHaveCount(n);
		// Shown rows are full cards, not the Cancel button's unset pill.
		const h = await rows.nth(n - 1).evaluate((el) => el.getBoundingClientRect().height);
		const h0 = await rows.first().evaluate((el) => el.getBoundingClientRect().height);
		expect(Math.abs(h - h0), 'last row as tall as the first').toBeLessThan(2);
	};

	// As the server renders it.
	await page.goto('/?s=zebracake');
	await check();
	// As the page's script renders it while typing.
	await page.goto('/?s=bakery');
	await typeSearch(page, 'zebracake');
	await expect(page.locator('.lis-ss-page .lis-ss-sec--biz')).toContainText('E2E Zebracake');
	await check();
});

test('header search: Cancel closes it', async ({ page, request }) => {
	await e2e(request, 'seed');
	await page.goto('/');
	await page.locator('#masthead').locator('.astra-search-icon, .lin-header__search').locator('visible=true').first().click();
	const ui = page.locator('.lis-ss').first();
	await expect(ui.locator('input')).toBeVisible();
	await ui.locator('.lis-ss-close').click();
	await expect(ui.locator('input')).toBeHidden();
});
