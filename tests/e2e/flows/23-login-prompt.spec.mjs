// Flow 23: the sign-in card and its REST sign-in, moved from Code Snippets #18
// and #45 into lis-directory 0.88.11 (includes/login-prompt.php), and the
// migration that hands over (migrations/2026-12-24-login-prompt.php).
//   - signed out, a gated link opens the card instead of leaving the page; an
//     ordinary link doesn't; the form says method="post" (flows audit M3);
//   - no card on the home page or signed in;
//   - signing in through the card works; "Remember me" now keeps the cookie
//     (the card sends 1, snippet #18 only took true: a bug fix);
//   - a wrong password and a bad nonce are refused;
//   - on WP User Manager's login page the card sits inline in place of its form;
//   - while snippet #18 still runs, lis-directory prints nothing and registers no route;
//   - the migration: dry run writes nothing, apply turns both off, rollback puts them back.
// Seeds with ?lin_e2e=f23_* (support/mu-plugins/lin-e2e-flow23.php).
import { test, expect } from '@playwright/test';
import { e2e } from '../support/helpers.mjs';

let seed;
const withParam = (u, q) => u + (u.includes('?') ? '&' : '?') + q;
const loggedInCookie = async (context) => (await context.cookies()).find((c) => c.name.startsWith('wordpress_logged_in_'));

async function signInThroughCard(page, url, user, pass, remember) {
	await page.goto(url);
	await page.evaluate(() => window.lisOpenLoginCard());
	const card = page.locator('#lis-login-card');
	await expect(card).toBeVisible();
	// The card focuses the username field a frame after it opens; wait, or typing lands there.
	await expect(card.locator('input[name=username]')).toBeFocused();
	await card.locator('input[name=username]').fill(user);
	await card.locator('input[name=password]').fill(pass);
	if (remember) await card.locator('input[name=remember]').check();
	await card.locator('.lis-lc-submit').click();
}

test.describe('sign-in card (lis-directory 0.88.11)', () => {
	test.beforeAll(async ({ request }) => {
		seed = await e2e(request, 'f23_seed');
		expect(seed.gated).toBeTruthy();
	});

	test('a gated link opens the card; an ordinary link still navigates', async ({ page }) => {
		await page.goto(seed.gated);
		const card = page.locator('#lis-login-card');
		await expect(card).toHaveCount(1);
		await expect(card).toBeHidden();
		await expect(card.locator('form')).toHaveAttribute('method', 'post');
		expect(await page.evaluate(() => window.lisAjax && window.lisAjax.url)).toMatch(/lis\/v1\/login/);

		await page.locator('#f23-gated').click();
		await expect(card).toBeVisible();
		expect(page.url(), 'stayed on the page').toBe(seed.gated);
		await expect(card.locator('.lis-lc-register')).toHaveAttribute('href', /redirect_to=.*add-listing/);
		await page.keyboard.press('Escape');
		await expect(card).toBeHidden();

		await page.locator('#f23-open').click();
		await page.waitForURL(/\/about\/?/);
	});

	test('no card on the home page, and none signed in', async ({ page }) => {
		await page.goto('/');
		await expect(page.locator('#lis-login-card')).toHaveCount(0);
		await signInThroughCard(page, seed.gated, seed.user, seed.pass, false);
		await expect(page.locator('body.logged-in')).toHaveCount(1);
		await expect(page.locator('#lis-login-card')).toHaveCount(0);
	});

	test('signing in through the card; Remember me keeps the cookie', async ({ browser }) => {
		// Without Remember me: a session cookie.
		const a = await browser.newContext();
		const pa = await a.newPage();
		await signInThroughCard(pa, seed.gated, seed.user, seed.pass, false);
		await expect(pa.locator('body.logged-in')).toHaveCount(1);
		expect((await loggedInCookie(a)).expires, 'session cookie').toBe(-1);
		await a.close();

		// With it: a cookie that outlives the browser (WordPress gives 14 days).
		const b = await browser.newContext();
		const pb = await b.newPage();
		await signInThroughCard(pb, seed.gated, seed.user, seed.pass, true);
		await expect(pb.locator('body.logged-in')).toHaveCount(1);
		const c = await loggedInCookie(b);
		expect(c.expires, 'persistent cookie').toBeGreaterThan(Date.now() / 1000 + 2 * 86400);
		await b.close();
	});

	test('a wrong password and a bad nonce are refused', async ({ page, request }) => {
		await signInThroughCard(page, seed.gated, seed.user, 'not-the-password', false);
		await expect(page.locator('#lis-login-card .lis-lc-msg')).toHaveText('Invalid username or password.');
		await expect(page.locator('body.logged-in')).toHaveCount(0);

		const res = await request.post('/wp-json/lis/v1/login', { data: { username: seed.user, password: seed.pass, lis_nonce: 'nope' } });
		expect(res.status()).toBe(403);
	});

	test('on the WP User Manager login page the card replaces its form', async ({ page }) => {
		await page.goto(withParam(seed.login, `lin_e2e_wpum=${seed.login_id}`));
		const card = page.locator('#lis-login-card');
		await expect(card).toBeVisible();
		await expect(card).toHaveClass(/is-inline/);
		await expect(page.locator('.wpum-login-form')).toBeHidden();
		await expect(card.locator('.lis-lc-close')).toBeHidden();
	});

	test('while snippet #18 still runs, lis-directory stands down', async ({ page, request }) => {
		await page.goto(withParam(seed.gated, 'lin_e2e_snippet18=1'));
		await expect(page.locator('#lis-login-card')).toHaveCount(0);
		expect(await page.evaluate(() => typeof window.lisAjax)).toBe('undefined');
		const res = await request.post('/wp-json/lis/v1/login?lin_e2e_snippet18=1', { data: {} });
		expect(res.status(), 'no route of ours').toBe(404);
	});
});

test.describe.serial('handover migration', () => {
	const run = (request, mode) => e2e(request, `f23_migrate&mode=${mode}`);
	const state = (request) => e2e(request, 'f23_state');

	test.beforeAll(async ({ request }) => {
		expect((await e2e(request, 'f23_snippets')).ok).toBe(true);
	});

	test('dry run writes nothing; apply turns both off; again is a no-op; rollback puts them back', async ({ request }) => {
		const dry = await run(request, 'dry');
		expect(dry.error, dry.log.join('\n')).toBeNull();
		expect(dry.log.join('\n')).toMatch(/Would: turn off snippet #18[\s\S]*Would: turn off snippet #45/);
		expect(await state(request)).toEqual({ active: { 18: 1, 45: 1 }, backup: null });

		const apply = await run(request, 'apply');
		expect(apply.error, apply.log.join('\n')).toBeNull();
		expect(await state(request)).toEqual({ active: { 18: 0, 45: 0 }, backup: { 18: 1, 45: 1 } });

		const again = await run(request, 'apply');
		expect(again.log.join('\n')).toMatch(/already off/);

		const back = await run(request, 'rollback_apply');
		expect(back.error, back.log.join('\n')).toBeNull();
		expect(await state(request)).toEqual({ active: { 18: 1, 45: 1 }, backup: null });
	});
});
