// Flow 7: the plans table (plan §4.7). Three columns, the right buttons,
// and the retired ?plan=standard lands on the table.
import { test, expect } from '@playwright/test';

const LIST = '/services/local-directory/list-your-business/';
const COLUMNS = ['Verified', 'Featured', 'Vendor Showcase'];

test('desktop: three plan columns with the right buttons', async ({ page }) => {
	await page.goto(LIST);
	const table = page.locator('#compare-plans table.pp-table');
	await expect(table).toBeVisible();
	await expect(table.locator('thead .pp-name')).toHaveText(COLUMNS);

	const buttons = table.locator('tfoot a');
	await expect(buttons).toHaveCount(3);
	await expect(buttons.nth(0)).toHaveAttribute('href', /\/services\/local-directory\/get-verified\/$/);
	await expect(buttons.nth(1)).toHaveText('Get Featured');
	await expect(buttons.nth(1)).toHaveAttribute('href', /\/services\/local-directory\/add-listing\/\?plan=featured$/);
	await expect(buttons.nth(2)).toHaveText('Get Vendor Showcase');
	await expect(buttons.nth(2)).toHaveAttribute('href', /\/services\/local-directory\/add-listing\/\?plan=showcase$/);
});

test('phone: the same three plans as cards', async ({ page }) => {
	await page.setViewportSize({ width: 390, height: 844 });
	await page.goto(LIST);
	const cards = page.locator('#compare-plans .pp-cards > li');
	await expect(cards).toHaveCount(3);
	await expect(cards.locator('.pp-name')).toHaveText(COLUMNS);
	await expect(page.locator('#compare-plans table.pp-table')).toBeHidden();
});

test('?plan=standard lands on the plans table', async ({ page }) => {
	await page.goto('/services/local-directory/add-listing/?plan=standard');
	await expect(page).toHaveURL(/\/services\/local-directory\/list-your-business\/#compare-plans$/);
	await expect(page.locator('#compare-plans')).toBeVisible();
});
