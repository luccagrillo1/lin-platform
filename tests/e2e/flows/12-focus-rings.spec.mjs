// Flow 12: keyboard focus rings (lis-events 1.28.2, lis-directory 0.88.3), and
// the listings search text field's ring on focus (lis-directory 0.88.4).
// Each control here showed no ring when reached with Tab: the single event's
// Add to calendar / Share buttons, the calendar's mini month and "Add to
// calendar" buttons, the listings search button and view toggle, the jobs
// board's town chips and the Local Directory hero's Search button. The fix is
// :focus-visible only, so a mouse press must still show no ring.
// LIS Events is turned on for this file only and off again afterwards.
import { test, expect } from '@playwright/test';
import { e2e } from '../support/helpers.mjs';

let urls;

/** Presses Tab until `sel` (the first match) has focus; fails after `max` presses. */
async function tabTo(page, sel, max = 250) {
	await page.locator(sel).first().waitFor();
	await page.locator('body').evaluate((b) => { document.activeElement?.blur(); window.scrollTo(0, 0); b.focus(); });
	for (let i = 0; i < max; i++) {
		await page.keyboard.press('Tab');
		if (await page.evaluate((s) => document.activeElement?.matches(s) ?? false, sel)) return;
	}
	throw new Error(`Tab never reached ${sel}`);
}

/**
 * The focused element's ring: an outline, or a box-shadow it doesn't have when
 * not focused (Astra gives every button a resting shadow, which isn't a ring).
 */
const ring = (page) => page.evaluate(() => {
	const el = document.activeElement;
	const s = getComputedStyle(el);
	const outline = s.outlineStyle !== 'none' && parseFloat(s.outlineWidth) > 0;
	const focused = s.boxShadow;
	el.blur();
	const rest = getComputedStyle(el).boxShadow;
	return { outline, shadow: focused !== rest, desc: `outline ${s.outlineStyle} ${s.outlineWidth}, box-shadow ${focused} (at rest ${rest})` };
});

async function expectRing(page, sel) {
	await tabTo(page, sel);
	const r = await ring(page);
	expect(r.outline || r.shadow, `${sel} focused from the keyboard: ${r.desc}`).toBe(true);
}

test.describe('keyboard focus rings', () => {
	test.beforeAll(async ({ request }) => {
		const on = await e2e(request, 'events&on=1');
		expect(on.active, `LIS Events active (${on.error})`).toBe(true);
		urls = { ...(await e2e(request, 'worst_case')), ...(await e2e(request, 'focus_pages')) };
		expect(urls.error).toBeUndefined();
	});
	test.afterAll(async ({ request }) => {
		await e2e(request, 'events&on=0');
	});

	test('single event: Add to calendar and Share', async ({ page }) => {
		await page.goto(urls.event_other);
		await expectRing(page, '#lis-single-ics');
		await expectRing(page, '#lis-single-share');
	});

	test('single event: a mouse press shows no ring', async ({ page }) => {
		await page.goto(urls.event_other);
		const box = await page.locator('#lis-single-share').boundingBox();
		await page.mouse.move(box.x + box.width / 2, box.y + box.height / 2);
		await page.mouse.down();
		expect(await page.evaluate(() => document.activeElement?.id)).toBe('lis-single-share');
		const s = await page.locator('#lis-single-share').evaluate((e) => getComputedStyle(e).outlineStyle);
		await page.mouse.move(1, 1); // release away from the button: no click
		await page.mouse.up();
		expect(s, 'outline after a mouse press').toBe('none');
	});

	test('event calendar: mini month and Add to calendar', async ({ page }) => {
		await page.goto(urls.calendar);
		await expectRing(page, '.lis-calendar-app .lis-cal-mini');
		await expectRing(page, '.lis-calendar-app .lis-sb-ics-btn');
	});

	test('listings archive: Search Listings and the view toggle', async ({ page }) => {
		await page.goto(urls.archive);
		await expectRing(page, '.lis-listing-search-submit');
		await expectRing(page, '.lis-listing-view-btn');
	});

	test('listings archive: the search text field shows a ring when focused (lis-directory 0.88.4)', async ({ page }) => {
		await page.goto(urls.archive);
		const field = page.locator('.lis-listing-search-form input[name="lis_q"]');
		await field.click(); // :focus, not :focus-visible: text fields show it on click too (decision 2026-12-23)
		expect(await page.evaluate(() => document.activeElement?.getAttribute('name'))).toBe('lis_q');
		// Polled: Astra's `input { transition: all }` animates the outline in.
		const outline = () => field.evaluate((e) => { const c = getComputedStyle(e); return `${c.outlineStyle} ${c.outlineWidth} ${c.outlineColor}`; });
		await expect.poll(outline, { message: 'outline when focused' }).toBe('solid 2px rgb(44, 82, 64)'); // Pine 700
		await field.blur();
		await expect.poll(() => field.evaluate((e) => getComputedStyle(e).outlineStyle), { message: 'outline at rest' }).toBe('none');
	});

	test('jobs board: town chips', async ({ page }) => {
		await page.goto(urls.jobs);
		await expectRing(page, '.wh .wh-towns button[data-town=""]');
	});

	test('Local Directory hero: Search', async ({ page }) => {
		await page.goto(urls.directory);
		await expectRing(page, '.lis-v2 .lis-v2-search button');
	});
});
