// Flow 5: an owner hides, shows and deletes a listing (plan §4.5).
// Delete sends it to Trash and fires the alert.
import { test, expect } from '@playwright/test';
import { e2e, resetMail, mail, listing, signIn } from '../support/helpers.mjs';

const MY_LISTINGS = '/account/listings/';

test('hide takes it off the site, show brings it back, delete trashes it and alerts', async ({ page, request, browser }) => {
	const s = await e2e(request, 'seed'); // E2E Free Plumbing published, owned by the free owner
	const id = s.listings.free;
	await resetMail(request);
	await signIn(page, s.users.free, s.pass);

	const visitor = await browser.newPage();
	const publicStatus = async () => (await visitor.goto(`/?p=${id}`)).status();
	expect(await publicStatus()).toBe(200);

	// Hide. Notices are matched by text: WooCommerce's empty mini-cart live
	// region is also role=status and sometimes renders (flaky strict-mode failure).
	await page.goto(MY_LISTINGS);
	await page.getByRole('button', { name: 'Hide listing' }).click();
	await expect(page.getByRole('status').filter({ hasText: 'Your listing is hidden' })).toBeVisible();
	expect((await listing(request, id)).status).toBe('private');
	expect(await publicStatus()).toBe(404);

	// Show.
	await page.getByRole('button', { name: 'Show listing' }).click();
	await expect(page.getByRole('status').filter({ hasText: 'Your listing is showing again' })).toBeVisible();
	expect((await listing(request, id)).status).toBe('publish');
	expect(await publicStatus()).toBe(200);

	// Delete needs DELETE typed first.
	await page.locator('details.lis-owner-vis-delete summary').click();
	await page.locator(`#lis-owner-del-${id}`).fill('DELETE');
	await page.locator('.lis-owner-vis-delete-btn').click();
	await expect(page.getByRole('status').filter({ hasText: 'Your listing was deleted' })).toBeVisible();
	expect((await listing(request, id)).status).toBe('trash');
	expect(await publicStatus()).toBe(404);

	const alert = (await mail(request)).find((m) => m.subject === 'Listing deleted by owner: E2E Free Plumbing');
	expect(alert, 'delete alert').toBeTruthy();
	expect(alert.to).toBe('alerts@example.test');
	expect(alert.message).toContain("It's in Trash");

	await e2e(request, 'seed'); // put the listing back for the other flows
});
