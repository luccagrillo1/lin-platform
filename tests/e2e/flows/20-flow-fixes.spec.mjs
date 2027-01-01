// Flow 20: fixes from the 2026-12-23 production flow audit
// (docs/theme/audits/2026-12-23-production-flows.md).
//  M1  site search's "Show all N businesses" lands on a page with those N;
//  M2  one letter: the drawer says "2 or more letters" and Enter doesn't search,
//      and /?s=a says the same instead of "No results";
//  M4  phone jobs board: a search with nothing in the open tab moves to the tab
//      that has matches;
//  L1  Hidden Gems' intro is readable after 2026-12-23-post-lists, and an empty
//      list says so with a link (lin run);
//  L3  LIS Up has one H1 after 2026-12-23-post-lists (lin run);
//  L4  focus rings on the Local Directory hero search, the jobs search, the
//      review box, and (lin run, mobile-native.css) Astra's scroll-to-top;
//  L5  2026-12-23-services-spectra-js clears the stale Spectra script name;
//  L7  Escape in the header search gives focus back to the search icon.
// Seeds with ?lin_e2e=f20_* (support/mu-plugins/lin-e2e-flow20.php).
import { test, expect } from '@playwright/test';
import { e2e, typeSearch } from '../support/helpers.mjs';
import { HEADER } from '../playwright.config.mjs';

const openHeaderSearch = async (page) => {
	await page.locator('#masthead').locator('.astra-search-icon, .lin-header__search').locator('visible=true').first().click();
	const ui = page.locator('.lis-ss-pop');
	await expect(ui.locator('input')).toBeVisible();
	return ui;
};

/** The widest outline on the focused element or its 3 parents (the ring may sit on the field's pill). */
const ringWidth = (page) => page.evaluate(() => {
	let el = document.activeElement, best = 0;
	for (let i = 0; el && i < 4; i++, el = el.parentElement) {
		const s = getComputedStyle(el);
		if (s.outlineStyle !== 'none') best = Math.max(best, parseFloat(s.outlineWidth) || 0);
	}
	return best;
});

/** Focus `sel`, then step off and back with the keyboard, as a keyboard user lands on it. */
async function keyboardTo(page, sel) {
	const el = page.locator(sel).first();
	await el.scrollIntoViewIfNeeded();
	await el.focus();
	await page.keyboard.press('Shift+Tab');
	await page.keyboard.press('Tab');
	await expect.poll(() => page.evaluate((s) => document.activeElement?.matches(s) ?? false, sel), `focus on ${sel}`).toBe(true);
}

