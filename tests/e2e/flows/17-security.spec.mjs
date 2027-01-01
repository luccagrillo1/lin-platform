// Flow 17: fixes from the production security review of 2026-12-23
// (docs/theme/audits/2026-12-23-production-security.md), lis-directory 0.88.8.
//   #1 Get verified's sign-in runs WordPress's `authenticate` chain and refuses staff accounts.
//   #2/#5 Plan, payment and contact-email listing meta stay out of anonymous REST reads.
//   #3 The "does this email have an account?" check is rationed per connection.
//   #6 Bundle checkout links carry a nonce; a link without one doesn't touch the cart.
import { test, expect } from '@playwright/test';
import { e2e, resetMail, signIn, signInAdmin, stamp } from '../support/helpers.mjs';
import { FORM, fillBusiness } from '../support/get-verified.mjs';
import { walkWizard } from '../support/add-listing.mjs';

const loggedIn = async (ctx) => (await ctx.cookies()).some((c) => c.name.startsWith('wordpress_logged_in_'));

/** Get verified, signed out, up to the password box for an existing account. */
async function toPasswordStep(page, email) {
	await page.goto(FORM);
	await fillBusiness(page, `E2E Security ${stamp()}`);
	await page.fill('#vf-tel', '(208) 555-0123');
	await page.fill('#vf-you', 'Sam Secure');
	await page.fill('#vf-mail', email);
	await page.click('[data-sec=contact] [data-next]');
	await expect(page.locator('#vf-pw')).toBeVisible();
}

test.describe('#1 Get verified sign-in', () => {
	test.beforeEach(async ({ request }) => {
		await e2e(request, 'seed');
		await resetMail(request); // also clears the sign-in and email-check limits and the auth block
	});
	test.afterEach(async ({ request }) => { await resetMail(request); });

	test('a subscriber signs in through the form', async ({ page }) => {
		await toPasswordStep(page, 'free-owner@example.test');
		await page.fill('#vf-pw', (await e2e(page.request, 'seed')).pass);
		await page.click('[data-signin]');
		await expect(page.locator('.vf-acct-in')).toContainText('Signed in as free-owner@example.test');
		expect(await loggedIn(page.context())).toBe(true);
	});

	test('an editor is refused and sent to the login page', async ({ page }) => {
		const s = await e2e(page.request, 'seed');
		await toPasswordStep(page, 'editor@example.test');
		await page.fill('#vf-pw', s.pass);
		await page.click('[data-signin]');
		const msg = page.locator('#vf-pw-msg');
		await expect(msg).toContainText('signs in on the login page');
		await expect(msg.getByRole('link', { name: 'Go to the login page' })).toHaveAttribute('href', /wp-login\.php|\/login/);
		expect(await loggedIn(page.context())).toBe(false);
		// The account itself is fine: the normal login page lets it in.
		await signIn(page, s.users.editor, s.pass);
		expect(await loggedIn(page.context())).toBe(true);
	});

	test('an `authenticate` filter that rejects is honored', async ({ page }) => {
		const s = await e2e(page.request, 'seed');
		await e2e(page.request, 'auth_block&email=claimer%40example.test');
		await toPasswordStep(page, 'claimer@example.test');
		await page.fill('#vf-pw', s.pass); // the right password
		await page.click('[data-signin]');
		await expect(page.locator('#vf-pw-msg')).toContainText('Blocked by the E2E authenticate filter.');
		expect(await loggedIn(page.context())).toBe(false);
	});

	test('a wrong password still counts down, as before', async ({ page }) => {
		await toPasswordStep(page, 'free-owner@example.test');
		await page.fill('#vf-pw', 'not-the-password');
		await page.click('[data-signin]');
		await expect(page.locator('#vf-pw-msg')).toContainText('That password didn’t work. 4 tries left.');
		expect(await loggedIn(page.context())).toBe(false);
	});
});

test.describe('#2 listing meta over REST', () => {
	const PRIVATE = ['_lis_listing_pending_tier', '_lis_listing_pending_billing', '_lis_listing_paid_order_id', '_lis_listing_standard_active', '_lis_listing_standard_order_id', '_lis_listing_migrated_from', '_lis_listing_email'];

	test('an anonymous read has none of the private keys; the admin can still edit the listing', async ({ request, browser }) => {
		const s = await e2e(request, 'seed');
		const id = s.listings.paid;
		const set = await e2e(request, `private_meta&id=${id}&set=1`);
		expect(set.meta._lis_listing_paid_order_id).toBe('4242');

		const res = await request.get(`/?rest_route=/wp/v2/lis_listing/${id}`);
		expect(res.status()).toBe(200);
		const body = await res.json();
		expect(body.meta, 'listing meta is in REST').toBeTruthy();
		expect(body.meta._lis_listing_tagline, 'public keys still are').toBe('Seeded tagline');
		for (const k of PRIVATE) expect(Object.keys(body.meta), k).not.toContain(k);
		expect(JSON.stringify(body)).not.toContain('hidden-owner@example.test');
		expect(JSON.stringify(body)).not.toContain('4242');

		// The collection too.
		const list = await (await request.get('/?rest_route=/wp/v2/lis_listing&per_page=100')).json();
		for (const item of list) for (const k of PRIVATE) expect(Object.keys(item.meta || {}), `${item.id} ${k}`).not.toContain(k);

		// An admin still edits it over REST (as the block editor does), and the private values stay put.
		const admin = await browser.newPage();
		await signInAdmin(admin);
		const nonce = (await (await admin.request.get('/wp-admin/admin-ajax.php?action=rest-nonce')).text()).trim();
		const upd = await admin.request.post(`/?rest_route=/wp/v2/lis_listing/${id}`, {
			headers: { 'X-WP-Nonce': nonce },
			data: { title: 'E2E Paid Bakery', meta: { _lis_listing_tagline: 'Edited over REST' } },
		});
		expect(upd.status(), await upd.text()).toBe(200);
		const after = await e2e(request, `private_meta&id=${id}`);
		expect(after.tagline).toBe('Edited over REST');
		expect(after.meta).toEqual(set.meta);
		await admin.close();
		await e2e(request, 'seed'); // tagline back
	});
});

