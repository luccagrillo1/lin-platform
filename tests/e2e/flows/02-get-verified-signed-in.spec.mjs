// Flow 2: Get verified while signed in, including "Verify existing listing instead" (plan §4.2).
import { test, expect } from '@playwright/test';
import { e2e, resetMail, mail, listing, findListing, signIn, signInAdmin } from '../support/helpers.mjs';
import { FORM, fillBusiness, finishAndSend } from '../support/get-verified.mjs';

const IMPORTED = 'E2E Imported Cafe'; // seeded: published, owned by the admin, not verified

test('an owner with a verified listing sees its status instead of the form', async ({ page, request }) => {
	const s = await e2e(request, 'seed');
	await signIn(page, s.users.paid, s.pass);
	await page.goto(FORM);
	await expect(page.getByText('E2E Paid Bakery')).toBeVisible();
	await expect(page.locator('#vf-form')).toBeHidden();
});

test('signed in: no password step, request queued; admin verifies the existing listing instead', async ({ browser, request }) => {
	const s = await e2e(request, 'seed');
	await resetMail(request);

	// The claimer (no listing yet) asks to verify a business that's already listed.
	const owner = await browser.newPage();
	await signIn(owner, s.users.claimer, s.pass);
	await owner.goto(FORM);
	await fillBusiness(owner, IMPORTED);
	await expect(owner.locator('#vf-mail')).toHaveValue('claimer@example.test');
	await expect(owner.locator('#vf-mail')).toHaveAttribute('readonly', '');
	await owner.fill('#vf-tel', '(208) 555-0177');
	await owner.click('[data-sec=contact] [data-next]');
	await expect(owner.locator('#vf-newpw')).toHaveCount(0); // signed in: nothing about passwords
	await finishAndSend(owner);

	const ids = await e2e(request, `find&title=${encodeURIComponent(IMPORTED)}`);
	const sub = ids.find((id) => id !== s.listings.imported);
	expect(sub, 'a separate pending submission').toBeTruthy();
	expect((await listing(request, sub)).status).toBe('pending');

	// The admin sees the match in the queue and verifies the existing listing instead.
	const admin = await browser.newPage();
	await signInAdmin(admin);
	await admin.goto('/wp-admin/edit.php?post_type=lis_listing&page=lis_verified');
	const card = admin.locator(`.q7-card[data-id="${sub}"]`);
	await expect(card).toBeVisible();
	admin.once('dialog', (d) => d.accept());
	await card.getByRole('button', { name: 'Verify existing listing instead' }).click();
	await admin.waitForURL(/done=merged/);

	const existing = await listing(request, s.listings.imported);
	expect(existing.status).toBe('publish');
	expect(existing.verified).toBe(true);
	expect(await listing(request, sub)).toBeNull(); // the submission is gone
	expect(await findListing(request, IMPORTED)).toBe(s.listings.imported);
	expect((await mail(request)).some((m) => m.to === 'claimer@example.test')).toBeTruthy();

	// The claimer now owns it: it's on their My Listings.
	await owner.goto('/account/listings/');
	await expect(owner.getByRole('cell', { name: IMPORTED })).toBeVisible();
});
