// Flow 9: the header the plugin relies on (plan §8 step 2). Runs against
// whichever header LIN_E2E_HEADER picked. Astra's header in Playground has
// only the search icon (see lin-e2e.php), so the account and phone checks run
// on the lin header, which always prints them.
import { test, expect } from '@playwright/test';
import { seed, signIn } from '../support/helpers.mjs';

const HEADER = process.env.LIN_E2E_HEADER === 'lin' ? 'lin' : 'astra';

test('the page has the header this run asked for', async ({ page }) => {
	await page.goto('/');
	if (HEADER === 'lin') {
		await expect(page.locator('#masthead.lin-header')).toHaveCount(1);
		await expect(page.locator('#ast-desktop-header')).toHaveCount(0);
		await expect(page.locator('footer.lin-footer, .lin-footer').first()).toBeAttached();
	} else {
		await expect(page.locator('#ast-desktop-header')).toHaveCount(1);
		await expect(page.locator('.lin-header')).toHaveCount(0);
	}
});

test.describe('lin header', () => {
	test.skip(HEADER !== 'lin', 'Playground\'s Astra header has no account item or phone menu');

	test('signed in: the avatar opens the account menu', async ({ page }) => {
		const s = seed();
		await signIn(page, s.users.free, s.pass);
		await page.goto('/');
		const link = page.locator('#masthead .ast-header-account-wrap .ast-header-account-link');
		await expect(link).toHaveAttribute('aria-haspopup', 'menu');
		await link.click();
		const menu = page.locator('#masthead .lis-account-menu');
		await expect(menu).toBeVisible();
		await expect(menu.getByRole('menuitem', { name: 'My Listings' })).toBeVisible();
		await expect(menu.getByRole('menuitem', { name: 'Log out' })).toBeVisible();
		await page.locator('body').click({ position: { x: 5, y: 600 } });
		await expect(menu).toBeHidden();
	});

	test('phone: the menu has the plugin\'s links, signed out and in', async ({ page }) => {
		await page.setViewportSize({ width: 390, height: 844 });
		await page.goto('/');
		await page.locator('#masthead .lin-header__menu').click();
		const drawer = page.locator('#lin-drawer');
		await expect(drawer).toBeVisible();
		await expect(drawer.locator('#ast-hf-mobile-menu .lis-acct-add-listing').first()).toBeVisible();
		await expect(drawer.locator('#ast-hf-mobile-menu .lis-acct-signin')).toBeVisible();

		const s = seed();
		await signIn(page, s.users.free, s.pass);
		await page.goto('/');
		await page.locator('#masthead .lin-header__menu').click();
		await expect(drawer.locator('#ast-hf-mobile-menu .lis-acct-listings')).toBeVisible();
		await expect(drawer.locator('#ast-hf-mobile-menu .lis-acct-logout')).toBeVisible();
		await expect(drawer.locator('#ast-hf-mobile-menu .lis-acct-signin')).toHaveCount(0);
	});

	for (const [name, size] of [['desktop', { width: 1280, height: 900 }], ['phone', { width: 390, height: 844 }]]) {
		test(`${name}: the header search icon opens the site search`, async ({ page }) => {
			await page.setViewportSize(size);
			await page.goto('/');
			await page.locator('#masthead .lin-header__search').click();
			const ui = page.locator('.lis-ss').first();
			await expect(ui.locator('input')).toBeVisible();
			await ui.locator('input').fill('plumb');
			await expect(ui).toContainText('E2E Free Plumbing');
		});
	}
});