test.describe('#3 email check', () => {
	test.beforeEach(async ({ request }) => { await resetMail(request); });
	test.afterEach(async ({ request }) => { await resetMail(request); });

	test('5 different emails an hour per connection; asking again about one is free', async ({ request }) => {
		const nonce = (await (await request.post('/wp-admin/admin-ajax.php', { form: { action: 'lis_vf_nonces' } })).json()).data.acct;
		const ask = (email) => request.post('/wp-admin/admin-ajax.php', { form: { action: 'lis_vf_email_check', nonce, email } });

		// Still answers correctly.
		expect((await (await ask('free-owner@example.test')).json()).data.exists).toBe(true);
		const id = stamp();
		for (let i = 2; i <= 5; i++) {
			const r = await ask(`nobody-${i}-${id}@example.test`);
			expect(r.status(), `email ${i}`).toBe(200);
			expect((await r.json()).data.exists).toBe(false);
		}
		// Re-asking about one already asked about (a typo fixed back, Back then Continue) still works.
		expect((await (await ask('FREE-OWNER@example.test')).json()).data.exists).toBe(true);
		// A 6th different email doesn't.
		const sixth = await ask(`nobody-6-${id}@example.test`);
		expect(sixth.status()).toBe(429);
		const j = await sixth.json();
		expect(j.data.reason).toBe('slow');
		expect(j.data).not.toHaveProperty('exists');
	});

	test('the form says why when the limit is reached', async ({ page, request }) => {
		const nonce = (await (await request.post('/wp-admin/admin-ajax.php', { form: { action: 'lis_vf_nonces' } })).json()).data.acct;
		const id = stamp();
		for (let i = 1; i <= 5; i++) await request.post('/wp-admin/admin-ajax.php', { form: { action: 'lis_vf_email_check', nonce, email: `fill-${i}-${id}@example.test` } });
		await page.goto(FORM);
		await fillBusiness(page, `E2E Limit ${id}`);
		await page.fill('#vf-tel', '(208) 555-0124');
		await page.fill('#vf-you', 'Lee Limit');
		await page.fill('#vf-mail', `limit-${id}@example.test`);
		await page.click('[data-sec=contact] [data-next]');
		await expect(page.locator('#vf-acct-msg')).toContainText('Too many email checks');
	});
});

test.describe('#6 bundle checkout', () => {
	const featuredInCart = async (req) => {
		const cart = await (await req.get('/?rest_route=/wc/store/v1/cart')).json();
		return (cart.items || []).filter((i) => /Featured Listing/.test(i.name)).length;
	};

	test('a link without the nonce leaves the cart alone; the My Listings link works', async ({ page, request }) => {
		const s = await e2e(request, 'seed');
		await signIn(page, s.users.free, s.pass);
		await page.goto('/account/listings/');
		const link = page.locator('a[href*="lis_directory_bundle_checkout"]').first();
		await expect(link).toHaveCount(1);
		const href = await link.getAttribute('href');
		const url = new URL(href, page.url());
		expect(url.searchParams.get('_wpnonce'), 'the link carries a nonce').toBeTruthy();
		expect(await featuredInCart(page.request)).toBe(0);

		// A forged link (another site's, no nonce) for the same listing.
		url.searchParams.delete('_wpnonce');
		const forged = await page.request.get(url.pathname + url.search, { maxRedirects: 0 });
		expect(forged.status()).toBe(403);
		expect(await forged.text()).toContain('This checkout link has expired');
		expect(await featuredInCart(page.request)).toBe(0);

		// A wrong nonce too.
		url.searchParams.set('_wpnonce', 'abc123');
		expect((await page.request.get(url.pathname + url.search, { maxRedirects: 0 })).status()).toBe(403);
		expect(await featuredInCart(page.request)).toBe(0);

		// The owner's own button still reaches checkout with Featured.
		await link.click();
		await page.waitForURL(/\/checkout\//, { timeout: 30_000 });
		await expect(page.getByText('Featured Listing').first()).toBeVisible();
		expect(await featuredInCart(page.request)).toBe(1);
	});

	test('signed out, a new buyer picks Featured: account made, checkout reached', async ({ page }) => {
		await resetMail(page.request);
		const id = stamp();
		await page.goto('/services/local-directory/add-listing/?plan=featured');
		const isReview = async (p) => (await p.getAttribute('class')).includes('lis-listing-wizard-review');
		const review = await walkWizard(page, { name: `E2E signed-out featured ${id}`, stopAt: isReview, email: `newbuyer-${id}@example.test` });
		await review.locator('button.lis-listing-submit-button').click();
		// The checkout link is made in the same request as the account and its cookie.
		await page.waitForURL(/\/checkout\//, { timeout: 30_000 });
		await expect(page.getByText('Featured Listing').first()).toBeVisible();
		await resetMail(page.request);
	});
});
