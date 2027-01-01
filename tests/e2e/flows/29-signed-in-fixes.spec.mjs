// Flow 29: fixes from the 2026-12-25 signed-in checks on staging
// (docs/plans/2026-12-23-production-rollout.md, R8 and R9).
//  tabs      the account tabs (shared block 4439) mark the page you're on with
//            aria-current="page" and the raised look; on a phone the current
//            tab is scrolled out of the fade (lin run: the CSS and the filter
//            are lin's);
//  register  signed in, WP User Manager's notice replaces the form, and the
//            "By creating an account, you agree…" line under it is hidden; it
//            stays with the form (lin run);
//  orders    /account/orders/ (WooCommerce's endpoint on the My Account page,
//            which carries [lis_account_overview]) shows WooCommerce's orders,
//            not the Overview;
//  wizard    the Add Listing / List a Property wizard's Continue and Back show
//            a focus ring when tabbed to.
// Seeds with ?lin_e2e=f29_seed (support/mu-plugins/lin-e2e-flow29.php).
import { test, expect } from '@playwright/test';
import { e2e, signIn } from '../support/helpers.mjs';
import { HEADER } from '../playwright.config.mjs';

let urls;

test.describe('signed-in fixes', () => {
	test.beforeAll(async ({ request }) => {
		urls = await e2e(request, 'f29_seed');
		expect(urls.error).toBeUndefined();
	});
	test.afterAll(async ({ request }) => {
		await e2e(request, 'f29_reset');
	});

	test('tabs: the current account page is marked, and only that one', async ({ page }) => {
		test.skip(HEADER !== 'lin', 'the tabs filter and CSS are the lin theme');
		for (const [url, label] of [[urls.account, 'Overview'], [urls.saved, 'Saved'], [urls.settings, 'Settings']]) {
			await page.goto(url);
			const tabs = page.locator('.lin-account-tabs .wp-block-button__link');
			await expect(tabs).toHaveCount(5);
			const current = page.locator('.lin-account-tabs [aria-current="page"]');
			await expect(current, url).toHaveCount(1);
			await expect(current).toHaveText(label);
			// It looks different from the others at rest (the raised glass).
			const shadow = (el) => el.evaluate((e) => getComputedStyle(e).boxShadow);
			const other = tabs.filter({ hasNotText: label }).first();
			expect(await shadow(current), `${label} raised`).toContain('inset');
			expect(await shadow(current), `${label} unlike the others`).not.toBe(await shadow(other));
		}
		// A query string doesn't change which tab is current.
		await page.goto(urls.account + '?lis_view=profile');
		await expect(page.locator('.lin-account-tabs [aria-current="page"]')).toHaveText('Overview');
	});

	test('tabs: on a phone the current tab is scrolled into view', async ({ page }) => {
		test.skip(HEADER !== 'lin', 'the tabs script is the lin theme');
		await page.setViewportSize({ width: 320, height: 800 });
		await page.goto(urls.settings);
		const row = page.locator('.lin-account-tabs');
		await expect(row).toHaveClass(/is-end/); // scrolled all the way: the fade is off
		const box = await row.evaluate((r) => {
			const a = r.querySelector('[aria-current="page"]').getBoundingClientRect();
			const b = r.getBoundingClientRect();
			return { scrolls: r.scrollWidth > r.clientWidth, scrollLeft: r.scrollLeft, tabRight: a.right, rowRight: b.right, mask: getComputedStyle(r).maskImage || getComputedStyle(r).webkitMaskImage };
		});
		expect(box.scrolls, 'row overflows at 320 px').toBe(true);
		expect(box.scrollLeft).toBeGreaterThan(0);
		expect(box.tabRight, 'Settings inside the row').toBeLessThanOrEqual(box.rowRight);
		expect(box.mask, 'no fade over the last tab').toBe('none');
		// Scrolled back to the start, the fade returns (more tabs off to the right).
		await row.evaluate((r) => { r.scrollLeft = 0; r.dispatchEvent(new Event('scroll')); });
		await expect(row).not.toHaveClass(/is-end/);
	});

	test('register: no terms line under the signed-in notice; kept with the form', async ({ page }) => {
		test.skip(HEADER !== 'lin', 'the Register template is the lin theme');
		await page.goto(urls.reg_in);
		await expect(page.locator('.wpum-already-logged-in')).toBeVisible();
		await expect(page.getByText('By creating an account')).toBeHidden();
		await page.goto(urls.reg_out);
		await expect(page.getByText('By creating an account')).toBeVisible();
	});

	test('orders: /account/orders/ shows WooCommerce orders, not the Overview', async ({ page }) => {
		expect(urls.orders, 'WooCommerce orders endpoint URL').toMatch(/\/account\/orders\/?$/);
		await signIn(page, urls.user, urls.pass);
		await page.goto(urls.orders);
		const content = page.locator('.lis-account-wc');
		await expect(content).toHaveCount(1);
		await expect(content).toContainText(/No order has been made yet|Browse products/i);
		await expect(page.locator('.lis-account-stat')).toHaveCount(0);
		// The Overview itself is unchanged.
		await page.goto(urls.account);
		await expect(page.locator('.lis-account-wc')).toHaveCount(0);
		await expect(page.locator('.lis-account-stat').first()).toBeVisible();
	});

	test('wizard: Continue and Back show a focus ring from the keyboard', async ({ page }) => {
		expect(urls.add_listing).toBeTruthy();
		await page.goto(urls.add_listing);
		await page.locator('#lis_listing_business_name').fill('E2E focus bakery');
		const ring = (sel) => page.locator(sel).evaluate((e) => { const s = getComputedStyle(e); return s.outlineStyle !== 'none' && parseFloat(s.outlineWidth) >= 2; });
		const next = '.lis-listing-wizard-panel.is-active .lis-listing-wizard-next';
		await page.locator('#lis_listing_business_name').focus();
		for (let i = 0; i < 6 && !(await page.locator(next).evaluate((e) => e === document.activeElement)); i++) await page.keyboard.press('Tab');
		await expect(page.locator(next)).toBeFocused();
		expect(await ring(next), 'Continue ring').toBe(true);
		await page.keyboard.press('Enter');
		const back = '.lis-listing-wizard-panel.is-active .lis-listing-wizard-back';
		await expect(page.locator(back)).toBeVisible();
		await page.locator(back).focus();
		// focus() from script counts as keyboard focus for :focus-visible on a button
		// only after keyboard use, which the Tab presses above were.
		expect(await ring(back), 'Back ring').toBe(true);
	});
});