/** Contrast ratio of an element's text against the first opaque background behind it. */
const contrast = (loc) => loc.evaluate((el) => {
	const rgb = (c) => (c.match(/[\d.]+/g) || []).map(Number);
	const lum = ([r, g, b]) => [r, g, b].map((v) => { v /= 255; return v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4; }).reduce((a, v, i) => a + v * [0.2126, 0.7152, 0.0722][i], 0);
	let bg = null;
	for (let n = el; n && !bg; n = n.parentElement) { const c = rgb(getComputedStyle(n).backgroundColor); if (c.length === 3 || c[3] > 0.9) bg = c; }
	const a = lum(rgb(getComputedStyle(el).color)), b = lum(bg || [255, 255, 255]);
	return (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
});

test.describe('flow audit fixes', () => {
	test.afterAll(async ({ request }) => {
		await e2e(request, 'f20_cleanup');
	});

	test('M1: "Show all N businesses" lands on those N', async ({ page, request }) => {
		await e2e(request, 'f20_search'); // 4 "Zorbo" by name + 6 "Quokka" by a site-search synonym
		const check = async () => {
			const more = page.locator('.lis-ss-page .lis-ss-sec--biz .lis-ss-more');
			const n = Number((await more.textContent()).match(/Show all (\d+)/)[1]);
			expect(n, 'businesses promised').toBe(10);
			const href = await more.getAttribute('href');
			await page.goto(href);
			const sec = page.locator('.lis-ss-page .lis-ss-sec--biz');
			await expect(sec.locator('[data-in]:visible'), `rows at ${href}`).toHaveCount(n);
			await expect(sec.locator('.lis-ss-more')).toHaveCount(0);
		};
		await page.goto('/?s=zorbo');
		await check();
		// As the page's script draws it while typing.
		await page.goto('/?s=bakery');
		await typeSearch(page, 'zorbo');
		await check();
		// The in-page "Show all" still opens the rows where they are (flow 8).
		await page.goto('/?s=zorbo');
		await page.locator('.lis-ss-page .lis-ss-sec--biz .lis-ss-more').click();
		await expect(page).toHaveURL(/\/\?s=zorbo$/);
		await expect(page.locator('.lis-ss-page .lis-ss-sec--biz [data-in]:visible')).toHaveCount(10);
	});

	test('M2: one letter asks for more in the drawer and on the results page', async ({ page, request }) => {
		await e2e(request, 'seed');
		await page.goto('/');
		const ui = await openHeaderSearch(page);
		await ui.locator('input').fill('a');
		await expect(ui.locator('.lis-ss-short')).toHaveText('Type 2 or more letters to search.');
		await expect(ui.locator('.lis-ss-c'), 'no result cards for one letter').toHaveCount(0);
		await expect(ui.locator('.lis-ss-all'), 'no "Search everything" for one letter').toHaveCount(0);
		await ui.locator('input').press('Enter');
		await page.waitForTimeout(500);
		expect(new URL(page.url()).search, 'Enter on one letter stays put').toBe('');
		await expect(ui.locator('.lis-ss-short')).toBeVisible();
		// Two letters search as before.
		await ui.locator('input').fill('ze');
		await expect(ui.locator('.lis-ss-short')).toHaveCount(0);
		await expect(ui.locator('.lis-ss-all')).toBeVisible();

		await page.goto('/?s=a');
		await expect(page.locator('.lis-ss-page .lis-ss-top')).toHaveText('Type 2 or more letters to search.');
		await expect(page.locator('.lis-ss-page')).not.toContainText('No results');
		await expect(page.locator('.lis-ss-zero')).toHaveCount(0);
	});

	test('L7: Escape in the header search gives focus back to the search icon', async ({ page, request }) => {
		await e2e(request, 'seed');
		await page.goto('/');
		const icon = page.locator('#masthead').locator('.astra-search-icon, .lin-header__search').locator('visible=true').first();
		await icon.focus();
		await page.keyboard.press('Enter');
		const ui = page.locator('.lis-ss-pop');
		await expect(ui.locator('input')).toBeFocused();
		await page.keyboard.press('Escape');
		await expect(ui.locator('input')).toBeHidden();
		const back = await page.evaluate(() => { const a = document.activeElement; return a && a !== document.body && !!a.closest('#masthead') && a.matches('.astra-search-icon, .lin-header__search'); });
		expect(back, 'focus is on the search icon, not the top of the page').toBe(true);
	});

	test('M4: phone jobs board moves to the tab that has the matches', async ({ page, request }) => {
		const { jobs } = await e2e(request, 'f20_jobs');
		await page.setViewportSize({ width: 390, height: 844 });
		await page.goto(jobs);
		const tabs = page.locator('.wh-tabs');
		await expect(tabs.locator('[data-col="gigs"]')).toHaveAttribute('aria-selected', 'true');
		await page.locator('.wh-search input').fill('zumbacoach');
		await expect(tabs.locator('[data-col="people"]'), 'For hire tab selected').toHaveAttribute('aria-selected', 'true');
		await expect(page.locator('.wh-col--people')).toBeVisible();
		await expect(page.locator('.wh-col--people .wh-row:visible')).toContainText(['E2E Zumbacoach for hire']);
		await expect(page.locator('.wh-col--gigs')).toBeHidden();
		// The visitor can still pick a tab themselves.
		await tabs.locator('[data-col="gigs"]').click();
		await expect(page.locator('.wh-col--gigs')).toBeVisible();
	});

	test('L4: focus rings on the hero search, jobs search and review box', async ({ page, request }) => {
		const urls = await e2e(request, 'focus_pages');
		await e2e(request, 'f20_search');
		await page.goto(urls.directory);
		await keyboardTo(page, 'form.lis-v2-search--big input');
		await expect.poll(() => ringWidth(page), 'Local Directory hero search').toBeGreaterThanOrEqual(2); // polled: Astra animates outlines in

		await page.goto(urls.jobs);
		await keyboardTo(page, '.wh-search input');
		await expect.poll(() => ringWidth(page), 'jobs search').toBeGreaterThanOrEqual(2); // polled: Astra animates outlines in

		await page.goto('/listings/e2e-zorbo-01/');
		await keyboardTo(page, '.comments-area textarea');
		await expect.poll(() => ringWidth(page), 'review box').toBeGreaterThanOrEqual(2); // polled: Astra animates outlines in
	});

	test('L4: Astra\'s scroll-to-top shows a ring (mobile-native.css)', async ({ page }) => {
		test.skip(HEADER !== 'lin', 'lin theme CSS; the lin run only');
		await page.goto('/listings/e2e-zorbo-01/?lin_e2e_stt=1');
		await page.evaluate(() => window.scrollTo(0, document.body.scrollHeight));
		await expect(page.locator('#ast-scroll-top')).toBeAttached();
		await page.locator('#ast-scroll-top').evaluate((el) => { el.style.display = 'block'; });
		await keyboardTo(page, '#ast-scroll-top');
		await expect.poll(() => ringWidth(page), 'scroll-to-top').toBeGreaterThanOrEqual(2); // polled: Astra animates outlines in
	});

	test('L1/L3: post lists: Hidden Gems readable and LIS Up with one H1, through the migration', async ({ page, request }) => {
		test.skip(HEADER !== 'lin', 'lin page template; the lin run only');
		const seeded = await e2e(request, 'f20_posts');
		const before = seeded.state;
		expect(before.gems_pine).toBeGreaterThan(0);

		// The empty list says so and links to the latest posts (template, no migration needed).
		await page.goto(seeded.gems);
		const empty = page.locator('.lin-all-posts .lin-posts-empty');
		await expect(empty).toContainText('Nothing posted here yet.');
		await expect(empty.locator('a')).toHaveText('Read the latest posts');
		await expect(page.locator('.lin-all-posts')).not.toContainText(/^No posts$/m);
		const intro = page.locator('.lin-posts-intro p').first();
		expect(await contrast(intro), 'Hidden Gems intro before').toBeLessThan(3);
		await page.goto(seeded.up);
		// Before: the page title shows, so lin's all-posts template prints the intro's
		// heading as an h2 (flow 19, F4): one h1, but the words show twice.
		await expect(page.locator('h1:visible'), 'LIS Up before: one h1 (title)').toHaveCount(1);
		await expect(page.locator('.lin-posts-intro h2'), 'LIS Up before: intro demoted').toHaveCount(1);

		// Dry run changes nothing.
		const dry = await e2e(request, 'f20_migrate&file=post-lists&mode=dry');
		expect(dry.error, dry.log?.join('\n')).toBeNull();
		expect((await e2e(request, 'f20_state'))).toEqual(before);

		const apply = await e2e(request, 'f20_migrate&file=post-lists&mode=apply');
		expect(apply.error, apply.log?.join('\n')).toBeNull();
		const after = await e2e(request, 'f20_state');
		expect(after.gems_pine).toBe(0);
		expect(after.up_title).toBe('disabled');
		await page.goto(seeded.gems);
		await expect(intro).toHaveText(/One gem, once a month/);
		expect(await contrast(intro), 'Hidden Gems intro after').toBeGreaterThanOrEqual(4.5);
		await page.goto(seeded.up);
		await expect(page.locator('h1:visible'), 'LIS Up after: one H1').toHaveCount(1);
		await expect(page.locator('h1:visible')).toHaveText('LIS Up');
		await expect(page.locator('.lin-posts-intro h1'), 'LIS Up after: the intro is the h1').toHaveCount(1);

		// Running it again does nothing; the rollback puts both back.
		const again = await e2e(request, 'f20_migrate&file=post-lists&mode=apply');
		expect(again.log.join('\n')).toContain('Already done');
		const back = await e2e(request, 'f20_migrate&file=post-lists&mode=rollback_apply');
		expect(back.error, back.log?.join('\n')).toBeNull();
		expect(await e2e(request, 'f20_state')).toEqual(before);
	});

	test('L5: the services Spectra migration clears the stale script name and can roll back', async ({ request }) => {
		const seeded = await e2e(request, 'f20_services');
		const before = seeded.state;
		expect(before.sv_js).toMatch(/^uag-js-\d+\.js$/);

		const dry = await e2e(request, 'f20_migrate&file=services-spectra-js&mode=dry');
		expect(dry.error, dry.log?.join('\n')).toBeNull();
		expect(await e2e(request, 'f20_state')).toEqual(before);

		const apply = await e2e(request, 'f20_migrate&file=services-spectra-js&mode=apply');
		expect(apply.error, apply.log?.join('\n')).toBeNull();
		const after = await e2e(request, 'f20_state');
		expect(after.sv_js).toBeNull();
		expect(after.sv_assets).toBeNull();
		expect(after.sj_backup).toBe(true);
		expect((await e2e(request, 'f20_migrate&file=services-spectra-js&mode=apply')).log.join('\n')).toContain('Already done');

		const back = await e2e(request, 'f20_migrate&file=services-spectra-js&mode=rollback_apply');
		expect(back.error, back.log?.join('\n')).toBeNull();
		expect(await e2e(request, 'f20_state')).toEqual(before);
	});
});
