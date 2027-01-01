// Flow 22: leftovers from the 2026-12-23 production audits
// (docs/theme/audits/2026-12-23-production-flows.md, -mobile.md).
//  flows L6   Jetpack Infinite Scroll is off on the jobs board and on event
//             venue / organizer / category pages, which draw their own lists
//             (its script threw a TypeError there); listings stay off too;
//  flows L8   "+ Add to calendar" opened by a tap or click doesn't move focus
//             into the menu (no keyboard ring); Enter still does;
//  speed      listing cards after the first row of 4 load their photo lazily
//             (they come from the template's own query, so WordPress never did);
//  mobile L3  related-post excerpts are clamped to whole lines, not cut at
//             Jetpack's 100 px (lin run).
// Seeds with ?lin_e2e=f22_pages (support/mu-plugins/lin-e2e-flow22.php).
import { test, expect } from '@playwright/test';
import { e2e } from '../support/helpers.mjs';
import { HEADER } from '../playwright.config.mjs';

let urls;
const withParam = (u, q) => u + (u.includes('?') ? '&' : '?') + q;
const isOn = async (page, url) => {
	await page.goto(withParam(url, 'lin_e2e_is=1'));
	return page.locator('meta[name="lin-e2e-is"]').getAttribute('content');
};

test.describe('audit leftovers', () => {
	test.beforeAll(async ({ request }) => {
		const on = await e2e(request, 'events&on=1');
		expect(on.active, `LIS Events active (${on.error})`).toBe(true);
		urls = await e2e(request, 'f22_pages');
		expect(urls.error).toBeUndefined();
	});
	test.afterAll(async ({ request }) => {
		await e2e(request, 'events&on=0');
	});

	test('L6: Infinite Scroll is off on the jobs board, event venue pages and listings', async ({ page }) => {
		expect(await isOn(page, urls.jobs), 'jobs board').toBe('0');
		expect(await isOn(page, urls.venue), 'venue page').toBe('0');
		expect(await isOn(page, urls.listings), 'listings').toBe('0');
		// A blog list keeps it (control): the filter isn't simply off everywhere.
		expect(await isOn(page, new URL(urls.post).origin + '/?s=E2E+Flow22'), 'search results').toBe('1');
	});

	test('L8: a tap on Add to calendar opens the menu without moving focus into it', async ({ page }) => {
		await page.goto(urls.event);
		const toggle = page.locator('#lis-single-ics');
		await toggle.click();
		await expect(page.locator('.lis-ics-menu')).toBeVisible();
		expect(await page.evaluate(() => document.activeElement?.classList.contains('lis-ics-item')), 'focus stayed off the menu items').toBe(false);
		// Close it, then open with the keyboard: focus goes to the first item.
		await page.keyboard.press('Escape');
		await expect(page.locator('.lis-ics-menu')).toBeHidden();
		await toggle.focus();
		await page.keyboard.press('Enter');
		await expect.poll(() => page.evaluate(() => document.activeElement?.classList.contains('lis-ics-item'))).toBe(true);
	});

	test('speed: listing card photos after the first 4 are lazy, the first is high priority', async ({ page, request }) => {
		const { url } = await e2e(request, 'f22_photos');
		expect(url).toBeTruthy();
		await page.goto(url);
		const imgs = await page.locator('.lis-listing-grid img.lis-listing-card-thumb').evaluateAll((els) => els.map((e) => ({ loading: e.getAttribute('loading'), fp: e.getAttribute('fetchpriority') })));
		expect(imgs.length, 'six photo cards').toBe(6);
		expect(imgs.slice(0, 4).map((i) => i.loading), 'first row not lazy').not.toContain('lazy');
		expect(imgs.slice(4).map((i) => i.loading)).toEqual(['lazy', 'lazy']);
		expect(imgs[0].fp, 'first card').toBe('high');
		expect(imgs.slice(1).map((i) => i.fp), 'only the first is high').not.toContain('high');
	});

	test('mobile L3: related-post excerpts end on a whole line (lin)', async ({ page }) => {
		test.skip(HEADER !== 'lin', 'lin single-post view; the lin run only');
		await page.setViewportSize({ width: 320, height: 800 });
		await page.goto(withParam(urls.post, 'lin_e2e_single=1'));
		await expect(page.locator('body')).toHaveClass(/lin-single/);
		// Jetpack isn't installed here: add its related-posts markup, with the
		// inline 100 px cap its script sets.
		const r = await page.evaluate(() => {
			const text = 'Festival of Trees week at The Hive runs through Sunday, with the main display, music, raffles and a lot more that people talked about over the holiday week. '.repeat(3);
			const box = document.createElement('div');
			box.id = 'jp-relatedposts';
			box.className = 'jp-relatedposts';
			box.innerHTML = `<div class="jp-relatedposts-items jp-relatedposts-items-visual"><div class="jp-relatedposts-post jp-relatedposts-post-nothumbs"><p class="jp-relatedposts-post-excerpt" style="max-height:100px">${text}</p></div></div>`;
			(document.querySelector('main') || document.body).appendChild(box);
			const p = box.querySelector('p');
			const s = getComputedStyle(p);
			const lh = parseFloat(s.lineHeight) || parseFloat(s.fontSize) * 1.5;
			return { h: p.getBoundingClientRect().height, lh, clamp: s.webkitLineClamp || s.lineClamp, max: s.maxHeight };
		});
		expect(r.max, 'Jetpack\'s inline cap is overridden').toBe('none');
		expect(String(r.clamp)).toBe('4');
		const lines = r.h / r.lh;
		expect(Math.abs(lines - Math.round(lines)), `height ${r.h}px is whole lines of ${r.lh}px`).toBeLessThan(0.1);
	});
});
