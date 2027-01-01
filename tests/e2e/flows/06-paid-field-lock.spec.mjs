// Flow 6: the paid-field lock (plan §4.6). A free verified listing can't change
// the gallery or profile fields, and a paid listing can.
import { test, expect } from '@playwright/test';
import { e2e, listing, signIn } from '../support/helpers.mjs';

const edit = (id) => `/account/edit-listing/?listing_id=${id}`;

test('free listing: paid fields are not offered, and a forged post does not change them', async ({ page, request }) => {
	const s = await e2e(request, 'seed');
	const id = s.listings.free;
	await signIn(page, s.users.free, s.pass);
	await page.goto(edit(id));

	await expect(page.locator('#lis_pv_tagline')).toHaveCount(0);
	await expect(page.locator('#lis_pv_business_card')).toHaveCount(0);
	await expect(page.locator('#lis_listing_services')).toHaveCount(0);
	await expect(page.locator('#lis_listing_photos')).not.toHaveAttribute('multiple', /.*/);
	await expect(page.locator('.lis-listing-locked-note').first()).toContainText('Available on paid plans');

	// Add the paid fields by hand and send: the server must ignore them.
	await page.evaluate(() => {
		const f = document.querySelector('form.lis-listing-submit-form');
		for (const [name, value] of [['lis_pv_tagline', 'Forged tagline'], ['lis_listing_services', 'Forged services']]) {
			const i = document.createElement('input');
			i.type = 'hidden'; i.name = name; i.value = value; f.appendChild(i);
		}
	});
	await page.getByRole('button', { name: 'Save Changes' }).click();
	await page.waitForURL(/lis_listing_updated=1/);
	const l = await listing(request, id);
	expect(l.tagline).toBe('Seeded tagline');
	expect(l.services).toBe('Seeded services');
});

test('paid listing: tagline and services can be changed', async ({ page, request }) => {
	const s = await e2e(request, 'seed');
	const id = s.listings.paid;
	await signIn(page, s.users.paid, s.pass);
	await page.goto(edit(id));

	await expect(page.locator('.lis-listing-locked-note')).toHaveCount(0);
	await page.fill('#lis_pv_tagline', 'Fresh bread daily');
	await page.fill('#lis_listing_services', 'Bread\nPastries');
	await page.getByRole('button', { name: 'Save Changes' }).click();
	await page.waitForURL(/lis_listing_updated=1/);
	const l = await listing(request, id);
	expect(l.tagline).toBe('Fresh bread daily');
	expect(l.services.replace(/\r\n/g, '\n')).toBe('Bread\nPastries'); // browsers send textarea lines as CRLF
});
